<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Http\Livewire;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Models\FiscalSeries;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Modules\Fiscal\Infrastructure\Certificates\CertificateReader;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Datos del emisor, entorno, clave SOL, certificado y series. La clave y el certificado son
 * de solo escritura: la pantalla dice si están cargados, pero nunca los devuelve al navegador.
 */
#[Layout('components.layouts.app')]
final class FiscalSettingsForm extends Component
{
    use RequiresPermission;
    use WithFileUploads;

    public bool $enabled = false;

    public string $environment = FiscalSetting::ENV_BETA;

    public string $provider = FiscalSetting::PROVIDER_SUNAT_DIRECT;

    public string $ose_url = '';

    /** Vacío = no cambiar el token guardado. */
    public string $ose_token = '';

    public string $legal_name = '';

    public string $trade_name = '';

    public string $address = '';

    public string $ubigeo = '';

    public string $department = '';

    public string $province = '';

    public string $district = '';

    public string $sol_user = '';

    /** Vacío = no cambiar la clave guardada. */
    public string $sol_password = '';

    public ?TemporaryUploadedFile $certificateFile = null;

    public string $certificatePassword = '';

    /** @var array<int, string> id de la serie => serie */
    public array $series = [];

    public function mount(): void
    {
        $this->requirePermission('fiscal.settings.view');

        $settings = FiscalSetting::current();
        $this->environment = $settings->environment;
        $this->provider = $settings->provider;
        $this->ose_url = (string) $settings->ose_url;
        $this->fill(array_map(fn ($v) => $v ?? '', $settings->only([
            'legal_name', 'trade_name', 'address', 'ubigeo', 'department', 'province', 'district', 'sol_user',
        ])));
        $this->enabled = (bool) $settings->enabled;
        $this->series = $this->seriesList()->pluck('series', 'id')->all();
    }

    public function save(): void
    {
        $this->requirePermission('fiscal.settings.edit');

        $this->validate([
            'enabled' => ['boolean'],
            'environment' => ['required', 'in:beta,production'],
            'provider' => ['required', 'in:sunat_direct,nubefact'],
            'ose_url' => ['nullable', 'url:https', 'max:255'],
            'ose_token' => ['nullable', 'string', 'max:255'],
            'legal_name' => ['required_if:enabled,true', 'nullable', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'address' => ['required_if:enabled,true', 'nullable', 'string', 'max:255'],
            'ubigeo' => ['required_if:enabled,true', 'nullable', 'digits:6'],
            'department' => ['nullable', 'string', 'max:60'],
            'province' => ['nullable', 'string', 'max:60'],
            'district' => ['nullable', 'string', 'max:60'],
            'sol_user' => ['nullable', 'alpha_num', 'max:30'],
            'sol_password' => ['nullable', 'string', 'max:100'],
            'certificatePassword' => ['nullable', 'string', 'max:100'],
            'certificateFile' => ['nullable', 'file', 'max:'.config('fiscal.certificate_max_kb', 64)],
        ], [
            'required_if' => 'Este dato es obligatorio para emitir comprobantes.',
            'ubigeo.digits' => 'El ubigeo tiene 6 dígitos (por ejemplo 150101 para Lima).',
        ]);

        $settings = FiscalSetting::current();
        $settings->fill([
            'enabled' => $this->enabled,
            'environment' => $this->environment,
            'provider' => $this->provider,
            'ose_url' => $this->clean($this->ose_url),
            'legal_name' => $this->clean($this->legal_name),
            'trade_name' => $this->clean($this->trade_name),
            'address' => $this->clean($this->address),
            'ubigeo' => $this->clean($this->ubigeo),
            'department' => $this->clean($this->department),
            'province' => $this->clean($this->province),
            'district' => $this->clean($this->district),
            'sol_user' => $this->clean($this->sol_user),
        ]);

        if ($this->ose_token !== '') {
            $settings->ose_token = $this->ose_token;
        }

        if ($this->sol_password !== '') {
            $settings->sol_password = $this->sol_password;
        }

        if ($this->certificateFile !== null) {
            $this->storeCertificate($settings);
        }

        $this->assertReadyToEmit($settings);
        $settings->save();
        $this->saveSeries();

        $this->reset('sol_password', 'ose_token', 'certificateFile', 'certificatePassword');
        session()->flash('success', 'Configuración de facturación guardada.');
    }

    public function render()
    {
        $settings = FiscalSetting::current();

        return view('livewire.fiscal.settings', [
            'hasPassword' => filled($settings->sol_password),
            'hasOseToken' => filled($settings->ose_token),
            'certificateExpiresAt' => $settings->certificate_expires_at,
            'ruc' => resolve(CompanySettingsProvider::class)->current()->fiscalNumber,
            'seriesRows' => $this->seriesList(),
        ]);
    }

    private function storeCertificate(FiscalSetting $settings): void
    {
        try {
            $certificate = resolve(CertificateReader::class)->read(
                (string) file_get_contents($this->certificateFile->getRealPath()),
                $this->certificatePassword,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['certificateFile' => $e->getMessage()]);
        } finally {
            $this->certificateFile->delete();
        }

        $settings->certificate = $certificate['pem'];
        $settings->certificate_expires_at = $certificate['expires_at'];
    }

    /** No se activa la emisión sin RUC válido ni, en producción, sin credenciales completas. */
    private function assertReadyToEmit(FiscalSetting $settings): void
    {
        if (! $settings->enabled) {
            return;
        }

        $ruc = (string) resolve(CompanySettingsProvider::class)->current()->fiscalNumber;
        if (! CustomerDocument::isValidRuc($ruc)) {
            throw ValidationException::withMessages(['enabled' => 'Primero escribe un RUC válido en la configuración del negocio.']);
        }

        if ($settings->usesOse()) {
            if (blank($settings->ose_url) || blank($settings->ose_token)) {
                throw ValidationException::withMessages(['provider' => 'Para emitir con Nubefact escribe la ruta y el token de tu cuenta.']);
            }

            return;
        }

        if ($settings->isProduction() && (blank($settings->sol_user) || blank($settings->sol_password) || blank($settings->certificate))) {
            throw ValidationException::withMessages(['environment' => 'Para producción carga el usuario SOL, la clave SOL y el certificado digital.']);
        }
    }

    private function saveSeries(): void
    {
        $rows = $this->seriesList()->keyBy('id');

        foreach ($this->series as $id => $value) {
            /** @var FiscalSeries|null $row */
            $row = $rows->get((int) $id);
            $value = strtoupper(trim((string) $value));

            if ($row === null || $value === $row->series) {
                continue;
            }

            $prefix = DocumentType::from($row->document_type)->seriesPrefix($row->series[0]);
            if (preg_match('/^'.$prefix.'[A-Z0-9]{3}$/', $value) !== 1) {
                throw ValidationException::withMessages(["series.{$id}" => "La serie empieza con {$prefix} y tiene 4 caracteres (por ejemplo {$prefix}001)."]);
            }

            if ($row->last_number > 0) {
                throw ValidationException::withMessages(["series.{$id}" => 'Esta serie ya emitió comprobantes: no se puede renombrar.']);
            }

            $row->update(['series' => $value]);
        }
    }

    /** Las series de boleta y factura existen desde que se abre la pantalla, para poder editarlas. */
    private function seriesList(): Collection
    {
        foreach ([DocumentType::Boleta, DocumentType::Factura] as $type) {
            FiscalSeries::query()->firstOrCreate(
                ['document_type' => $type->value, 'branch_id' => null],
                ['series' => $type->defaultSeries()],
            );
        }

        return FiscalSeries::query()->orderBy('document_type')->orderBy('series')->get();
    }

    private function clean(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
