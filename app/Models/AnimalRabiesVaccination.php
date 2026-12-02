<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalRabiesVaccination extends Model
{
    protected $fillable = ['animal_id', 'vaccinated_at', 'vaccine_name', 'health_entity', 'registered_by'];

    protected $casts = ['vaccinated_at' => 'date'];

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /** @return BelongsTo<User, $this> */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
