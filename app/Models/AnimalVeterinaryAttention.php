<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalVeterinaryAttention extends Model
{
    protected $fillable = [
        'animal_id',
        'recorded_by',
        'attended_at',
        'veterinarian',
        'reason',
        'diagnosis',
        'treatment',
        'notes',
        'document_path',
    ];

    protected $casts = [
        'attended_at' => 'date',
    ];

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
