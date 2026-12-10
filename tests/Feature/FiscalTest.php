<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\Jobs\SendFiscalDocumentJob;
use App\Modules\Fiscal\Application\Services\AmountInWords;
use App\Modules\Fiscal\Application\Services\PayloadBuilder;
use App\Modules\Fiscal\Application\Services\SeriesAllocator;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSeries;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Modules\Fiscal\Infrastructure\Gateways\GreenterFactory;
use App\Modules\Fiscal\Infrastructure\Gateways\GreenterGateway;
use App\Modules\Fiscal\Infrastructure\Http\Livewire\FiscalSettingsForm;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Promotions\Domain\Models\Coupon;
use App\Modules\Promotions\Domain\Models\Promotion;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\Sale;
use App\Modules\Sales\Infrastructure\Http\Livewire\PosTerminal;
use App\Modules\Sales\Infrastructure\Http\Livewire\SalesHistory;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Application\DTOs\FiscalSaleLine;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

    $this->company = Company::query()->first();
    $this->company->update([
        'fiscal_number' => '20000000001', 'base_currency' => 'PEN', 'tax_rate' => 0.18,
        'prices_include_tax' => true, 'allow_negative_stock' => true, 'receipt_mode' => 'on_request',
    ]);
    Promotion::query()->delete();
    Coupon::query()->delete();
    // El seeder de demostración trae ventas: aquí solo cuentan las nuevas.
    $this->lastSeededSale = (int) Sale::query()->max('id');
    $this->sales = fn () => Sale::query()->where('id', '>', $this->lastSeededSale);

    $this->settings = FiscalSetting::create([
        'enabled' => true, 'legal_name' => 'BODEGA DEMO SAC', 'address' => 'Av. Lima 123', 'ubigeo' => '150101',
        'department' => 'LIMA', 'province' => 'LIMA', 'district' => 'LIMA',
    ]);

    $this->branch = Branch::query()->first();
    $this->admin = User::factory()->create(['role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id')]);

    $product = Product::create([
        'name' => 'Arroz',
        'category_id' => Category::create(['name' => 'Abarrotes'])->id,
        'base_unit_id' => Unit::create(['name' => 'Kilogramo', 'short_name' => 'kg'])->id,
    ]);
    $this->variant = Variant::create(['product_id' => $product->id, 'sku' => 'ARROZ', 'qr_code' => 'QR-ARROZ', 'price' => Money::fromFloat(10.00, 'PEN')]);
    $this->expensive = Variant::create(['product_id' => $product->id, 'sku' => 'SACO', 'qr_code' => 'QR-SACO', 'price' => Money::fromFloat(750.00, 'PEN')]);

    $register = CashRegister::create(['branch_id' => $this->branch->id, 'name' => 'Caja 1']);
    resolve(OpenRegisterAction::class)->execute($register, $this->admin->id, 0);

    $this->actingAs($this->admin);

    $this->gateway = Mockery::mock(FiscalGateway::class);
    $this->app->instance(FiscalGateway::class, $this->gateway);

    $this->sell = function (?string $receipt, array $customer = [], ?int $variantId = null) {
        $pos = Livewire::test(PosTerminal::class)
            ->call('addToCart', 'variant', $variantId ?? $this->variant->id)
            ->call('openPayment');

        if ($receipt !== null) {
            $pos->call('setReceiptType', $receipt);
        }

        foreach ($customer as $field => $value) {
            $pos->set($field, $value);
        }

        return $pos->call('processSale');
    };
});

test('el RUC se valida con su dígito verificador', function () {
    expect(CustomerDocument::isValidRuc('20000000001'))->toBeTrue()
        ->and(CustomerDocument::isValidRuc('20100070970'))->toBeTrue()
        ->and(CustomerDocument::isValidRuc('20000000002'))->toBeFalse()
        ->and(CustomerDocument::isValidRuc('30000000001'))->toBeFalse()
        ->and(fn () => CustomerDocument::of(CustomerDocument::DNI, '123'))->toThrow(InvalidArgumentException::class);
});

test('el importe en letras sigue la forma de SUNAT', function () {
    $words = new AmountInWords;

    expect($words->format(12345, 'PEN'))->toBe('SON CIENTO VEINTITRES CON 45/100 SOLES')
        ->and($words->format(2100000, 'PEN'))->toBe('SON VEINTIUN MIL CON 00/100 SOLES')
        ->and($words->format(100000000, 'USD'))->toBe('SON UN MILLON CON 00/100 DÓLARES AMERICANOS')
        ->and($words->format(10099, 'PEN'))->toBe('SON CIEN CON 99/100 SOLES');
});

test('las líneas del comprobante suman exactamente la venta aunque haya descuento', function () {
    // Tres líneas de 3.33 con impuesto (9.99) y un descuento global que deja 8.50.
    $sale = new FiscalSaleData(
        saleId: 1, companyId: 1, branchId: 1, issuedAt: new DateTimeImmutable, currency: 'PEN',
        receiptType: 'boleta', customerDocType: '-', customerDocNumber: '-', customerName: null, customerAddress: null,
        netAmount: 720, taxAmount: 130, totalAmount: 850, taxRate: 0.18, onCredit: false, dueDate: null,
        lines: [
            new FiscalSaleLine('A', 'Uno', 1, 333),
            new FiscalSaleLine('B', 'Dos', 3, 333),
            new FiscalSaleLine('C', 'Tres', 1, 333),
            new FiscalSaleLine('D', 'Regalo', 1, 0),
        ],
    );
    $document = new FiscalDocument([
        'document_type' => DocumentType::Boleta, 'series' => 'B001', 'number' => 7,
        'customer_doc_type' => '-', 'customer_doc_number' => '-', 'customer_name' => 'CLIENTES VARIOS',
    ]);

    $payload = resolve(PayloadBuilder::class)->build($document, $sale, $this->settings, '20000000001');

    expect($payload->lines)->toHaveCount(3)
        ->and($payload->totalAmount)->toBe(850)
        ->and($payload->taxAmount)->toBe(130)
        ->and($payload->taxedAmount)->toBe(720)
        ->and(array_sum(array_map(fn ($l) => $l->baseAmount + $l->taxAmount, $payload->lines)))->toBe(850)
        ->and($payload->amountInWords)->toBe('SON OCHO CON 50/100 SOLES');

    foreach ($payload->lines as $line) {
        // SUNAT tolera un céntimo entre el IGV de la línea y su base por la tasa.
        expect(abs($line->taxAmount - $line->baseAmount * 0.18))->toBeLessThanOrEqual(1.0);
    }
});

test('el correlativo avanza sin saltos y la serie de la sucursal tiene prioridad', function () {
    $allocator = resolve(SeriesAllocator::class);

    expect($allocator->next(DocumentType::Boleta, $this->branch->id))->toBe(['series' => 'B001', 'number' => 1])
        ->and($allocator->next(DocumentType::Boleta, $this->branch->id))->toBe(['series' => 'B001', 'number' => 2]);

    FiscalSeries::create(['branch_id' => $this->branch->id, 'document_type' => '03', 'series' => 'B002']);

    expect($allocator->next(DocumentType::Boleta, $this->branch->id))->toBe(['series' => 'B002', 'number' => 1])
        ->and($allocator->next(DocumentType::Boleta, null))->toBe(['series' => 'B001', 'number' => 3]);

    // Si la venta se revierte, el número vuelve a quedar libre.
    try {
        DB::transaction(function () use ($allocator) {
            $allocator->next(DocumentType::Factura, null);
            throw new RuntimeException('venta revertida');
        });
    } catch (RuntimeException) {
    }

    expect($allocator->next(DocumentType::Factura, null))->toBe(['series' => 'F001', 'number' => 1]);
});

test('una venta con boleta se numera, se envía y queda aceptada con su CDR', function () {
    $this->gateway->shouldReceive('send')->twice()->andReturn(GatewayResult::accepted('<xml/>', base64_encode('zip'), 'abc'));

    ($this->sell)('boleta')->assertHasNoErrors();
    ($this->sell)('boleta')->assertHasNoErrors();

    $documents = FiscalDocument::query()->orderBy('id')->get();
    $sale = ($this->sales)()->latest('id')->first();

    expect($documents->map->fullNumber()->all())->toBe(['B001-00000001', 'B001-00000002'])
        ->and($documents->last()->status)->toBe(FiscalStatus::Accepted)
        ->and($documents->last()->customer_name)->toBe('CLIENTES VARIOS')
        ->and($documents->last()->cdr)->toBe(base64_encode('zip'))
        ->and($sale->fiscal_status)->toBe('accepted')
        ->and($sale->fiscal_document_number)->toBe('B001-00000002');
});

test('sin comprobante pedido no se emite nada, salvo que el negocio lo exija en todas las ventas', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());

    ($this->sell)(null)->assertHasNoErrors();
    expect(FiscalDocument::count())->toBe(0)
        ->and(($this->sales)()->latest('id')->value('fiscal_status'))->toBeNull();

    $this->company->update(['receipt_mode' => 'always']);
    ($this->sell)('')->assertHasNoErrors();

    expect(FiscalDocument::query()->sole()->document_type)->toBe(DocumentType::Boleta);
});

test('la factura exige un RUC válido y la venta no se registra si falta', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());

    ($this->sell)('factura', ['customerDocNumber' => '20000000002', 'customerName' => 'CLIENTE SAC'])
        ->assertHasErrors('customer');
    ($this->sell)('factura', ['customerDocNumber' => '20000000001', 'customerName' => ''])
        ->assertHasErrors('customer');

    expect(($this->sales)()->count())->toBe(0);

    ($this->sell)('factura', ['customerDocNumber' => '20000000001', 'customerName' => 'CLIENTE SAC', 'customerAddress' => 'Jr. Uno 1'])
        ->assertHasNoErrors();

    $document = FiscalDocument::query()->sole();
    expect($document->fullNumber())->toBe('F001-00000001')
        ->and($document->customer_doc_type)->toBe('6');
});

test('desde S/ 700 la boleta pide el documento del cliente', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());

    ($this->sell)('boleta', [], $this->expensive->id)->assertHasErrors('customer');
    expect(($this->sales)()->count())->toBe(0);

    ($this->sell)('boleta', ['customerDocType' => '1', 'customerDocNumber' => '12345678', 'customerName' => 'Ana Pérez'], $this->expensive->id)
        ->assertHasNoErrors();

    expect(FiscalDocument::query()->sole()->customer_doc_number)->toBe('12345678');
});

test('un rechazo deja el número usado y volver a emitir toma el siguiente', function () {
    $this->gateway->shouldReceive('send')->once()
        ->andReturn(new GatewayResult(FiscalStatus::Rejected, '2017', 'El RUC del emisor no existe'));
    ($this->sell)('boleta');

    $sale = ($this->sales)()->sole();
    expect($sale->fiscal_status)->toBe('rejected')
        ->and($sale->fiscal_errors)->toContain('2017');

    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());
    Livewire::test(SalesHistory::class)->call('retryFiscalEmission', $sale->id);

    expect(FiscalDocument::query()->orderBy('id')->get()->map(fn ($d) => [$d->fullNumber(), $d->status])->all())
        ->toBe([['B001-00000001', FiscalStatus::Rejected], ['B001-00000002', FiscalStatus::Accepted]]);
});

test('un fallo temporal se reintenta con el mismo número y al agotar intentos queda sin enviar', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::retry('0109 - servicio no disponible'));
    config(['queue.default' => 'null']);
    ($this->sell)('boleta');

    $document = FiscalDocument::query()->sole();
    $job = new SendFiscalDocumentJob($document->id, $document->company_id);

    expect(fn () => app()->call($job->handle(...)))->toThrow(RuntimeException::class);
    expect($document->fresh()->status)->toBe(FiscalStatus::Pending)
        ->and($document->fresh()->attempts)->toBe(1);

    $job->failed(new RuntimeException('agotado'));
    expect($document->fresh()->status)->toBe(FiscalStatus::Failed)
        ->and(($this->sales)()->sole()->fiscal_status)->toBe('failed');

    // Reintentar a mano reutiliza el número: el comprobante nunca llegó a SUNAT.
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());
    config(['queue.default' => 'sync']);
    Livewire::test(SalesHistory::class)->call('retryFiscalEmission', ($this->sales)()->sole()->id);

    expect(FiscalDocument::query()->sole()->status)->toBe(FiscalStatus::Accepted);
});

test('greenter arma y firma el XML del comprobante sin conectarse a SUNAT', function () {
    $sale = new FiscalSaleData(
        saleId: 1, companyId: 1, branchId: 1, issuedAt: new DateTimeImmutable('2026-12-01 15:00:00 UTC'), currency: 'PEN',
        receiptType: 'factura', customerDocType: '6', customerDocNumber: '20100070970', customerName: 'CLIENTE SAC', customerAddress: 'Jr. Uno 1',
        netAmount: 1695, taxAmount: 305, totalAmount: 2000, taxRate: 0.18, onCredit: false, dueDate: null,
        lines: [new FiscalSaleLine('ARROZ', 'Arroz', 2, 2000, 'KGM')],
    );
    $document = new FiscalDocument([
        'document_type' => DocumentType::Factura, 'series' => 'F001', 'number' => 15,
        'customer_doc_type' => '6', 'customer_doc_number' => '20100070970', 'customer_name' => 'CLIENTE SAC',
    ]);
    $payload = resolve(PayloadBuilder::class)->build($document, $sale, $this->settings, '20000000001');

    $gateway = new GreenterGateway;
    $see = GreenterFactory::create(new FiscalCredentials(false, '20000000001', null, null, null));
    $xml = (string) $see->getXmlSigned($gateway->toInvoice($payload));

    expect($xml)->toContain('<cbc:ID>F001-15</cbc:ID>')
        ->toContain('<cbc:IssueDate>2026-12-01</cbc:IssueDate>')
        ->toContain('20100070970')
        ->toContain('<cbc:PayableAmount currencyID="PEN">20.00</cbc:PayableAmount>')
        ->toContain('<cbc:TaxAmount currencyID="PEN">3.05</cbc:TaxAmount>')
        ->toContain('unitCode="KGM"')
        ->toContain('SON VEINTE CON 00/100 SOLES')
        ->toContain('<ds:DigestValue>');
});

test('la clave SOL y el certificado se guardan cifrados y no vuelven al navegador', function () {
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    $cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'BODEGA DEMO'], $key), null, $key, 365);
    openssl_x509_export($cert, $certPem);
    openssl_pkey_export($key, $keyPem);

    $component = Livewire::test(FiscalSettingsForm::class)
        ->set('environment', 'production')
        ->set('sol_user', 'FACTURA1')
        ->set('sol_password', 'clave-secreta')
        ->set('certificateFile', UploadedFile::fake()->createWithContent('cert.pem', $certPem.$keyPem))
        ->call('save')
        ->assertHasNoErrors();

    $raw = DB::table('fiscal_settings')->first();
    $settings = FiscalSetting::query()->sole();

    expect($raw->sol_password)->not->toContain('clave-secreta')
        ->and($raw->certificate)->not->toContain('PRIVATE KEY')
        ->and($settings->sol_password)->toBe('clave-secreta')
        ->and($settings->certificate)->toContain('PRIVATE KEY')
        ->and($settings->certificate_expires_at->isFuture())->toBeTrue()
        ->and($component->get('sol_password'))->toBe('')
        ->and(json_encode($component->snapshot))->not->toContain('clave-secreta');
});

test('no se activa la emisión sin RUC válido ni pasa a producción sin credenciales', function () {
    $this->company->update(['fiscal_number' => '123']);
    Livewire::test(FiscalSettingsForm::class)->set('enabled', true)->call('save')->assertHasErrors('enabled');

    $this->company->update(['fiscal_number' => '20000000001']);
    Livewire::test(FiscalSettingsForm::class)->set('environment', 'production')->call('save')->assertHasErrors('environment');

    Livewire::test(FiscalSettingsForm::class)->set('series.'.FiscalSeries::where('document_type', '03')->value('id'), 'F009')
        ->call('save')->assertHasErrors();
});

test('solo quien ve el historial descarga el XML y el CDR, y solo de su empresa', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted('<Invoice/>', base64_encode('PK-zip')));
    ($this->sell)('boleta');
    $sale = ($this->sales)()->sole();

    $this->get(route('fiscal.sale-file', [$sale->id, 'xml']))->assertOk()->assertSee('<Invoice/>', false);
    $this->get(route('fiscal.sale-file', [$sale->id, 'cdr']))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="R-20000000001-03-B001-1.zip"');

    $other = FiscalDocument::query()->sole()->replicate()->fill(['sale_id' => $sale->id]);
    $other->company_id = Company::create(['name' => 'Otra'])->id;
    $other->number = 99;
    $other->saveQuietly();
    $this->get(route('fiscal.sale-file', [$sale->id, 'xml']))->assertOk()->assertSee('<Invoice/>', false);

    $this->actingAs(User::factory()->create(['role_id' => null]))
        ->get(route('fiscal.sale-file', [$sale->id, 'xml']))->assertForbidden();
});

test('los datos de la venta para el comprobante salen con nombre y unidad del catálogo', function () {
    $this->gateway->shouldReceive('send')->once()->andReturn(GatewayResult::accepted());
    ($this->sell)('boleta');

    $data = resolve(FiscalSaleSource::class)->find(($this->sales)()->sole()->id);

    expect($data->lines[0]->description)->toBe('Arroz')
        ->and($data->lines[0]->unitCode)->toBe('KGM')
        ->and($data->totalAmount)->toBe(1000)
        ->and($data->receiptType)->toBe('boleta');
});
