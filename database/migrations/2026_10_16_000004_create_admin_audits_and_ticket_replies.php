<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_audits')) {
            Schema::create('admin_audits', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('action', 100);
                $t->text('detail')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamps();
                $t->index('created_at');
            });
        }if (! Schema::hasColumn('support_tickets', 'respuesta')) {
            Schema::table('support_tickets', fn (Blueprint $t) => $t->text('respuesta')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('support_tickets', 'respuesta')) {
            Schema::table('support_tickets', fn (Blueprint $t) => $t->dropColumn('respuesta'));
        }Schema::dropIfExists('admin_audits');
    }
};
