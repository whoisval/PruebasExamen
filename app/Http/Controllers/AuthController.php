<?php

namespace App\Http\Controllers;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $datos['password'] = Hash::make($datos['password']);

        $usuario = User::create($datos);

        if ($request->is('api/*')) {
            return response()->json(
                $usuario->only(['id', 'nombre', 'email']),
                201
            );
        }

        return redirect()
            ->route('login')
            ->with('ok', 'Cuenta creada correctamente.');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = User::where('email', $datos['email'])->first();

        if (!$usuario || !Hash::check($datos['password'], $usuario->password)) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Correo o contraseña incorrectos.',
                ], 401);
            }

            throw ValidationException::withMessages([
                'email' => 'Correo o contraseña incorrectos.',
            ]);
        }

        if ($request->is('api/*')) {
            return $this->generarToken($usuario);
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('panel');
    }

    private function generarToken(User $usuario)
    {
        $clave = config('jwt.secret');

        abort_unless(
            is_string($clave) && strlen($clave) >= 32,
            500,
            'Revisa la configuración de la clave JWT.'
        );

        $ahora = now();
        $vencimiento = $ahora->copy()->addHour();
        $jti = (string) Str::uuid();

        $token = JWT::encode([
            'sub' => (string) $usuario->id,
            'jti' => $jti,
            'iat' => $ahora->timestamp,
            'exp' => $vencimiento->timestamp,
        ], $clave, 'HS256');

        DB::table('tokens')->insert([
            'user_id' => $usuario->id,
            'jti' => $jti,
            'expires_at' => $vencimiento,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]);
    }

    public function logout(Request $request)
    {
        if ($request->is('api/*')) {
            $jti = $request->attributes->get('jti');

            DB::table('tokens')
                ->where('jti', $jti)
                ->update([
                    'revoked_at' => now(),
                    'updated_at' => now(),
                ]);

            return response()->noContent();
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}