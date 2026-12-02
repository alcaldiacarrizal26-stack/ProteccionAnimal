<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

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

        $admin = config('initial-admin');
        $admin['email'] = mb_strtolower((string) ($admin['email'] ?? ''));
        $existingAdmin = User::where('email', $admin['email'] ?? '')->first();
        $cedulaRules = ['required', 'regex:/^[VE]-[0-9]{1,8}$/i'];
        if (! $existingAdmin) {
            $cedulaRules[] = 'unique:users,cedula';
        }

        $validated = Validator::make($admin, [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'cedula' => $cedulaRules,
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', Password::min(10)->mixedCase()->numbers()->symbols()],
        ])->validate();

        if ($existingAdmin) {
            $user = $existingAdmin;
        } else {
            $user = User::create([
                'nombre' => $validated['nombre'],
                'apellido' => $validated['apellido'],
                'cedula' => $validated['cedula'],
                'email' => mb_strtolower($validated['email']),
                'password' => $validated['password'],
                'acepto_politicas' => true,
                'email_verified_at' => now(),
            ]);
        }

        $user->assignRole('administrador');
    }
}
