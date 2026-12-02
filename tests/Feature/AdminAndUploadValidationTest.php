<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndUploadValidationTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedLocalStorage;

    private function user(string $email, string $role): User
    {
        $user = User::create([
            'nombre' => 'Persona',
            'apellido' => 'Prueba',
            'cedula' => 'V-'.str_pad((string) (User::count() + 1), 8, '0', STR_PAD_LEFT),
            'email' => $email,
            'password' => 'Password123!',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);

        return $user->fresh();
    }

    private function reportData(UploadedFile $evidence): array
    {
        return [
            'tipo' => 'Animal abandonado',
            'ubicacion' => 'Plaza de Carrizal',
            'descripcion' => 'Validación de carga de evidencia.',
            'evidencias' => [$evidence],
        ];
    }

    private function oversizedJpeg(): UploadedFile
    {
        $jpeg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgDAgEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAAP/aAAgCAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAf/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgCAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=', true);
        $content = str_pad($jpeg, 10 * 1024 * 1024 + 1, "\0");

        return UploadedFile::fake()->createWithContent('evidence.jpg', $content);
    }

    public function test_admin_can_access_management_and_create_a_user(): void
    {
        Notification::fake();
        $admin = $this->user('admin@example.test', 'administrador');

        $this->actingAs($admin)->get(route('admin.panel'))->assertOk();
        $this->actingAs($admin)->get(route('admin.usuarios'))->assertOk();
        $this->actingAs($admin)->post(route('admin.usuarios.store'), [
            'nombre' => 'Nuevo',
            'apellido' => 'Usuario',
            'tipo_cedula' => 'V',
            'numero_cedula' => '12345678',
            'telefono' => '04141234567',
            'email' => 'new-user@example.test',
            'role' => 'ciudadano',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('admin.usuarios'));

        $created = User::where('email', 'new-user@example.test')->firstOrFail();
        $this->assertSame('ciudadano', $created->role);
        $this->assertDatabaseHas('admin_audits', ['action' => 'usuario_creado']);
    }

    public function test_admin_can_reply_to_support_ticket_and_change_its_status(): void
    {
        $admin = $this->user('admin@example.test', 'administrador');
        $citizen = $this->user('citizen@example.test', 'ciudadano');
        $ticket = SupportTicket::create([
            'user_id' => $citizen->id,
            'asunto' => 'No puedo cargar un archivo',
            'tipo_falla' => 'Error al cargar información',
            'descripcion' => 'El formulario rechaza el adjunto.',
            'estado' => 'pendiente',
            'numero_ticket' => 'ST-2026-TEST0001',
        ]);

        $this->actingAs($admin)->get(route('admin.soporte'))->assertOk();
        $this->actingAs($admin)->patch(route('admin.soporte.reply', $ticket), [
            'respuesta' => 'Intenta nuevamente con un archivo JPG.',
            'estado' => 'en_proceso',
        ])->assertRedirect();

        $this->assertSame('en_proceso', $ticket->fresh()->estado);
        $this->assertSame('Intenta nuevamente con un archivo JPG.', $ticket->fresh()->respuesta);
        $this->assertDatabaseHas('admin_audits', ['action' => 'ticket_respondido']);
    }

    public function test_case_report_rejects_non_image_evidence(): void
    {
        $this->fakeLocalStorage();
        $citizen = $this->user('citizen@example.test', 'ciudadano');

        $this->actingAs($citizen)
            ->from(route('ciudadano.reportes'))
            ->post(route('ciudadano.reportes.store'), $this->reportData(
                UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n%%EOF"),
            ))
            ->assertRedirect(route('ciudadano.reportes'))
            ->assertSessionHasErrors('evidencias.0');

        $this->assertDatabaseCount('case_reports', 0);
        Storage::disk('local')->assertDirectoryEmpty('reportes');
    }

    public function test_case_report_rejects_evidence_over_the_size_limit(): void
    {
        $this->fakeLocalStorage();
        $citizen = $this->user('citizen@example.test', 'ciudadano');

        $this->actingAs($citizen)
            ->from(route('ciudadano.reportes'))
            ->post(route('ciudadano.reportes.store'), $this->reportData(
                $this->oversizedJpeg(),
            ))
            ->assertRedirect(route('ciudadano.reportes'))
            ->assertSessionHasErrors('evidencias.0');

        $this->assertDatabaseCount('case_reports', 0);
        Storage::disk('local')->assertDirectoryEmpty('reportes');
    }
}
