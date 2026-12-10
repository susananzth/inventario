<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\Middleware;

use App\Shared\Infrastructure\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija la empresa activa con la del usuario autenticado.
 */
final readonly class SetCurrentCompany
{
    public function __construct(private TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenant->forget();

        $user = Auth::user();

        if ($user !== null) {
            $companyId = $user->getAttribute('company_id');

            if ($companyId === null && $this->tenant->isMulti()) {
                Auth::logout();
                abort(403, 'El usuario no pertenece a ninguna empresa.');
            }

            if ($companyId !== null) {
                $this->tenant->set((int) $companyId);
            }
        }

        return $next($request);
    }
}
