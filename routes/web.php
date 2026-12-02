<?php

use App\Http\Controllers\Admin\AuditController as AdminAuditController;
use App\Http\Controllers\Admin\DatabaseController as AdminDatabaseController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Citizen\AnimalController as CitizenAnimalController;
use App\Http\Controllers\Citizen\CampaignController as CitizenCampaignController;
use App\Http\Controllers\Citizen\ReportController as CitizenReportController;
use App\Http\Controllers\Citizen\RequestController as CitizenRequestController;
use App\Http\Controllers\CitizenPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Director\AnimalControlController as DirectorAnimalControlController;
use App\Http\Controllers\Director\AnimalController as DirectorAnimalController;
use App\Http\Controllers\Director\CampaignController as DirectorCampaignController;
use App\Http\Controllers\Director\ReportController as DirectorReportController;
use App\Http\Controllers\Director\RequestController as DirectorRequestController;
use App\Http\Controllers\DirectorPortalController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/health/ready', HealthController::class)->name('health.ready');
Route::view('/politicas-privacidad', 'legal.policies')->name('legal.policies');

Route::middleware('guest')->group(function (): void {
    Route::get('/registro', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/registro', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/iniciar-sesion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:10,1')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:10,1')->name('google.callback');
    Route::get('/olvide-contrasena', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/olvide-contrasena', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:3,1')
        ->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::get('/verificar-correo', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/verificacion-notificar', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/cerrar-sesion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::get('/verificar-correo/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed:relative', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/verificar-cambio-correo/{id}/{hash}', [PortalProfileController::class, 'verifyEmailChange'])
    ->middleware(['signed:relative', 'throttle:6,1'])
    ->name('verification.email-change');

Route::middleware(['auth', 'auth.session', 'verified'])
    ->get('/mi-cuenta', DashboardController::class)
    ->name('dashboard');

Route::middleware(['auth', 'auth.session', 'verified', 'citizen'])
    ->prefix('ciudadano')
    ->name('ciudadano.')
    ->group(function (): void {
        $portalController = CitizenPortalController::class;
        $animalController = CitizenAnimalController::class;
        $requestController = CitizenRequestController::class;
        $reportController = CitizenReportController::class;
        $campaignController = CitizenCampaignController::class;

        Route::get('/buscar', [$portalController, 'search'])->name('buscar');
        Route::get('/panel', [$portalController, 'dashboard'])->name('panel');
        Route::get('/animales', [$animalController, 'index'])->name('animales');
        Route::get('/animales/registrar', [$animalController, 'create'])->name('animales.create');
        Route::post('/animales', [$animalController, 'store'])->middleware('throttle:10,1')->name('animales.store');
        Route::get('/animales/{animal}', [$animalController, 'show'])->name('animales.show');
        Route::get('/animales/{animal}/planilla', [$animalController, 'sheet'])->name('animales.planilla');
        Route::get('/animales/{animal}/archivo/{file}', [$animalController, 'file'])->name('animales.archivo');
        Route::get('/animales/{animal}/esterilizaciones/{sterilization}/archivo', [$animalController, 'sterilizationFile'])
            ->whereNumber('sterilization')
            ->name('animales.esterilizacion.archivo');
        Route::get('/animales/{animal}/atenciones-veterinarias/{attention}/archivo', [$animalController, 'veterinaryAttentionFile'])
            ->whereNumber('attention')
            ->name('animales.atencion-veterinaria.archivo');
        Route::delete('/animales/{animal}', [$animalController, 'destroy'])->name('animales.destroy');

        Route::get('/solicitudes', [$requestController, 'index'])->name('solicitudes');
        Route::get('/solicitudes/nueva', [$requestController, 'create'])->name('solicitudes.create');
        Route::post('/solicitudes', [$requestController, 'store'])->middleware('throttle:8,1')->name('solicitudes.store');
        Route::get('/solicitudes/{citizenRequest}/planilla', [$requestController, 'sheet'])->name('solicitudes.planilla');
        Route::get('/solicitudes/{citizenRequest}/archivo/{key}', [$requestController, 'file'])->name('solicitudes.archivo');
        Route::get('/solicitudes/{citizenRequest}/aprobacion', [$requestController, 'approval'])->name('solicitudes.aprobacion');
        Route::get('/solicitudes/{citizenRequest}/inspeccion-avala', [$requestController, 'inspectionAval'])
            ->name('solicitudes.inspeccion-avala');

        Route::get('/reportes', [$reportController, 'index'])->name('reportes');
        Route::post('/reportes', [$reportController, 'store'])->middleware('throttle:5,1')->name('reportes.store');
        Route::get('/campanas', [$campaignController, 'index'])->name('campanas');
        Route::get('/soporte', [$portalController, 'support'])->name('soporte');
        Route::post('/soporte', [$portalController, 'storeSupport'])->middleware('throttle:5,1')->name('soporte.store');
        Route::get('/notificaciones', [$portalController, 'notifications'])->name('notificaciones');
        Route::post('/notificaciones/leer-todas', [$portalController, 'markAllNotificationsRead'])->name('notificaciones.leer-todas');
        Route::get('/perfil', [PortalProfileController::class, 'show'])->name('perfil');
        Route::put('/perfil/correo', [PortalProfileController::class, 'updateEmail'])->middleware('throttle:3,1')->name('perfil.correo');
        Route::post('/perfil/correo/reenviar', [PortalProfileController::class, 'resendEmailChange'])->middleware('throttle:3,1')->name('perfil.correo.reenviar');
        Route::put('/perfil/contrasena', [PortalProfileController::class, 'updatePassword'])->middleware('throttle:3,1')->name('perfil.contrasena');
        Route::delete('/perfil/dispositivos/{sessionId}', [PortalProfileController::class, 'destroyDevice'])
            ->name('perfil.dispositivos.destroy');
    });

Route::middleware(['auth', 'auth.session', 'verified', 'director'])
    ->prefix('director')
    ->name('director.')
    ->group(function (): void {
        $portalController = DirectorPortalController::class;
        $animalController = DirectorAnimalController::class;
        $animalControlController = DirectorAnimalControlController::class;
        $requestController = DirectorRequestController::class;
        $reportController = DirectorReportController::class;
        $campaignController = DirectorCampaignController::class;

        Route::get('/censo/animal/{animal}/planilla', [$animalController, 'sheet'])
            ->whereNumber('animal')
            ->name('censo.planilla');
        Route::get('/', [$portalController, 'dashboard'])->name('panel');
        Route::get('/buscar', [$portalController, 'search'])->name('buscar');

        Route::get('/solicitudes', [$requestController, 'index'])->name('solicitudes');
        Route::get('/solicitudes/{item}', [$requestController, 'show'])->whereNumber('item')->name('solicitudes.detalle');
        Route::get('/solicitudes/{item}/archivo/{key}', [$requestController, 'file'])
            ->whereNumber('item')->where('key', '[A-Za-z0-9_]+')->name('solicitudes.archivo');
        Route::get('/solicitudes/{item}/aprobacion', [$requestController, 'approval'])
            ->whereNumber('item')->name('solicitudes.aprobacion');
        Route::get('/solicitudes/{item}/inspeccion-avala', [$requestController, 'inspectionAval'])
            ->whereNumber('item')->name('solicitudes.inspeccion-avala');
        Route::post('/solicitudes/{item}/agenda', [$requestController, 'schedule'])
            ->whereNumber('item')->middleware('throttle:20,1')->name('solicitudes.agenda');
        Route::patch('/solicitudes/{item}', [$requestController, 'update'])
            ->whereNumber('item')->middleware('throttle:20,1')->name('solicitudes.actualizar');

        Route::get('/reportes', [$reportController, 'index'])->name('reportes');
        Route::get('/reportes/{item}/evidencias/{index}', [$reportController, 'evidence'])
            ->whereNumber('item')->whereNumber('index')->name('reportes.evidencia');
        Route::get('/reportes/{item}', [$reportController, 'show'])->whereNumber('item')->name('reportes.detalle');
        Route::patch('/reportes/{item}', [$reportController, 'update'])
            ->whereNumber('item')->middleware('throttle:20,1')->name('reportes.actualizar');

        Route::get('/censo', [$animalController, 'index'])->name('censo');
        Route::get('/censo/control/{kind}/animal/{animal}', [$animalControlController, 'controlForm'])
            ->whereIn('kind', ['rabia', 'esterilizaciones', 'veterinaria'])
            ->whereNumber('animal')->name('censo.control.animal');
        Route::get('/censo/control/rabia', [$animalControlController, 'rabiesControl'])->name('censo.control.rabia');
        Route::post('/censo/animal/{animal}/rabia', [$animalControlController, 'rabiesStore'])
            ->whereNumber('animal')->middleware('throttle:10,1')->name('censo.rabia.store');
        Route::get('/censo/control/esterilizaciones', [$animalControlController, 'sterilizationControl'])
            ->name('censo.control.esterilizaciones');
        Route::get('/censo/control/veterinaria', [$animalControlController, 'veterinaryControl'])
            ->name('censo.control.veterinaria');
        Route::get('/censo/animal/{animal}', [$animalController, 'show'])->whereNumber('animal')->name('censo.detalle');
        Route::get('/censo/animal/{animal}/foto', [$animalController, 'photo'])->whereNumber('animal')->name('censo.foto');
        Route::post('/censo/animal/{animal}/esterilizaciones', [$animalControlController, 'sterilizationStore'])
            ->whereNumber('animal')->middleware('throttle:10,1')->name('censo.esterilizaciones.store');
        Route::get('/censo/animal/{animal}/esterilizaciones/{sterilization}/archivo', [$animalControlController, 'sterilizationFile'])
            ->whereNumber('animal')->whereNumber('sterilization')->name('censo.esterilizaciones.archivo');
        Route::post('/censo/animal/{animal}/atenciones-veterinarias', [$animalControlController, 'veterinaryAttentionStore'])
            ->whereNumber('animal')->middleware('throttle:10,1')->name('censo.atenciones-veterinarias.store');
        Route::get('/censo/animal/{animal}/atenciones-veterinarias/{attention}/archivo', [$animalControlController, 'veterinaryAttentionFile'])
            ->whereNumber('animal')->whereNumber('attention')->name('censo.atenciones-veterinarias.archivo');
        Route::get('/censo/registrar', [$animalController, 'create'])->name('censo.create');
        Route::post('/censo', [$animalController, 'store'])->middleware('throttle:10,1')->name('censo.store');

        Route::get('/campanas', [$campaignController, 'index'])->name('campanas');
        Route::get('/campanas/nueva', [$campaignController, 'create'])->name('campanas.create');
        Route::post('/campanas', [$campaignController, 'store'])->middleware('throttle:10,1')->name('campanas.store');
        Route::get('/campanas/{campaign}/editar', [$campaignController, 'edit'])
            ->whereNumber('campaign')->name('campanas.edit');
        Route::patch('/campanas/{campaign}', [$campaignController, 'update'])
            ->whereNumber('campaign')->middleware('throttle:10,1')->name('campanas.update');
        Route::patch('/campanas/{campaign}/estado', [$campaignController, 'updateStatus'])
            ->whereNumber('campaign')->middleware('throttle:10,1')->name('campanas.estado');

        Route::get('/soporte', [$portalController, 'support'])->name('soporte');
        Route::post('/soporte', [$portalController, 'storeSupport'])->middleware('throttle:5,1')->name('soporte.store');
        Route::get('/reportes-estadisticos', [$reportController, 'analytics'])->name('estadisticas');
        Route::get('/perfil', [PortalProfileController::class, 'show'])->name('perfil');
        Route::put('/perfil/correo', [PortalProfileController::class, 'updateEmail'])->middleware('throttle:3,1')->name('perfil.correo');
        Route::post('/perfil/correo/reenviar', [PortalProfileController::class, 'resendEmailChange'])->middleware('throttle:3,1')->name('perfil.correo.reenviar');
        Route::put('/perfil/contrasena', [PortalProfileController::class, 'updatePassword'])->middleware('throttle:3,1')->name('perfil.contrasena');
        Route::delete('/perfil/dispositivos/{sessionId}', [PortalProfileController::class, 'destroyDevice'])
            ->name('perfil.dispositivos.destroy');
        Route::get('/notificaciones', [$portalController, 'notifications'])->name('notificaciones');
        Route::post('/notificaciones/leer-todas', [$portalController, 'markRead'])->name('notificaciones.leer');
    });

Route::middleware(['auth', 'auth.session', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        $controller = AdminPortalController::class;

        Route::get('/', [$controller, 'dashboard'])->name('panel');
        Route::get('/buscar', [$controller, 'search'])->name('buscar');
        Route::get('/notificaciones', [$controller, 'notifications'])->name('notificaciones');
        Route::post('/notificaciones/leer-todas', [$controller, 'markNotificationsRead'])->name('notificaciones.leer');
        Route::get('/perfil', [PortalProfileController::class, 'show'])->name('perfil');
        Route::put('/perfil/correo', [PortalProfileController::class, 'updateEmail'])->middleware('throttle:3,1')->name('perfil.correo');
        Route::post('/perfil/correo/reenviar', [PortalProfileController::class, 'resendEmailChange'])->middleware('throttle:3,1')->name('perfil.correo.reenviar');
        Route::put('/perfil/contrasena', [PortalProfileController::class, 'updatePassword'])->middleware('throttle:3,1')->name('perfil.contrasena');
        Route::delete('/perfil/dispositivos/{sessionId}', [PortalProfileController::class, 'destroyDevice'])
            ->name('perfil.dispositivos.destroy');
        Route::patch('/perfil', [$controller, 'updateProfile'])->middleware('throttle:10,1')->name('perfil.update');
        Route::get('/usuarios/nuevo', [AdminUserController::class, 'create'])->name('usuarios.create');
        Route::get('/usuarios', [AdminUserController::class, 'index'])->name('usuarios');
        Route::patch('/usuarios/{user}', [AdminUserController::class, 'update'])
            ->whereNumber('user')->middleware('throttle:20,1')->name('usuarios.update');
        Route::patch('/usuarios/{user}/estado', [AdminUserController::class, 'toggleStatus'])
            ->whereNumber('user')->middleware('throttle:20,1')->name('usuarios.estado');
        Route::post('/usuarios', [AdminUserController::class, 'store'])->middleware('throttle:10,1')->name('usuarios.store');
        Route::get('/roles-permisos', [AdminUserController::class, 'roles'])->name('roles');
        Route::get('/solicitudes', [$controller, 'requests'])->name('solicitudes');
        Route::get('/reportes', [$controller, 'reports'])->name('reportes');
        Route::get('/auditoria', [AdminAuditController::class, 'index'])->name('auditoria');
        Route::get('/base-datos', [AdminDatabaseController::class, 'index'])->name('database');
        Route::post('/base-datos/copia', [AdminDatabaseController::class, 'backup'])->middleware('throttle:3,1')->name('database.backup');
        Route::get('/base-datos/copia/{filename}', [AdminDatabaseController::class, 'download'])
            ->where('filename', '[A-Za-z0-9._-]+')->name('database.download');
        Route::get('/soporte', [AdminSupportController::class, 'index'])->name('soporte');
        Route::patch('/soporte/{ticket}', [AdminSupportController::class, 'reply'])
            ->whereNumber('ticket')->middleware('throttle:15,1')->name('soporte.reply');
        Route::redirect('/actividad', '/admin/auditoria')->name('actividad');
    });
