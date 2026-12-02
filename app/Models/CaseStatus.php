<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaseStatus extends Model
{
    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    public function reports(): HasMany
    {
        return $this->hasMany(CaseReport::class, 'status_id');
    }
}
