<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'ciudadano' => 'Usuario ciudadano registrado en la plataforma',
            'director' => 'Responsable de la gestión operativa',
            'administrador' => 'Administración de usuarios y configuración',
        ] as $nombre => $descripcion) {
            Role::firstOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
    }
}
