<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('role', 24)->default('ciudadano')->index();
            });
        }
        if (! Schema::hasColumn('users', 'telefono')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('telefono', 30)->nullable();
            });
        }
        Schema::create('animals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('nombre', 100);
            $t->string('especie', 40);
            $t->string('raza', 100)->nullable();
            $t->unsignedSmallInteger('edad_valor');
            $t->string('edad_unidad', 10);
            $t->string('sexo', 20);
            $t->decimal('peso_valor', 8, 2);
            $t->string('peso_unidad', 4);
            $t->string('color', 80);
            $t->boolean('esterilizado');
            $t->text('patologias')->nullable();
            $t->string('foto_path');
            $t->text('direccion');
            $t->string('cedula_path');
            $t->string('residencia_path');
            $t->string('vacunas_path');
            $t->string('numero_planilla', 32)->unique();
            $t->timestamps();
        });
        Schema::create('request_types', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 60)->unique();
            $t->string('nombre', 180);
            $t->text('descripcion')->nullable();
            $t->boolean('activo')->default(true)->index();
            $t->timestamps();
        });
        Schema::create('request_statuses', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 40)->unique();
            $t->string('nombre', 80);
            $t->text('descripcion')->nullable();
            $t->boolean('es_final')->default(false);
            $t->timestamps();
        });
        // Catálogos base: garantizan que las claves foráneas existan incluso si no se ejecutan seeders.
        $now = now();
        DB::table('request_types')->insert([
            ['codigo' => 'exhibiciones_eventos', 'nombre' => 'Avales o permisos para exhibiciones y eventos', 'descripcion' => 'Actividades y eventos que involucren animales domésticos.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'establecimiento_comercial', 'nombre' => 'Permiso para establecimiento comercial de fauna', 'descripcion' => 'Permisos para establecimientos comerciales relacionados con fauna.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'animales_peligrosos', 'nombre' => 'Certificado de tenencia de animales potencialmente peligrosos', 'descripcion' => 'Registro y evaluación de tenencia responsable.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'aval_esterilizacion', 'nombre' => 'Aval Jornada de Esterilización', 'descripcion' => 'Solicitud de aval para jornadas de esterilización.', 'activo' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('request_statuses')->insert([
            ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Solicitud recibida y pendiente de revisión.', 'es_final' => false, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'aprobada', 'nombre' => 'Aprobada', 'descripcion' => 'Solicitud aprobada por la Dirección.', 'es_final' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'rechazada', 'nombre' => 'Rechazada', 'descripcion' => 'Solicitud rechazada por la Dirección.', 'es_final' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        Schema::create('citizen_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('request_type_id')->constrained('request_types')->restrictOnDelete();
            $t->foreignId('status_id')->constrained('request_statuses')->restrictOnDelete();
            $t->foreignId('animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $t->string('numero_solicitud', 32)->unique();
            $t->json('datos');
            $t->json('documentos')->nullable();
            $t->text('motivo_rechazo')->nullable();
            $t->timestamp('fecha_solicitud')->useCurrent();
            $t->timestamp('fecha_aprobacion')->nullable();
            $t->timestamp('leido_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status_id']);
            $t->index(['request_type_id', 'status_id']);
        });
        Schema::create('case_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('tipo', 80);
            $t->text('ubicacion');
            $t->text('descripcion');
            $t->string('estado', 20)->default('pendiente')->index();
            $t->text('motivo_rechazo')->nullable();
            $t->string('numero_reporte', 32)->unique();
            $t->timestamps();
        });
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('asunto', 180);
            $t->string('tipo_falla', 80);
            $t->text('descripcion');
            $t->string('estado', 20)->default('pendiente')->index();
            $t->string('numero_ticket', 32)->unique();
            $t->timestamps();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 180);
            $t->string('tipo', 30)->default('otras');
            $t->text('descripcion');
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->string('ubicacion')->nullable();
            $t->string('estado', 20)->default('publicada')->index();
            $t->string('imagen_path')->nullable();
            $t->timestamps();
        });
        Schema::create('portal_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('titulo', 180);
            $t->text('mensaje');
            $t->string('tipo', 40)->default('general');
            $t->string('url')->nullable();
            $t->timestamp('leida_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['portal_notifications', 'campaigns', 'support_tickets', 'case_reports', 'citizen_requests', 'request_statuses', 'request_types', 'animals'] as $t) {
            Schema::dropIfExists($t);
        } if (Schema::hasColumn('users', 'telefono')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('telefono'));
        } if (Schema::hasColumn('users','role')) {
            Schema::table('users',fn (Blueprint $t) => $t->dropColumn('role'));
        }
    }
};
