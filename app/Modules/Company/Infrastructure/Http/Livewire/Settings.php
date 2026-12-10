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
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'fiscal_number' => ['nullable', 'string', 'max:50'],
            'base_currency' => ['required', 'string', 'size:3'],
            'fiscal_regime' => ['nullable', 'string', 'max:100'],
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
        ]));

        session()->flash('success', 'Configuración de empresa actualizada con éxito.');
    }

    public function render()
    {
        return view('livewire.company.settings');
    }
}
