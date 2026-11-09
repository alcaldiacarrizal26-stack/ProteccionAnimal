<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalSterilization extends Model
{
    protected $fillable = [
        'animal_id',
        'recorded_by',
        'sterilized_at',
        'document_path',
        'notes',
    ];

    protected $casts = [
        'sterilized_at' => 'date',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
