<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La fuente única del rol es roles/user_roles. Esta migración copia a user_roles
 * cualquier rol que solo exista en la columna heredada users.role y luego la elimina.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->whereNotNull('role')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('user_roles')->whereColumn('user_roles.user_id', 'users.id'))
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $roleId = DB::table('roles')->where('nombre', $user->role)->value('id');
                    if (! $roleId) {
                        $roleId = DB::table('roles')->insertGetId([
                            'nombre' => $user->role, 'descripcion' => null,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    DB::table('user_roles')->insert([
                        'user_id' => $user->id, 'role_id' => $roleId,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });

        // SQLite (pruebas) no puede eliminar una columna indexada; PostgreSQL lo hace sin problema.
        if (Schema::hasIndex('users', ['role'])) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex(['role']);
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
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
