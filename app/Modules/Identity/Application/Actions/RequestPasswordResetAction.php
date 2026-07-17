<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Application\DTOs\RequestPasswordResetData;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

final class RequestPasswordResetAction
{
    /**
     * @throws ValidationException
     */
    public function execute(RequestPasswordResetData $data): string
    {
        $status = Password::sendResetLink(['email' => $data['email']]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return __($status);
    }
}
