<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Campaign;
use App\Models\CaseReport;
use App\Models\CitizenRequest;
use App\Models\User;
use App\Notifications\BrandedVerifyEmailNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedLocalStorage;

    private function citizen(string $email = 'citizen@example.test', string $cedula = 'V-12345678'): User
    {
        $user = User::create([
            'nombre' => 'Ciudadana',
            'apellido' => 'Prueba',
            'cedula' => $cedula,
            'email' => $email,
            'password' => 'Password123!',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('ciudadano');

        return $user->fresh();
    }

    private function jpeg(string $name = 'evidence.jpg'): UploadedFile
    {
        $contents = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAf/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=', true);

        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    public function test_citizen_registration_creates_verified_role_assignment_and_sends_verification(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'nombre' => 'María',
            'apellido' => 'Pérez',
            'tipo_cedula' => 'V',
            'numero_cedula' => '12345678',
            'telefono' => '04141234567',
            'email' => 'maria@example.test',
            'password' => 'ClaveFuerte123!',
            'password_confirmation' => 'ClaveFuerte123!',
            'acepto_politicas' => '1',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'maria@example.test')->firstOrFail();
        $this->assertSame('ciudadano', $user->role);
        Notification::assertSentTo($user, BrandedVerifyEmailNotification::class);
    }

    public function test_resending_verification_sends_synchronously_and_shows_success_message(): void
    {
        Notification::fake();
        $user = User::create([
            'nombre' => 'Cuenta',
            'apellido' => 'Pendiente',
            'cedula' => 'V-11112222',
            'email' => 'pending@example.test',
            'password' => 'Password123!',
        ]);
        $user->assignRole('ciudadano');

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertDontSee('Cerrar sesión')
            ->assertSee('Reenviar correo de verificación')
            ->assertSessionMissing('status');

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, BrandedVerifyEmailNotification::class);
        $this->assertFalse(is_subclass_of(BrandedVerifyEmailNotification::class, ShouldQueue::class));
    }

    public function test_verification_link_verifies_account_before_login(): void
    {
        $user = User::create([
            'nombre' => 'Cuenta',
            'apellido' => 'Pendiente',
            'cedula' => 'V-22223333',
            'email' => 'verify-after-login@example.test',
            'password' => 'Password123!',
        ]);
        $user->assignRole('ciudadano');
        $mail = (new BrandedVerifyEmailNotification)->toMail($user);
        $verificationUrl = $mail->viewData['actionUrl'];
        $verificationPath = parse_url($verificationUrl, PHP_URL_PATH);
        $verificationQuery = parse_url($verificationUrl, PHP_URL_QUERY);

        $this->assertNotFalse(parse_url($verificationUrl, PHP_URL_HOST));
        $this->assertIsString($verificationPath);
        $this->assertIsString($verificationQuery);
        $this->get('https://public.example.test'.$verificationPath.'?'.$verificationQuery)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Correo verificado correctamente. Ya puedes iniciar sesión.');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('ciudadano.panel'));
    }

    public function test_authenticated_pages_and_logout_are_not_cached(): void
    {
        $citizen = $this->citizen();

        $panelResponse = $this->actingAs($citizen)
            ->get(route('ciudadano.panel'))
            ->assertOk();
        $this->assertStringContainsString('no-store', $panelResponse->headers->get('Cache-Control'));

        $logoutResponse = $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertStringContainsString('no-store', $logoutResponse->headers->get('Cache-Control'));
        $logoutResponse->assertHeader('Pragma', 'no-cache');

        $this->get(route('ciudadano.panel'))->assertRedirect(route('login'));
    }

    public function test_citizen_can_register_an_animal_with_required_private_documents(): void
    {
        $this->fakeLocalStorage();
        $citizen = $this->citizen();

        $this->actingAs($citizen)->post(route('ciudadano.animales.store'), [
            'nombre' => 'Luna',
            'especie' => 'Canino',
            'raza' => 'Mestiza',
            'edad_valor' => 3,
            'edad_unidad' => 'años',
            'sexo' => 'Hembra',
            'peso_valor' => '10.50',
            'peso_unidad' => 'kg',
            'color' => 'Marrón',
            'esterilizado' => '1',
            'direccion' => 'Carrizal',
            'foto' => $this->jpeg('foto.jpg'),
            'cedula' => $this->pdf('cedula.pdf'),
            'residencia' => $this->pdf('residencia.pdf'),
            'vacunas' => $this->pdf('vacunas.pdf'),
        ])->assertRedirect(route('ciudadano.animales'));

        $animal = Animal::where('nombre', 'Luna')->firstOrFail();
        $this->assertSame($citizen->id, $animal->user_id);
        Storage::disk('local')->assertExists($animal->foto_path);
        Storage::disk('local')->assertExists($animal->cedula_path);
        Storage::disk('local')->assertExists($animal->residencia_path);
        Storage::disk('local')->assertExists($animal->vacunas_path);
    }

    public function test_animal_registration_rejects_missing_required_uploads(): void
    {
        $this->actingAs($this->citizen())
            ->from(route('ciudadano.animales.create'))
            ->post(route('ciudadano.animales.store'), [
                'nombre' => 'Luna',
                'especie' => 'Canino',
            ])
            ->assertRedirect(route('ciudadano.animales.create'))
            ->assertSessionHasErrors(['foto', 'cedula', 'residencia', 'vacunas']);

        $this->assertSame(0, Animal::count());
    }

    public function test_citizen_cannot_view_another_citizens_animal(): void
    {
        $owner = $this->citizen();
        $otherCitizen = $this->citizen('other@example.test', 'V-87654321');
        $animal = Animal::create([
            'user_id' => $owner->id,
            'nombre' => 'Luna',
            'especie' => 'Canino',
            'edad_valor' => 2,
            'edad_unidad' => 'años',
            'sexo' => 'Hembra',
            'peso_valor' => 10,
            'peso_unidad' => 'kg',
            'color' => 'Marrón',
            'esterilizado' => false,
            'foto_path' => 'animal.jpg',
            'direccion' => 'Carrizal',
            'cedula_path' => 'cedula.pdf',
            'residencia_path' => 'residencia.pdf',
            'vacunas_path' => 'vacunas.pdf',
            'numero_planilla' => 'PA-2026-TEST0001',
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('ciudadano.animales.show', $animal))
            ->assertNotFound();
    }

    public function test_citizen_can_submit_an_aval_request_and_upload_its_documents(): void
    {
        $this->fakeLocalStorage();
        $citizen = $this->citizen();

        $this->actingAs($citizen)->post(route('ciudadano.solicitudes.store'), [
            'tipo' => 'aval_esterilizacion',
            'motivo' => 'Jornada comunitaria de esterilización',
            'fecha_jornada' => today()->addDays(3)->toDateString(),
            'horario' => '08:00 a 12:00',
            'animales_estimados' => 20,
            'cupos_comunitarios' => 10,
            'telefono' => '04141234567',
            'medico_nombre' => 'Ana',
            'medico_apellido' => 'Pérez',
            'medico_cedula' => 'V-12345678',
            'titulo_medico' => $this->pdf('titulo.pdf'),
            'colegiacion' => $this->pdf('colegiacion.pdf'),
        ])->assertRedirect(route('ciudadano.solicitudes'));

        $request = CitizenRequest::where('user_id', $citizen->id)->firstOrFail();
        $this->assertSame('aval_esterilizacion', $request->requestType->codigo);
        $this->assertSame('pendiente', $request->requestStatus->codigo);
        foreach ($request->documentos as $path) {
            Storage::disk('local')->assertExists($path);
        }
    }

    public function test_citizen_can_submit_a_case_report_with_evidence(): void
    {
        $this->fakeLocalStorage();
        $citizen = $this->citizen();

        $this->actingAs($citizen)->post(route('ciudadano.reportes.store'), [
            'tipo' => 'Animal abandonado',
            'ubicacion' => 'Plaza de Carrizal',
            'descripcion' => 'Se encontró un animal sin cuidador.',
            'evidencias' => [$this->jpeg()],
        ])->assertRedirect(route('ciudadano.reportes'));

        $report = CaseReport::where('user_id', $citizen->id)->firstOrFail();
        $this->assertSame('pendiente', $report->estado);
        $this->assertCount(1, $report->evidencias);
        Storage::disk('local')->assertExists($report->evidencias[0]);
    }

    public function test_report_upload_error_is_translated_and_does_not_create_a_report(): void
    {
        $citizen = $this->citizen();
        $temporaryImage = $this->jpeg();
        $failedUpload = new UploadedFile(
            $temporaryImage->getPathname(),
            'evidence.jpg',
            'image/jpeg',
            UPLOAD_ERR_INI_SIZE,
            true,
        );

        $this->actingAs($citizen)
            ->from(route('ciudadano.reportes'))
            ->post(route('ciudadano.reportes.store'), [
                'tipo' => 'Animal abandonado',
                'ubicacion' => 'Carrizal',
                'descripcion' => 'Reporte con archivo rechazado por PHP.',
                'evidencias' => [$failedUpload],
            ])
            ->assertRedirect(route('ciudadano.reportes'));

        $this->assertSame(
            'No se pudo recibir la imagen. Reduce su tamaño y vuelve a intentarlo.',
            session('errors')->first('evidencias.0'),
        );
        $this->assertSame(0, CaseReport::count());
    }

    public function test_citizen_profile_shows_personal_data_and_password_modal_action(): void
    {
        $citizen = $this->citizen();

        $this->actingAs($citizen)
            ->get(route('ciudadano.perfil'))
            ->assertOk()
            ->assertSee('INFORMACIÓN PERSONAL')
            ->assertSee($citizen->email)
            ->assertSee('Dispositivos conectados')
            ->assertSee('data-dialog-open="changePasswordModal"', false)
            ->assertSee('<dialog', false);
    }

    public function test_all_roles_use_the_same_profile_layout_and_security_modals(): void
    {
        $user = $this->citizen();

        foreach ([
            'ciudadano' => 'ciudadano.perfil',
            'director' => 'director.perfil',
            'administrador' => 'admin.perfil',
        ] as $role => $route) {
            $user->assignRole($role);

            $response = $this->actingAs($user)->get(route($route))->assertOk()
                ->assertSee('INFORMACIÓN PERSONAL')
                ->assertSee('Dispositivos conectados')
                ->assertSee('data-dialog-open="changeEmailModal"', false)
                ->assertSee('data-dialog-open="changePasswordModal"', false)
                ->assertSee('name="email"', false)
                ->assertSee('name="email" required', false)
                ->assertSee('value=""', false);

            $content = $response->getContent();
            $this->assertLessThan(
                strpos($content, 'Correo electrónico'),
                strpos($content, 'INFORMACIÓN PERSONAL'),
            );
        }
    }

    public function test_profile_lists_browser_names_and_closes_only_the_selected_session(): void
    {
        config(['session.driver' => 'database']);
        $citizen = $this->citizen();
        $otherSession = 'other-device-session';
        DB::table('sessions')->insert([
            'id' => $otherSession,
            'user_id' => $citizen->id,
            'ip_address' => '192.0.2.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($citizen)
            ->get(route('ciudadano.perfil'))
            ->assertOk()
            ->assertSee('Chrome · Windows')
            ->assertDontSee('192.0.2.1')
            ->assertSee('Cerrar sesión', false);

        $this->delete(route('ciudadano.perfil.dispositivos.destroy', $otherSession))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => $otherSession]);
    }

    public function test_admin_can_change_email_from_the_shared_profile_modal(): void
    {
        Notification::fake();
        $admin = $this->citizen();
        $admin->assignRole('administrador');

        $this->actingAs($admin)
            ->from(route('admin.perfil'))
            ->put(route('admin.perfil.correo'), [
                'email' => 'admin-new@example.test',
                'current_password' => 'Password123!',
                'profile_form' => 'email',
            ])
            ->assertRedirect(route('admin.perfil'))
            ->assertSessionHas('email_change_pending', true);

        $admin->refresh();
        $this->assertSame('citizen@example.test', $admin->email);
        $this->assertSame('admin-new@example.test', $admin->pending_email);
        $this->assertNotNull($admin->email_verified_at);
        Notification::assertSentTo(
            $admin,
            BrandedVerifyEmailNotification::class,
            fn (BrandedVerifyEmailNotification $notification): bool => $notification->targetEmail === 'admin-new@example.test',
        );
        $this->assertSame(
            'admin-new@example.test',
            $admin->routeNotificationForMail(new BrandedVerifyEmailNotification('admin-new@example.test')),
        );
        $this->get(route('admin.perfil'))
            ->assertOk()
            ->assertSee('Confirma tu nuevo correo')
            ->assertSee('Reenviar correo')
            ->assertSee('data-open-on-load', false);
        $this->post(route('admin.perfil.correo.reenviar'))
            ->assertRedirect(route('admin.perfil'))
            ->assertSessionHas('email_change_resent', true);
        Notification::assertSentTo(
            $admin,
            BrandedVerifyEmailNotification::class,
            fn (BrandedVerifyEmailNotification $notification): bool => $notification->targetEmail === 'admin-new@example.test',
        );
        $this->get(route('admin.perfil'))
            ->assertOk()
            ->assertSee('Reenviamos el correo de confirmación.');

        $verificationUrl = URL::temporarySignedRoute(
            'verification.email-change',
            now()->addMinutes(30),
            ['id' => $admin->id, 'hash' => sha1('admin-new@example.test')],
            absolute: false,
        );
        $this->get('https://public.example.test'.$verificationUrl)
            ->assertRedirect(route('admin.perfil'))
            ->assertSessionHas('email_change_complete', true);

        $admin->refresh();
        $this->assertSame('admin-new@example.test', $admin->email);
        $this->assertNull($admin->pending_email);
        $this->assertNotNull($admin->email_verified_at);
        $this->get(route('admin.perfil'))->assertOk()->assertSee('Actualización exitosa');
    }

    public function test_email_change_link_confirms_pending_address_without_login(): void
    {
        $user = $this->citizen();
        $user->pending_email = 'new-citizen@example.test';
        $user->save();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.email-change',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->pending_email)],
            absolute: false,
        );

        $this->get('https://public.example.test'.$verificationUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Correo actualizado y verificado. Ya puedes iniciar sesión.');

        $user->refresh();
        $this->assertSame('new-citizen@example.test', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_duplicate_email_change_validation_is_in_spanish(): void
    {
        $citizen = $this->citizen();
        $otherCitizen = $this->citizen('other@example.test', 'V-87654321');
        $otherCitizen->pending_email = 'pending@example.test';
        $otherCitizen->save();
        $message = 'Este correo electrónico ya está registrado o pendiente de confirmación por otra cuenta.';

        foreach (['other@example.test', 'pending@example.test'] as $email) {
            $this->actingAs($citizen)
                ->from(route('ciudadano.perfil'))
                ->put(route('ciudadano.perfil.correo'), [
                    'email' => $email,
                    'current_password' => 'Password123!',
                    'profile_form' => 'email',
                ])
                ->assertRedirect(route('ciudadano.perfil'))
                ->assertSessionHasErrors('email');

            $this->assertSame($message, session('errors')->first('email'));
        }
    }

    public function test_email_change_errors_appear_inside_the_modal_without_pink_banner(): void
    {
        $citizen = $this->citizen();
        $otherCitizen = $this->citizen('other@example.test', 'V-87654321');

        $this->actingAs($citizen)
            ->from(route('ciudadano.perfil'))
            ->put(route('ciudadano.perfil.correo'), [
                'email' => $otherCitizen->email,
                'current_password' => 'Incorrecta123!',
                'profile_form' => 'email',
            ])
            ->assertRedirect(route('ciudadano.perfil'))
            ->assertSessionHasErrors(['email', 'current_password']);

        $this->get(route('ciudadano.perfil'))
            ->assertOk()
            ->assertSee('Este correo electrónico ya está registrado o pendiente de confirmación por otra cuenta.')
            ->assertSee('La contraseña actual es incorrecta.')
            ->assertSee('data-open-on-load', false)
            ->assertDontSee('class="flash-error"', false);
    }

    public function test_director_login_redirects_to_director_panel(): void
    {
        $director = $this->citizen('director@example.test', 'V-87654321');
        $director->assignRole('director');

        $this->post(route('login'), [
            'email' => $director->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('director.panel'));
    }

    public function test_campaign_can_be_created_and_updated_without_leaking_old_flyers(): void
    {
        Storage::fake('public');
        $director = $this->citizen('director@example.test', 'V-11111111');
        $director->assignRole('director');

        $campaignData = [
            'tipo' => 'Esterilización',
            'fecha' => today()->addDays(3)->toDateString(),
            'hora' => '09:00',
            'lugar' => 'Carrizal',
            'animales_estimados' => 50,
            'cupos_comunitarios' => 10,
            'descripcion' => 'Jornada comunitaria de esterilización.',
        ];

        $this->actingAs($director)
            ->post(route('director.campanas.store'), $campaignData + ['flyer' => $this->jpeg('campaign.jpg')])
            ->assertRedirect(route('director.campanas'));

        $campaign = Campaign::firstOrFail();
        $oldFlyer = $campaign->imagen_path;
        Storage::disk('public')->assertExists($oldFlyer);

        $this->patch(
            route('director.campanas.update', $campaign),
            $campaignData + ['flyer' => $this->jpeg('updated-campaign.jpg')],
        )->assertRedirect(route('director.campanas'));

        $campaign->refresh();
        $this->assertNotSame($oldFlyer, $campaign->imagen_path);
        Storage::disk('public')->assertMissing($oldFlyer);
        Storage::disk('public')->assertExists($campaign->imagen_path);
    }

    public function test_password_reset_route_updates_the_password_with_a_valid_token(): void
    {
        $user = $this->citizen();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaClave123!',
            'password_confirmation' => 'NuevaClave123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NuevaClave123!', $user->fresh()->password));
    }

    public function test_database_seeder_creates_initial_admin_and_is_idempotent(): void
    {
        config(['initial-admin' => [
            'nombre' => 'Admin',
            'apellido' => 'Inicial',
            'cedula' => 'V-87654321',
            'email' => 'admin@example.test',
            'password' => 'AdminSeguro123!',
        ]]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame('administrador', $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertSame(1, User::where('email', 'admin@example.test')->count());
    }

    public function test_not_found_page_is_branded_and_customized(): void
    {
        $this->get('/missing-page')->assertNotFound()->assertSee('No encontramos esta página');
    }

    public function test_forbidden_and_expired_session_pages_are_customized(): void
    {
        Route::get('/test-forbidden-page', fn () => abort(403));
        Route::get('/test-expired-session-page', fn () => abort(419));
        Route::get('/test-server-error-page', fn () => throw new \RuntimeException('internal detail'));

        $this->get('/test-forbidden-page')->assertForbidden()->assertSee('Acceso denegado');
        $this->get('/test-expired-session-page')->assertStatus(419)->assertSee('Tu sesión ha caducado');

        config(['app.debug' => false]);
        $this->get('/test-server-error-page')
            ->assertServerError()
            ->assertSee('Ocurrió un error inesperado')
            ->assertDontSee('internal detail');
    }
}
