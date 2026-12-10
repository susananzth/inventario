<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas exists/unique limitadas a la empresa activa: las de Laravel consultan la tabla
 * directamente y no ven el ámbito global.
 */
final class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('company_id', resolve(TenantContext::class)->requireId());
    }

    public static function unique(string $table, string $column, mixed $ignoreId = null): Unique
    {
        $rule = Rule::unique($table, $column)->where('company_id', resolve(TenantContext::class)->requireId());

        return $ignoreId !== null ? $rule->ignore($ignoreId) : $rule;
    }
}
