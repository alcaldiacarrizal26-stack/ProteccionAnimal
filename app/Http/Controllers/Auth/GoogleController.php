<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo validar la cuenta de Google. Inténtalo nuevamente.']);
        }
        // Política: el proveedor debe confirmar que el correo está verificado.
        $googleData = $google->user ?? [];
        $emailVerified = filter_var($googleData['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $emailVerified) {
            return redirect()->route('login')->withErrors(['email' => 'Google no confirmó que el correo esté verificado.']);
        }
        // Política: Google solo puede entrar si el correo ya está registrado en la plataforma.
        $user = User::where('email', strtolower($google->getEmail()))->first();
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo iniciar sesión con esos datos. Si aún no tienes cuenta, regístrate e intenta nuevamente.']);
        }
        // Nunca vincular ni verificar automáticamente una cuenta local no verificada.
        // Evita pre-secuestro: el dueño del correo debe completar primero la verificación normal.
        if (! $user->email_verified_at) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo iniciar sesión con esos datos. Verifica primero el correo desde el enlace enviado al registrarte.']);
        }
        if ($user->google_id && $user->google_id !== $google->getId()) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo vincular esta cuenta de Google.']);
        }
        $user->forceFill(['google_id' => $google->getId()])->save();
        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
