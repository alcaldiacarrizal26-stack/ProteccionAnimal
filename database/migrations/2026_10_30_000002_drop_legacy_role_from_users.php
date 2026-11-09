<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deja roles/user_roles como única fuente de verdad del rol.
 * Antes de eliminar users.role se copia a user_roles el rol de cualquier usuario
 * que aún no tenga una fila en la tabla pivote.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        if (Schema::hasTable('roles') && Schema::hasTable('user_roles')) {
            DB::table('users')->select('id', 'role')->orderBy('id')->each(function ($user): void {
                $name = $user->role ?: 'ciudadano';
                if (DB::table('user_roles')->where('user_id', $user->id)->exists()) {
                    return;
                }
                $roleId = DB::table('roles')->where('nombre', $name)->value('id');
                if (! $roleId) {
                    $roleId = DB::table('roles')->insertGetId([
                        'nombre' => $name, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('user_roles')->insert([
                    'user_id' => $user->id, 'role_id' => $roleId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        }

        if (Schema::hasIndex('users', ['role'])) {
            Schema::table('users', fn (Blueprint $table) => $table->dropIndex(['role']));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role', 24)->default('ciudadano')->index();
            });
        }
    }
};
