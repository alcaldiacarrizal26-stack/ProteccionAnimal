<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('request_types')) {
            Schema::create('request_types', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 60)->unique();
                $table->string('nombre', 180);
                $table->text('descripcion')->nullable();
                $table->boolean('activo')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('request_statuses')) {
            Schema::create('request_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 80);
                $table->text('descripcion')->nullable();
                $table->boolean('es_final')->default(false);
                $table->timestamps();
            });
        }

        $now = now();
        DB::table('request_types')->upsert(
            [
                ['codigo' => 'exhibiciones_eventos', 'nombre' => 'Avales o permisos para exhibiciones y eventos', 'descripcion' => 'Actividades y eventos que involucren animales domésticos.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
                ['codigo' => 'establecimiento_comercial', 'nombre' => 'Permiso para establecimiento comercial de fauna', 'descripcion' => 'Permisos para establecimientos comerciales relacionados con fauna.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
                ['codigo' => 'animales_peligrosos', 'nombre' => 'Certificado de tenencia de animales potencialmente peligrosos', 'descripcion' => 'Registro y evaluación de tenencia responsable.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
                ['codigo' => 'aval_esterilizacion', 'nombre' => 'Aval Jornada de Esterilización', 'descripcion' => 'Solicitud de aval para jornadas de esterilización.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
            ],
            ['codigo'],
            ['nombre', 'descripcion', 'activo', 'updated_at']
        );

        DB::table('request_statuses')->upsert(
            [
                ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Solicitud recibida y pendiente de revisión.', 'es_final' => false, 'created_at' => $now, 'updated_at' => $now],
                ['codigo' => 'aprobada', 'nombre' => 'Aprobada', 'descripcion' => 'Solicitud aprobada por la Dirección.', 'es_final' => true, 'created_at' => $now, 'updated_at' => $now],
                ['codigo' => 'rechazada', 'nombre' => 'Rechazada', 'descripcion' => 'Solicitud rechazada por la Dirección.', 'es_final' => true, 'created_at' => $now, 'updated_at' => $now],
            ],
            ['codigo'],
            ['nombre', 'descripcion', 'es_final', 'updated_at']
        );

        if (! Schema::hasTable('citizen_requests')) {
            Schema::create('citizen_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('request_type_id')->constrained('request_types')->restrictOnDelete();
                $table->foreignId('status_id')->constrained('request_statuses')->restrictOnDelete();
                $table->string('numero_solicitud', 32)->unique();
                $table->json('datos');
                $table->json('documentos')->nullable();
                $table->text('motivo_rechazo')->nullable();
                $table->timestamp('fecha_solicitud')->useCurrent();
                $table->timestamp('fecha_aprobacion')->nullable();
                $table->date('fecha_inspeccion')->nullable();
                $table->string('hora_inspeccion', 5)->nullable();
                $table->timestamp('leido_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status_id']);
                $table->index(['request_type_id', 'status_id']);
            });
        }

        if (! Schema::hasTable('portal_notifications')) {
            Schema::create('portal_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('titulo', 180);
                $table->text('mensaje');
                $table->string('tipo', 40)->default('general');
                $table->string('url')->nullable();
                $table->timestamp('leida_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_notifications');
        Schema::dropIfExists('citizen_requests');
        Schema::dropIfExists('request_statuses');
        Schema::dropIfExists('request_types');
    }
};
