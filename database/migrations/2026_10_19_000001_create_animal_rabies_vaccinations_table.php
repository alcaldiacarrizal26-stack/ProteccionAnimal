<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animal_rabies_vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('vaccinated_at');
            $table->string('vaccine_name', 180);
            $table->string('health_entity', 220);
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['animal_id', 'vaccinated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_rabies_vaccinations');
    }
};
