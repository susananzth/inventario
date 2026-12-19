<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los administradores reciben todos los permisos al crearse la empresa; los de facturación
 * son nuevos, así que se registran y se les asignan a los administradores que ya existen.
 */
return new class extends Migration
{
    private const array PERMISSIONS = [
        'fiscal.settings.view' => 'Ver configuración de facturación electrónica',
        'fiscal.settings.edit' => 'Editar facturación electrónica (clave SOL y certificado)',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $key => $label) {
            DB::table('permissions')->updateOrInsert(
                ['key' => $key],
                ['module' => 'Fiscal', 'label' => $label, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $permissionIds = DB::table('permissions')->whereIn('key', array_keys(self::PERMISSIONS))->pluck('id');
        $adminRoleIds = DB::table('roles')->where('slug', 'administrador')->pluck('id');

        foreach ($adminRoleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('key', array_keys(self::PERMISSIONS))->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
