<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Http\Livewire;

use App\Modules\Accounting\Domain\Models\Account;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Component;

class AccountsForm extends Component
{
    use RequiresPermission;

    public bool $isOpen = false;

    public string $code = '';

    public string $name = '';

    public string $type = 'asset';

    public bool $is_group = false;

    protected $listeners = ['createAccount' => 'openCreator'];

    public function openCreator(): void
    {
        $this->requirePermission('accounting.accounts.manage');
        $this->requireSharedCatalogEditable();
        $this->reset(['code', 'name', 'type', 'is_group']);
        $this->isOpen = true;
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|max:20|unique:accounting_accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,income,expense',
            'is_group' => 'boolean',
        ];
    }

    public function save(): void
    {
        $this->requirePermission('accounting.accounts.manage');
        $this->requireSharedCatalogEditable();
        $this->validate();

        Account::create([
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'is_group' => $this->is_group,
            'is_active' => true,
        ]);

        $this->isOpen = false;
        $this->dispatch('accountCreated'); // Emit to refresh datatable
        session()->flash('success', 'Cuenta registrada correctamente');
    }

    public function render()
    {
        return view('livewire.accounting.accounts-form');
    }
}
