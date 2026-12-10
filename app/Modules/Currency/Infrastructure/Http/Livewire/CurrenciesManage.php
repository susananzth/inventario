<?php

declare(strict_types=1);

namespace App\Modules\Currency\Infrastructure\Http\Livewire;

use App\Modules\Currency\Domain\Models\Currency;
use App\Shared\Infrastructure\Support\HasDatatable;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CurrenciesManage extends Component
{
    use HasDatatable;
    use RequiresPermission;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $symbol = '';

    public bool $isBase = false;

    public function mount(): void
    {
        $this->requirePermission('currency.manage');
        $this->sortColumn = 'code';
    }

    public function openModal(?string $id = null): void
    {
        $this->requirePermission('currency.manage');
        $this->reset(['code', 'name', 'symbol', 'isBase']);
        $this->editingId = $id;

        if ($id) {
            $currency = Currency::findOrFail($id);
            $this->code = $currency->code;
            $this->name = $currency->name;
            $this->symbol = $currency->symbol;
            $this->isBase = $currency->is_base;
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        $this->requirePermission('currency.manage');
        $this->requireSharedCatalogEditable();
        $this->validate([
            'code' => 'required|string|size:3|unique:currencies,code,'.($this->editingId ? "'$this->editingId'" : 'NULL'),
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:10',
            'isBase' => 'boolean',
        ]);

        if ($this->isBase) {
            Currency::where('code', '!=', $this->code)->update(['is_base' => false]);
        }

        Currency::updateOrCreate(
            ['code' => $this->editingId ?? strtoupper($this->code)],
            [
                'code' => strtoupper($this->code),
                'name' => $this->name,
                'symbol' => $this->symbol,
                'is_base' => $this->isBase,
            ]
        );

        session()->flash('success', 'Moneda guardada exitosamente.');
        $this->showModal = false;
    }

    public function render()
    {
        $currencies = Currency::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%"))
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.currency.currencies-manage', compact('currencies'));
    }
}
