<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
class RegisteredUserController extends Controller
{
    public function create(): View { return view('auth.register'); }
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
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
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->with('status','Cuenta creada. Revisa tu correo para confirmar el registro.');
    }
}
