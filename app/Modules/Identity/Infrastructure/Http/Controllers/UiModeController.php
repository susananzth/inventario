<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UiModeController
{
    /** Cambia entre el menú de bodega (simple) y el completo (avanzado) para el usuario actual. */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['ui_mode' => $user->isSimpleMode() ? 'advanced' : 'simple'])->save();

        return redirect('/');
    }
}
