<?php

namespace Tests\Feature;

use App\Models\CitizenRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CitizenRequestFileAuthorizationTest extends TestCase
{
    use UsesIsolatedLocalStorage;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['citizen_requests', 'user_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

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
        Schema::create('citizen_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->json('documentos')->nullable();
            $table->timestamps();
        });
    }

    public function test_citizen_cannot_download_another_citizens_request_file(): void
    {
        $this->fakeLocalStorage();
        $role = Role::create(['nombre' => 'ciudadano']);
        $owner = User::create([
            'nombre' => 'Dueño', 'apellido' => 'Solicitud', 'cedula' => 'V-11111111',
            'email' => 'owner@example.test', 'password' => 'Password123!',
        ]);
        // email_verified_at no es fillable: establecerlo explícitamente para superar el middleware verified.
        $owner->forceFill(['email_verified_at' => now()])->save();
        $owner->roles()->attach($role->id);
        $otherCitizen = User::create([
            'nombre' => 'Otro', 'apellido' => 'Ciudadano', 'cedula' => 'V-22222222',
            'email' => 'other@example.test', 'password' => 'Password123!',
        ]);
        $otherCitizen->forceFill(['email_verified_at' => now()])->save();
        $otherCitizen->roles()->attach($role->id);

        Storage::disk('local')->put('solicitudes/owner/documento.pdf', 'contenido privado');
        $request = CitizenRequest::create([
            'user_id' => $owner->id,
            'documentos' => ['identidad' => 'solicitudes/owner/documento.pdf'],
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('ciudadano.solicitudes.archivo', [$request, 'identidad']))
            ->assertNotFound();
    }
}
