<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaseType extends Model
{
    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    public function reports(): HasMany
    {
        return $this->hasMany(CaseReport::class, 'case_type_id');
    }
}
