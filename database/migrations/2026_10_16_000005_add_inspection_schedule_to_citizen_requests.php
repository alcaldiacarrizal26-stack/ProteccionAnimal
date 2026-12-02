<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citizen_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('citizen_requests', 'fecha_inspeccion')) {
                $table->date('fecha_inspeccion')->nullable();
            }
            if (! Schema::hasColumn('citizen_requests', 'hora_inspeccion')) {
                $table->string('hora_inspeccion', 5)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('citizen_requests', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('citizen_requests', 'fecha_inspeccion')) {
                $columns[] = 'fecha_inspeccion';
            }
            if (Schema::hasColumn('citizen_requests', 'hora_inspeccion')) {
                $columns[] = 'hora_inspeccion';
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
