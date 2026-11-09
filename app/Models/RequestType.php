<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequestType extends Model
{
    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    public function requests(): HasMany
    {
        return $this->hasMany(CitizenRequest::class, 'request_type_id');
    }
}
