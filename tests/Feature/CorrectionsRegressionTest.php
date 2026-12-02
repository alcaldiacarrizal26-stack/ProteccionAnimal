<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Models\CaseReport;
use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Models\RequestStatus;
use App\Models\RequestType;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BrandedVerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pruebas de regresión de las correcciones de seguridad y funcionalidad.
 * Usan las migraciones reales sobre SQLite en memoria (ver phpunit.xml).
 */
class CorrectionsRegressionTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedLocalStorage;

    private const PASSWORD = 'Password123!';

    private const NEW_PASSWORD = 'NuevaClave456#';

    private function makeUser(string $role, string $email, bool $verified = true): User
    {
        static $seq = 1000;
        $seq++;
        $user = User::create([
            'nombre' => ucfirst($role), 'apellido' => 'Prueba', 'cedula' => 'V-'.$seq,
            'email' => $email, 'password' => self::PASSWORD,
        ]);
        if ($verified) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $user->assignRole($role);

        return $user->fresh();
    }

    private function approvedRequest(User $owner): CitizenRequest
    {
        return CitizenRequest::create([
            'user_id' => $owner->id,
            'request_type_id' => RequestType::where('codigo', 'aval_esterilizacion')->value('id'),
            'status_id' => RequestStatus::where('codigo', 'aprobada')->value('id'),
            'numero_solicitud' => 'SOL-2026-TEST0001',
            'datos' => ['motivo' => 'Jornada de prueba'],
            'documentos' => [],
        ]);
    }

    // ---------- Prioridad alta ----------

    public function test_citizen_can_open_the_approval_document_of_their_request(): void
    {
        $this->makeUser('director', 'director@example.test');
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');
        $request = $this->approvedRequest($citizen);

        $this->actingAs($citizen)
            ->get(route('ciudadano.solicitudes.aprobacion', $request))
            ->assertOk()
            ->assertSee('SOL-2026-TEST0001');
    }

    public function test_citizen_cannot_open_the_approval_document_of_another_citizen(): void
    {
        $owner = $this->makeUser('ciudadano', 'owner@example.test');
        $other = $this->makeUser('ciudadano', 'other@example.test');
        $request = $this->approvedRequest($owner);

        $this->actingAs($other)
            ->get(route('ciudadano.solicitudes.aprobacion', $request))
            ->assertNotFound();
    }

    public function test_director_can_open_the_approval_document(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $request = $this->approvedRequest($this->makeUser('ciudadano', 'ciudadano@example.test'));

        $this->actingAs($director)
            ->get(route('director.solicitudes.aprobacion', $request))
            ->assertOk()
            ->assertSee('SOL-2026-TEST0001');
    }

    public function test_director_search_finds_requests_by_number_and_by_type_name(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $this->approvedRequest($this->makeUser('ciudadano', 'ciudadano@example.test'));

        $byNumber = $this->actingAs($director)->getJson(route('director.buscar', ['q' => 'test0001']));
        $byNumber->assertOk();
        $this->assertStringContainsString('SOL-2026-TEST0001', json_encode($byNumber->json(), JSON_UNESCAPED_UNICODE));

        $byType = $this->actingAs($director)->getJson(route('director.buscar', ['q' => 'esterilización']));
        $byType->assertOk();
        $this->assertStringContainsString('SOL-2026-TEST0001', json_encode($byType->json(), JSON_UNESCAPED_UNICODE));
    }

    // ---------- Parciales ----------

    public function test_director_email_change_requires_reverification_and_sends_the_link(): void
    {
        Notification::fake();
        $director = $this->makeUser('director', 'director@example.test');

        $this->actingAs($director)
            ->from(route('director.perfil'))
            ->put(route('director.perfil.correo'), ['email' => 'nuevo@example.test', 'current_password' => self::PASSWORD])
            ->assertRedirect(route('director.perfil'));

        $director->refresh();
        $this->assertSame('director@example.test', $director->email);
        $this->assertSame('nuevo@example.test', $director->pending_email);
        $this->assertNotNull($director->email_verified_at);
        Notification::assertSentTo(
            $director,
            BrandedVerifyEmailNotification::class,
            fn (BrandedVerifyEmailNotification $notification): bool => $notification->targetEmail === 'nuevo@example.test',
        );
    }

    public function test_director_password_change_invalidates_other_sessions(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $oldMac = Auth::guard('web')->hashPasswordForCookie($director->password);

        $this->actingAs($director)
            ->withSession(['password_hash_web' => $oldMac])
            ->put(route('director.perfil.contrasena'), [
                'current_password' => self::PASSWORD,
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ])->assertRedirect();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $director->fresh()->password));
        $this->assertOtherSessionIsLoggedOut($director->id, $oldMac, route('director.panel'));
    }

    public function test_admin_password_change_invalidates_other_sessions(): void
    {
        $admin = $this->makeUser('administrador', 'admin@example.test');
        $oldMac = Auth::guard('web')->hashPasswordForCookie($admin->password);

        $this->actingAs($admin)
            ->withSession(['password_hash_web' => $oldMac])
            ->patch(route('admin.perfil.update'), [
                'nombre' => 'Admin', 'apellido' => 'Prueba',
                'current_password' => self::PASSWORD,
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ])->assertRedirect();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $admin->fresh()->password));
        $this->assertOtherSessionIsLoggedOut($admin->id, $oldMac, route('admin.panel'));
    }

    private function assertOtherSessionIsLoggedOut(int $userId, string $staleMac, string $protectedUrl): void
    {
        // Una sesión abierta antes del cambio conserva el hash antiguo: debe ser expulsada.
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::findOrFail($userId))
            ->withSession(['password_hash_web' => $staleMac])
            ->get($protectedUrl)
            ->assertRedirect(route('login'));
    }

    public function test_community_animal_owner_gets_the_citizen_role(): void
    {
        $director = $this->makeUser('director', 'director@example.test');

        $this->actingAs($director)->post(route('director.censo.store'), [
            'especie' => 'Canino', 'sexo' => 'Macho', 'esterilizado' => 0,
            'direccion' => 'Calle 1, Carrizal',
            'cuidador_nombre' => 'Ana', 'cuidador_apellido' => 'Pérez',
            'cuidador_cedula' => 'V-12345678', 'cuidador_telefono' => '04141234567',
        ])->assertRedirect(route('director.censo'));

        $owner = User::where('email', 'censo-comunitario@proteccion-animal.invalid')->firstOrFail();
        $this->assertSame('ciudadano', $owner->role);
        $this->assertSame(1, Animal::where('user_id', $owner->id)->count());
    }

    public function test_director_can_register_animal_health_records(): void
    {
        $this->fakeLocalStorage();
        $director = $this->makeUser('director', 'director@example.test');
        $owner = $this->makeUser('ciudadano', 'ciudadano@example.test');
        $animal = Animal::create([
            'user_id' => $owner->id,
            'nombre' => 'Luna',
            'especie' => 'Canino',
            'edad_valor' => 2,
            'edad_unidad' => 'años',
            'sexo' => 'Hembra',
            'peso_valor' => 12,
            'peso_unidad' => 'kg',
            'color' => 'Marrón',
            'esterilizado' => false,
            'foto_path' => '',
            'direccion' => 'Carrizal',
            'cedula_path' => '',
            'residencia_path' => '',
            'vacunas_path' => '',
            'numero_planilla' => 'PA-2026-TEST0001',
        ]);

        $this->actingAs($director)
            ->post(route('director.censo.esterilizaciones.store', $animal), [
                'sterilized_at' => today()->toDateString(),
                'comprobante' => UploadedFile::fake()->createWithContent('comprobante.pdf', "%PDF-1.4\ncomprobante"),
            ])
            ->assertRedirect();

        $sterilization = AnimalSterilization::where('animal_id', $animal->id)->firstOrFail();
        $this->assertTrue($animal->fresh()->esterilizado);
        Storage::disk('local')->assertExists($sterilization->document_path);

        $this->post(route('director.censo.atenciones-veterinarias.store', $animal), [
            'attended_at' => today()->toDateString(),
            'veterinarian' => 'Dra. Prueba',
            'reason' => 'Consulta general',
            'treatment' => 'Control',
        ])->assertRedirect();

        $this->assertDatabaseHas('animal_veterinary_attentions', [
            'animal_id' => $animal->id,
            'recorded_by' => $director->id,
            'veterinarian' => 'Dra. Prueba',
            'document_path' => null,
        ]);
        $this->assertSame(1, AnimalVeterinaryAttention::where('animal_id', $animal->id)->count());
    }

    public function test_legacy_users_role_column_is_dropped_after_backfilling_user_roles(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'), 'La migración debe eliminar users.role.');

        $migration = require database_path('migrations/2026_10_30_000002_drop_legacy_role_from_users.php');
        $migration->down(); // vuelve a crear la columna heredada

        $id = DB::table('users')->insertGetId([
            'nombre' => 'Viejo', 'apellido' => 'Rol', 'cedula' => 'V-999', 'email' => 'viejo@example.test',
            'password' => 'x', 'role' => 'director', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertSame('director', User::findOrFail($id)->role);
        $this->assertSame(1, Role::where('nombre', 'director')->count());
    }

    // ---------- Auditoría y notificaciones ----------

    public function test_director_decisions_are_written_to_the_audit_log(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $request = $this->approvedRequest($this->makeUser('ciudadano', 'ciudadano@example.test'));

        $this->actingAs($director)
            ->patch(route('director.solicitudes.actualizar', $request), ['estado' => 'rechazada', 'motivo_rechazo' => 'Falta documentación'])
            ->assertRedirect();

        $audit = DB::table('admin_audits')->where('action', 'decision_solicitud')->first();
        $this->assertNotNull($audit);
        $this->assertSame($director->id, (int) $audit->user_id);
        $this->assertStringContainsString('SOL-2026-TEST0001', $audit->detail);
    }

    public function test_director_can_update_a_report_through_the_report_module(): void
    {
        Notification::fake();
        $director = $this->makeUser('director', 'director@example.test');
        $owner = $this->makeUser('ciudadano', 'ciudadano@example.test');
        $report = CaseReport::create([
            'user_id' => $owner->id,
            'tipo' => 'Animal abandonado',
            'ubicacion' => 'Carrizal',
            'descripcion' => 'Reporte de prueba.',
            'estado' => 'pendiente',
            'numero_reporte' => 'REP-2026-TEST0001',
        ]);

        $this->actingAs($director)
            ->patch(route('director.reportes.actualizar', $report), ['estado' => 'resuelto'])
            ->assertRedirect(route('director.reportes.detalle', $report));

        $this->assertSame('resuelto', $report->fresh()->estado);
        $this->assertDatabaseHas('admin_audits', [
            'user_id' => $director->id,
            'action' => 'decision_reporte',
        ]);
    }

    public function test_director_can_schedule_and_complete_an_establishment_inspection(): void
    {
        Notification::fake();
        $director = $this->makeUser('director', 'director@example.test');
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');
        $request = CitizenRequest::create([
            'user_id' => $citizen->id,
            'request_type_id' => RequestType::where('codigo', 'establecimiento_comercial')->value('id'),
            'status_id' => RequestStatus::where('codigo', 'aprobada')->value('id'),
            'numero_solicitud' => 'SOL-2026-INSPEC001',
            'datos' => [],
            'documentos' => [],
        ]);
        $inspectionDate = today()->addDay()->toDateString();

        $this->actingAs($director)
            ->post(route('director.solicitudes.agenda', $request), [
                'action' => 'inspeccion',
                'fecha_inspeccion' => $inspectionDate,
                'hora_inspeccion' => '10:30',
            ])
            ->assertRedirect(route('director.solicitudes.detalle', $request));

        $this->assertSame($inspectionDate, $request->fresh()->datos['fecha_inspeccion']);
        $this->assertFalse($request->fresh()->datos['inspeccion_realizada']);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $citizen->id,
            'titulo' => 'Inspección de establecimiento agendada',
        ]);

        $this->post(route('director.solicitudes.agenda', $request), [
            'action' => 'inspeccion_realizada',
        ])->assertRedirect(route('director.solicitudes.detalle', $request));

        $this->assertTrue($request->fresh()->datos['inspeccion_realizada']);
        $this->get(route('director.solicitudes.inspeccion-avala', $request))->assertOk();
    }

    public function test_director_report_analytics_uses_the_selected_date_range(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');
        CaseReport::create([
            'user_id' => $citizen->id,
            'tipo' => 'Animal abandonado',
            'ubicacion' => 'Carrizal',
            'descripcion' => 'Reporte incluido en el rango.',
            'estado' => 'resuelto',
            'numero_reporte' => 'REP-2026-RANGE001',
            'created_at' => today()->startOfDay(),
        ]);

        $this->actingAs($director)
            ->get(route('director.estadisticas', [
                'fecha_desde' => today()->toDateString(),
                'fecha_hasta' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('caseTotal', 1)
            ->assertViewHas('caseResolved', 1);
    }

    public function test_new_report_notifies_each_director_only_once(): void
    {
        $this->fakeLocalStorage();
        $director = $this->makeUser('director', 'director@example.test');
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');

        $this->actingAs($citizen)->post(route('ciudadano.reportes.store'), [
            'tipo' => 'Animal abandonado', 'ubicacion' => 'Plaza Bolívar', 'descripcion' => 'Perro solo desde ayer',
            'evidencias' => [UploadedFile::fake()->createWithContent(
                'foto.jpg',
                base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAf/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=', true)
            )],
        ])->assertRedirect(route('ciudadano.reportes'));

        $this->assertSame(1, CaseReport::count());
        $this->assertSame(1, PortalNotification::where('user_id', $director->id)->count());
    }

    public function test_new_request_creates_a_single_director_notification(): void
    {
        $director = $this->makeUser('director', 'director@example.test');
        $this->approvedRequest($this->makeUser('ciudadano', 'ciudadano@example.test'));

        $this->assertSame(1, PortalNotification::where('user_id', $director->id)->count());
    }

    // ---------- Cuentas desactivables y CSP ----------

    public function test_admin_can_deactivate_an_account_and_it_loses_access(): void
    {
        $admin = $this->makeUser('administrador', 'admin@example.test');
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');

        $this->actingAs($admin)->patch(route('admin.usuarios.estado', $citizen))->assertRedirect();
        $this->assertNotNull($citizen->fresh()->deactivated_at);
        $this->assertSame(1, DB::table('admin_audits')->where('action', 'usuario_desactivado')->count());

        $this->app['auth']->forgetGuards();
        $this->actingAs($citizen->fresh())->get(route('ciudadano.panel'))->assertRedirect(route('login'));

        $this->app['auth']->forgetGuards();
        $this->post(route('login'), ['email' => 'ciudadano@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->patch(route('admin.usuarios.estado', $citizen))->assertRedirect();
        $this->assertNull($citizen->fresh()->deactivated_at);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->makeUser('administrador', 'admin@example.test');

        $this->actingAs($admin)->patch(route('admin.usuarios.estado', $admin))->assertSessionHasErrors('role');
        $this->assertNull($admin->fresh()->deactivated_at);
    }

    public function test_non_admin_cannot_deactivate_accounts(): void
    {
        $citizen = $this->makeUser('ciudadano', 'ciudadano@example.test');
        $other = $this->makeUser('ciudadano', 'otro@example.test');

        $this->actingAs($citizen)->patch(route('admin.usuarios.estado', $other))->assertForbidden();
        $this->assertNull($other->fresh()->deactivated_at);
    }

    public function test_responses_include_a_content_security_policy(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src [^;]*'nonce-([^']+)'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src [^;]*'unsafe-inline'/", $csp);
        $this->assertMatchesRegularExpression("/style-src [^;]*'nonce-([^']+)'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/style-src [^;]*'unsafe-inline'/", $csp);
        $this->assertStringContainsString("style-src-attr 'none'", $csp);
        $this->assertSame(1, preg_match("/script-src [^;]*'nonce-([^']+)'/", $csp, $nonce));
        $nonceValue = $nonce[1] ?? '';
        $this->assertMatchesRegularExpression(
            '/<script\b[^>]*nonce="'.preg_quote($nonceValue, '/').'"/',
            $response->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/<meta property="csp-nonce" nonce="'.preg_quote($nonceValue, '/').'"/',
            $response->getContent(),
        );

        foreach (File::allFiles(resource_path('views')) as $view) {
            if (str_starts_with($view->getRelativePathname(), 'emails/')) {
                continue;
            }

            $markup = file_get_contents($view->getPathname());
            $this->assertIsString($markup);
            $path = $view->getRelativePathname();
            $this->assertDoesNotMatchRegularExpression('/\s(?:style|onclick|onchange|onsubmit)\s*=/i', $markup, $path);
            $this->assertDoesNotMatchRegularExpression('/<style(?![^>]*\bnonce=)/i', $markup, $path);
        }

        foreach (File::allFiles(resource_path('js')) as $script) {
            $source = file_get_contents($script->getPathname());
            $this->assertIsString($source);
            $this->assertDoesNotMatchRegularExpression(
                '/(?:\.style\s*(?:\.|\[)|setAttribute\(\s*[\'"]style[\'"])/i',
                $source,
                $script->getRelativePathname(),
            );
        }
    }
}
