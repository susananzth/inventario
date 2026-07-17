<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Domain\Models\User;

final class ToggleTwoFactorAction
{
    /**
     * Toggles 2FA status using a stub implementation.
     */
    public function execute(User $user): bool
    {
        if ($user->two_factor_confirmed_at !== null) {
            $user->update([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);

            return false;
        }

        $user->update([
            'two_factor_secret' => 'STUB_SECRET_' . bin2hex(random_bytes(10)),
            'two_factor_recovery_codes' => json_encode(['STUB-RECOVERY-1', 'STUB-RECOVERY-2', 'STUB-RECOVERY-3']),
            'two_factor_confirmed_at' => now(),
        ]);

        return true;
    }
}
