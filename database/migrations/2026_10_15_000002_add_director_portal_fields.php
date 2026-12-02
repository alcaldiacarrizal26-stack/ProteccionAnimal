<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'firma_path')) {
                $t->string('firma_path')->nullable();
            }if (! Schema::hasColumn('users', 'nombre_firmante')) {
                $t->string('nombre_firmante', 180)->nullable();
            }if (! Schema::hasColumn('users', 'cedula_firmante')) {
                $t->string('cedula_firmante', 40)->nullable();
            }if (! Schema::hasColumn('users', 'articulo_legal')) {
                $t->string('articulo_legal')->nullable();
            }
        });
        Schema::table('campaigns', function (Blueprint $t) {
            if (! Schema::hasColumn('campaigns', 'hora')) {
                $t->string('hora', 5)->nullable();
            }if (! Schema::hasColumn('campaigns', 'animales_estimados')) {
                $t->unsignedInteger('animales_estimados')->default(0);
            }if (! Schema::hasColumn('campaigns', 'cupos_comunitarios')) {
                $t->unsignedInteger('cupos_comunitarios')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $t) {
            $t->dropColumn(['hora', 'animales_estimados', 'cupos_comunitarios']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['firma_path', 'nombre_firmante', 'cedula_firmante', 'articulo_legal']);
        });
    }
};
