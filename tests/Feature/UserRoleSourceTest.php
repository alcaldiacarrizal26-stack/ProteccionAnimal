<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRoleSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_role_is_read_from_user_roles_and_not_users_role_column(): void
    {
        $user = User::create([
            'nombre' => 'Prueba',
            'apellido' => 'Ciudadano',
            'cedula' => 'V-12345678',
            'email' => 'ciudadano@example.test',
            'password' => 'Password123!',
        ]);

        $user->assignRole('ciudadano');

        $this->assertSame('ciudadano', $user->fresh()->role);
        $this->assertFalse(Schema::hasColumn('users', 'role'));
    }

    public function test_assigning_a_new_operational_role_replaces_the_previous_role(): void
    {
        $user = User::create([
            'nombre' => 'Prueba',
            'apellido' => 'Usuario',
            'cedula' => 'V-87654321',
            'email' => 'usuario@example.test',
            'password' => 'Password123!',
        ]);

        $user->assignRole('ciudadano');
        $user->assignRole('director');

        $this->assertSame('director', $user->fresh()->role);
        $this->assertSame(1, $user->roles()->count());
    }
}
