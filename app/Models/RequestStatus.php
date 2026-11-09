<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequestStatus extends Model
{
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion'];

    public function requests(): HasMany
    {
        return $this->hasMany(CitizenRequest::class, 'status_id');
    }
}
