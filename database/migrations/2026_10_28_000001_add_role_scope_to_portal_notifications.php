<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_notifications')) {
            return;
        }

        if (! Schema::hasColumn('portal_notifications', 'rol_destino')) {
            Schema::table('portal_notifications', function (Blueprint $table): void {
                $table->string('rol_destino', 24)->nullable()->index();
            });
        }

        // Clasifica las notificaciones antiguas según el rol actual de su destinatario.
        DB::table('portal_notifications')
            ->whereNull('rol_destino')
            ->orderBy('id')
            ->chunkById(500, function ($notifications): void {
                foreach ($notifications as $notification) {
                    $role = DB::table('user_roles')
                        ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                        ->where('user_roles.user_id', $notification->user_id)
                        ->orderBy('roles.id')
                        ->value('roles.nombre') ?? 'ciudadano';

                    DB::table('portal_notifications')
                        ->where('id', $notification->id)
                        ->update(['rol_destino' => $role]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('portal_notifications', 'rol_destino')) {
            Schema::table('portal_notifications', function (Blueprint $table): void {
                $table->dropIndex(['rol_destino']);
                $table->dropColumn('rol_destino');
            });
        }
    }
};
