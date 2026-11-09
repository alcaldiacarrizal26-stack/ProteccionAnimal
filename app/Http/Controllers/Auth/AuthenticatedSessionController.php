<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
class AuthenticatedSessionController extends Controller
{
 public function create(): View { return view('auth.login'); }
 public function store(Request $request): RedirectResponse
 {
  $request->validate(['email'=>['required','email'],'password'=>['required','string']]);
  $key=Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());
  if (RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>'Demasiados intentos. Espera un minuto e inténtalo de nuevo.']);
  if (!Auth::attempt($request->only('email','password'),$request->boolean('remember'))) { RateLimiter::hit($key,60); throw ValidationException::withMessages(['email'=>'Las credenciales no son correctas.']); }
  if ($request->user()->deactivated_at !== null) { Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); throw ValidationException::withMessages(['email'=>'Tu cuenta está desactivada. Contacta a la administración.']); }
  RateLimiter::clear($key); $request->session()->regenerate();
  try {
   if (Schema::hasTable('admin_audits')) {
    DB::table('admin_audits')->insert([
     'user_id' => $request->user()->id,
     'action' => 'inicio_sesion',
     'detail' => 'Inicio de sesión correcto',
     'ip' => $request->ip(),
     'created_at' => now(),
     'updated_at' => now(),
    ]);
   }
  } catch (\Throwable $e) {
   report($e);
  }
  if (!$request->user()->hasVerifiedEmail()) return redirect()->route('verification.notice');
  if ($request->user()->roles()->where('nombre', 'ciudadano')->exists()) {
   return redirect()->route('ciudadano.panel');
  }

  return redirect()->intended(route('home'));
 }
 public function destroy(Request $request): RedirectResponse { Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('home'); }
}
