<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('case_reports', 'evidencias')) {
            Schema::table('case_reports', function (Blueprint $table) {
                $table->json('evidencias')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('case_reports', 'evidencias')) {
            Schema::table('case_reports', function (Blueprint $table) {
                $table->dropColumn('evidencias');
            });
        }
    }
};
