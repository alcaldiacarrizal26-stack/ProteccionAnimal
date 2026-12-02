<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $columns = ['firma_path', 'sello_path', 'nombre_firmante', 'cedula_firmante', 'articulo_legal'];
        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn('users', $column)
        ));

        if ($existingColumns !== []) {
            Schema::table('users', function (Blueprint $table) use ($existingColumns): void {
                $table->dropColumn($existingColumns);
            });
        }

        foreach (['firmas', 'sellos'] as $directory) {
            Storage::disk('local')->deleteDirectory($directory);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('firma_path')->nullable();
            $table->string('sello_path')->nullable();
            $table->string('nombre_firmante', 180)->nullable();
            $table->string('cedula_firmante', 40)->nullable();
            $table->string('articulo_legal')->nullable();
        });
    }
};
