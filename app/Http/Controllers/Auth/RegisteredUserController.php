<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
class RegisteredUserController extends Controller
{
    public function create(): View { return view('auth.register'); }
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre'=>['required','string','max:80'], 'apellido'=>['required','string','max:80'],
            'tipo_cedula'=>['required','in:V,E'],
            'numero_cedula'=>['required','regex:/^[0-9]{1,8}$/', function ($attribute, $value, $fail) use ($request) {
                $cedula = $request->input('tipo_cedula').'-'.$value;
                if (\App\Models\User::where('cedula', $cedula)->exists()) {
                    $fail('Esta cédula ya está registrada.');
                }
            }],
            'telefono'=>['required','regex:/^04[0-9]{9}$/'],
            'email'=>['required','string','lowercase','email','max:255','unique:users,email'],
            'password'=>['required','confirmed',Password::min(10)->mixedCase()->numbers()->symbols()],
            'acepto_politicas'=>['accepted'],
        ], ['password.confirmed'=>'Las contraseñas no coinciden.','acepto_politicas.accepted'=>'Debes aceptar las políticas de privacidad.','numero_cedula.regex'=>'La cédula debe contener entre 1 y 8 números.','telefono.regex'=>'El teléfono debe tener 11 dígitos y comenzar por 04.']);
        $user = User::create([
            'nombre' => trim($data['nombre']),
            'apellido' => trim($data['apellido']),
            'cedula' => $data['tipo_cedula'].'-'.$data['numero_cedula'],
            'telefono' => $data['telefono'],
            'email' => $data['email'],
            'password' => $data['password'],
            'acepto_politicas' => true,
        ]);
        $user->assignRole('ciudadano');
        event(new Registered($user));
        Auth::login($user);
        return redirect()->route('verification.notice')->with('status','Cuenta creada. Revisa tu correo para confirmar el registro.');
    }
}
