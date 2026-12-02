<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $fillable = ['titulo', 'tipo', 'descripcion', 'fecha_inicio', 'fecha_fin', 'ubicacion', 'estado', 'imagen_path', 'hora', 'animales_estimados', 'cupos_comunitarios'];

    protected $casts = ['fecha_inicio' => 'date', 'fecha_fin' => 'date'];
}
