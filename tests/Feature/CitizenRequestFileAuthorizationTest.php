<?php

namespace Tests\Feature;

use App\Models\CitizenRequest;
use App\Models\RequestStatus;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CitizenRequestFileAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedLocalStorage;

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
            'request_type_id' => RequestType::where('codigo', 'aval_esterilizacion')->value('id'),
            'status_id' => RequestStatus::where('codigo', 'pendiente')->value('id'),
            'numero_solicitud' => 'SOL-2026-PRIVATE001',
            'datos' => [],
            'documentos' => ['identidad' => 'solicitudes/owner/documento.pdf'],
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('ciudadano.solicitudes.archivo', [$request, 'identidad']))
            ->assertNotFound();
    }
}
