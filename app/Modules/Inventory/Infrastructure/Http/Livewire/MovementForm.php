<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Inventory\Application\Actions\RegisterMovementAction;
use App\Modules\Inventory\Application\DTOs\MovementData;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Domain\ValueObjects\Money;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class MovementForm extends Component
{
    public string $type = 'in'; // in, out

    public ?int $branch_id = null;

    public ?int $variant_id = null;

    public ?int $batch_id = null;

    public string $status = 'disponible'; // disponible, danado

    public string $quantity = '';

    public string $reason = '';

    public function mount(): void
    {
        if (! auth()->user()?->hasPermissionTo('inventory.movements.create')) {
            abort(403);
        }
    }

    public function getRules()
    {
        return [
            'type' => ['required', 'in:in,out'],
            'branch_id' => ['required', TenantRule::exists('branches')],
            'variant_id' => ['required', TenantRule::exists('variants')],
            'status' => ['required', 'in:disponible,danado,en_evaluacion'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function save(RegisterMovementAction $action)
    {
        $this->validate();

        try {
            $action->execute(new MovementData(
                branch_id: (int) $this->branch_id,
                variant_id: (int) $this->variant_id,
                batch_id: $this->batch_id,
                user_id: auth()->id(),
                type: $this->type,
                quantity: (float) $this->quantity,
                cost: Money::fromFloat(0, resolve(CompanySettingsProvider::class)->current()->currency), // TODO: costo promedio/PEPS
                status: $this->status,
                reason: $this->reason
            ));

            session()->flash('success', 'Movimiento registrado correctamente.');

            return to_route('inventory.kardex');
        } catch (\Exception $e) {
            $this->addError('quantity', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.inventory.movement-form', [
            // In a real scenario, this branch list is constrained by user assignment
            'branches' => auth()->user()?->branches()->exists() ? auth()->user()->branches : Branch::all(),
            'variants' => Variant::with('product')->get(),
        ]);
    }
}
