<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->string('cuidador_nombre', 100)->nullable();
            $table->string('cuidador_apellido', 100)->nullable();
            $table->string('cuidador_cedula', 40)->nullable();
            $table->string('cuidador_telefono', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->dropColumn(['cuidador_nombre', 'cuidador_apellido', 'cuidador_cedula', 'cuidador_telefono']);
        });
    }
};
