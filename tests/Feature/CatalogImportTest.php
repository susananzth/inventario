<?php

use App\Modules\Catalog\Application\Actions\ImportProductsCsvAction;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Catalog\Infrastructure\Http\Livewire\ProductImport;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
    $this->user = User::factory()->create([
        'role_id' => User::where('email', 'admin@invexpyme.com')->value('role_id'),
    ]);
    $this->csv = fn (string $content) => tap(tempnam(sys_get_temp_dir(), 'csv'), fn ($f) => file_put_contents($f, $content));
});

test('each csv row is validated and reports its line', function () {
    $path = ($this->csv)("nombre,precio,categoria,costo,codigo_barras,sku\n"
        ."Arroz,\"4,50\",Abarrotes,3.2,111111,IMP-1\n"
        .",3,,,,\n"
        ."Azúcar,0,,,,\n"
        ."Sal,2,,abc,,\n"
        ."Fideos,3.5,Abarrotes,,111111,IMP-2\n"
        ."Aceite,9,,,222222,IMP-1\n"
        ."Harina,3.1,,,333333,IMP-3\n");

    $report = resolve(ImportProductsCsvAction::class)->analyze($path);

    expect(collect($report['valid'])->pluck('name')->all())->toBe(['Arroz', 'Harina'])
        ->and($report['valid'][0]['price'])->toBe(4.5)
        ->and(collect($report['errors'])->pluck('line')->all())->toBe([3, 4, 5, 6, 7]);
});

test('a missing required column stops the import', function () {
    $report = resolve(ImportProductsCsvAction::class)->analyze(($this->csv)("producto,valor\nArroz,3\n"));

    expect($report['valid'])->toBe([])->and($report['errors'][0]['message'])->toContain('nombre');
});

test('semicolon files with bom and existing skus are handled', function () {
    Variant::first()->update(['sku' => 'YA-EXISTE']);
    $path = ($this->csv)("\u{FEFF}nombre;precio;sku\nLeche;4,2;YA-EXISTE\nPan;0,5;PAN-1\n");

    $report = resolve(ImportProductsCsvAction::class)->analyze($path);

    expect($report['valid'])->toHaveCount(1)->and($report['valid'][0]['name'])->toBe('Pan')
        ->and($report['errors'][0]['message'])->toContain('YA-EXISTE');
});

test('the page previews and then imports only the valid rows', function () {
    $before = Product::count();
    $file = UploadedFile::fake()->createWithContent('productos.csv', "nombre,precio\nGalletas,1.5\n,2\nCaramelos,0.2\n");

    Livewire::actingAs($this->user)->test(ProductImport::class)
        ->set('file', $file)
        ->call('analyze')
        ->assertSee('Línea 3')
        ->call('import')
        ->assertSee('Se importaron 2 productos');

    expect(Product::count())->toBe($before + 2)
        ->and(Variant::where('qr_code', 'like', 'QR-P-%')->count())->toBe(2);
});

test('the browser cannot inject rows into the import', function () {
    Livewire::actingAs($this->user)->test(ProductImport::class)
        ->set('valid', [['name' => 'Hack', 'price' => 1.0]]);
})->throws(Exception::class, 'Cannot update locked property');

test('rows with more cells than columns do not break the import', function () {
    $report = resolve(ImportProductsCsvAction::class)->analyze(($this->csv)("nombre,precio\nSal,2,sobrante,otro\n"));

    expect($report['valid'])->toHaveCount(1);
});
