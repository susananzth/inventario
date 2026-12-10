<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Sales\Domain\Models\CashRegister;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use Illuminate\Validation\ValidationException;

final class OpenRegisterAction
{
    public function execute(CashRegister $register, int $userId, float $openingAmount): CashRegisterSession
    {
        // Require the register to not have an ongoing session
        $activeSession = CashRegisterSession::where('cash_register_id', $register->id)
            ->whereNull('closed_at')
            ->first();

        if ($activeSession) {
            throw ValidationException::withMessages([
                'cash_register_id' => 'Esta caja ya tiene una sesión abierta.',
            ]);
        }

        // We could also forbid a user from opening multiple registers at the same time:
        $userActiveSession = CashRegisterSession::where('user_id', $userId)
            ->whereNull('closed_at')
            ->first();

        if ($userActiveSession) {
            throw ValidationException::withMessages([
                'user_id' => 'El cajero ya tiene una sesión activa en otra caja.',
            ]);
        }

        return CashRegisterSession::create([
            'cash_register_id' => $register->id,
            'user_id' => $userId,
            'opened_at' => now(),
            'opening_amount' => $openingAmount,
        ]);
    }
}
