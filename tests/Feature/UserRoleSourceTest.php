<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRoleSourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('cedula')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('role_id');
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });
    }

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
