<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Http\Livewire;

use App\Modules\Company\Application\Actions\UpdateCompanyAction;
use App\Modules\Company\Application\DTOs\CompanyData;
use App\Modules\Company\Domain\Models\Company;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class Settings extends Component
{
    public string $name = '';

    public ?string $fiscal_number = null;

    public string $base_currency = 'USD';

    public ?string $fiscal_regime = null;

    /** Porcentaje (18 = 18 %). Se guarda como fracción (0.18). */
    public float $tax_percent = 18;

    public bool $prices_include_tax = true;

    public bool $allow_negative_stock = true;

    public string $receipt_mode = 'on_request';

    public function mount(): void
    {
        if (! auth()->user()?->hasPermissionTo('company.settings.view')) {
            abort(403, 'No tienes permiso para ver la configuración de la empresa.');
        }

        $company = Company::first();
        if ($company) {
            $this->name = $company->name;
            $this->fiscal_number = $company->fiscal_number;
            $this->base_currency = $company->base_currency;
            $this->fiscal_regime = $company->fiscal_regime;
            $this->tax_percent = round((float) $company->tax_rate * 100, 2);
            $this->prices_include_tax = (bool) $company->prices_include_tax;
            $this->allow_negative_stock = (bool) $company->allow_negative_stock;
            $this->receipt_mode = $company->receipt_mode;
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'fiscal_number' => ['nullable', 'string', 'max:50'],
            'base_currency' => ['required', 'string', 'size:3'],
            'fiscal_regime' => ['nullable', 'string', 'max:100'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'prices_include_tax' => ['boolean'],
            'allow_negative_stock' => ['boolean'],
            'receipt_mode' => ['required', 'in:always,on_request'],
        ];
    }

    public function save(UpdateCompanyAction $action)
    {
        if (! auth()->user()?->hasPermissionTo('company.settings.edit')) {
            abort(403, 'No tienes permiso para editar la configuración.');
        }

        $this->validate();

        $action->execute(CompanyData::fromArray([
            'name' => $this->name,
            'fiscal_number' => $this->fiscal_number,
            'base_currency' => $this->base_currency,
            'fiscal_regime' => $this->fiscal_regime,
            'tax_rate' => round($this->tax_percent / 100, 4),
            'prices_include_tax' => $this->prices_include_tax,
            'allow_negative_stock' => $this->allow_negative_stock,
            'receipt_mode' => $this->receipt_mode,
        ]));

        session()->flash('success', 'Configuración de empresa actualizada con éxito.');
    }

    public function render()
    {
        return view('livewire.company.settings');
    }
}
