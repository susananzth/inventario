<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure\Http\Livewire;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Sales\Application\Actions\CloseRegisterAction;
use App\Modules\Sales\Application\Actions\OpenRegisterAction;
use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class RegistersManage extends Component
{
    public $activeSession = null;
    public ?int $selected_cash_register_id = null;
    public string $opening_amount = '0.00';
    public string $actual_close_amount = '';
    public string $close_notes = '';

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('sales.registers.manage')) {
            abort(403);
        }
        $this->refreshSession();
    }

    public function refreshSession(): void
    {
        $this->activeSession = CashRegisterSession::with('cashRegister.branch')
            ->where('user_id', auth()->id())
            ->whereNull('closed_at')
            ->first();
    }

    public function openRegister(OpenRegisterAction $action)
    {
        $this->validate([
            'selected_cash_register_id' => 'required|exists:cash_registers,id',
            'opening_amount' => 'required|numeric|min:0',
        ]);

        try {
            $register = CashRegister::findOrFail($this->selected_cash_register_id);
            $action->execute($register, auth()->id(), (float) $this->opening_amount);
            session()->flash('success', 'Turno en caja iniciado con éxito.');
            $this->refreshSession();
        } catch (\Exception $e) {
            $this->addError('open', $e->getMessage());
        }
    }

    public function closeRegister(CloseRegisterAction $action)
    {
        $this->validate([
            'actual_close_amount' => 'required|numeric|min:0',
        ]);

        if ($this->activeSession) {
            $action->execute($this->activeSession, (float) $this->actual_close_amount, $this->close_notes);
            session()->flash('success', 'Arqueo y cierre de caja procesado correctamente.');
            $this->actual_close_amount = '';
            $this->close_notes = '';
            $this->refreshSession();
        }
    }

    public function render()
    {
        // En un caso real filtramos por las sucursales a las que pertenece el cajero
        $userBranches = auth()->user()->branches()->pluck('branch_id');
        $availableRegisters = CashRegister::whereIn('branch_id', $userBranches)->where('is_active', true)->get();

        return view('livewire.sales.registers-manage', [
            'availableRegisters' => $availableRegisters,
        ]);
    }
}
