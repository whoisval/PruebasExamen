<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

class JwtActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Debes enviar un token para acceder.',
            ], 401);
        }

        $clave = config('jwt.secret');

        abort_unless(
            is_string($clave) && strlen($clave) >= 32,
            500,
            'Revisa la configuración de la clave JWT.'
        );

        try {
            $datos = JWT::decode($token, new Key($clave, 'HS256'));
        } catch (UnexpectedValueException | DomainException $exception) {
            return response()->json([
                'message' => 'El token es inválido o ha vencido.',
            ], 401);
        }

        if (!isset($datos->sub, $datos->jti, $datos->exp)) {
            return response()->json([
                'message' => 'El token está incompleto.',
            ], 401);
        }

        $tokenActivo = DB::table('tokens')
            ->where('jti', $datos->jti)
            ->where('user_id', $datos->sub)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if (!$tokenActivo) {
            return response()->json([
                'message' => 'El token ya no está activo.',
            ], 401);
        }

        $usuario = User::find($datos->sub);

        if (!$usuario) {
            return response()->json([
                'message' => 'El usuario del token no existe.',
            ], 401);
        }

        $request->setUserResolver(fn () => $usuario);
        $request->attributes->set('jti', $datos->jti);

        return $next($request);
    }
}