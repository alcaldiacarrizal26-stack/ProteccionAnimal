<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animal_veterinary_attentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('attended_at');
            $table->string('veterinarian', 180);
            $table->string('reason', 180);
            $table->text('diagnosis')->nullable();
            $table->text('treatment');
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();
            $table->index(['animal_id', 'attended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_veterinary_attentions');
    }
};
