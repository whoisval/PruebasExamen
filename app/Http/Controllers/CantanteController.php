<?php

namespace App\Http\Controllers;

use App\Models\Cantante;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CantanteController extends Controller
{
    public function index(): JsonResponse
    {
        $cantantes = Cantante::with('canciones')
            ->orderBy('id')
            ->get();

        return response()->json([
            'mensaje' => 'Cantantes consultados correctamente.',
            'cantantes' => $cantantes,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validacion = Validator::make($request->all(), [
            'nombre_artistico' => [
                'required',
                'string',
                'max:255',
                Rule::unique('cantantes', 'nombre_artistico'),
            ],
            'fecha_nacimiento' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'activo' => ['sometimes', 'boolean'],
        ], [
            'nombre_artistico.required' => 'El nombre artístico es obligatorio.',
            'nombre_artistico.string' => 'El nombre artístico debe ser texto.',
            'nombre_artistico.max' => 'El nombre artístico admite hasta 255 caracteres.',
            'nombre_artistico.unique' => 'Ese nombre artístico ya está registrado.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.date_format' => 'Usa el formato AAAA-MM-DD para la fecha.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
        ]);

        if ($validacion->fails()) {
            return response()->json([
                'mensaje' => 'No se pudo registrar al cantante.',
                'errores' => $validacion->errors(),
            ], 422);
        }

        try {
            $cantante = Cantante::create($validacion->validated());
        } catch (UniqueConstraintViolationException $exception) {
            return $this->nombreDuplicado();
        }

        return response()->json([
            'mensaje' => 'Cantante registrado correctamente.',
            'cantante' => $cantante->refresh()->load('canciones'),
        ], 201);
    }

    public function show(string $cantante): JsonResponse
    {
        $registro = Cantante::with('canciones')->find($cantante);

        if ($registro === null) {
            return $this->noEncontrado();
        }

        return response()->json([
            'mensaje' => 'Cantante consultado correctamente.',
            'cantante' => $registro,
        ], 200);
    }

    public function update(Request $request, string $cantante): JsonResponse
    {
        $registro = Cantante::find($cantante);

        if ($registro === null) {
            return $this->noEncontrado();
        }

        if ($request->has('activo')) {
            return response()->json([
                'mensaje' => 'Para activar o desactivar al cantante, usa la ruta toggle-active.',
            ], 422);
        }

        if (!$request->hasAny(['nombre_artistico', 'fecha_nacimiento'])) {
            return response()->json([
                'mensaje' => 'Envía el nombre artístico, la fecha de nacimiento o ambos.',
            ], 422);
        }

        $validacion = Validator::make($request->all(), [
            'nombre_artistico' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('cantantes', 'nombre_artistico')->ignore($registro),
            ],
            'fecha_nacimiento' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
        ], [
            'nombre_artistico.required' => 'El nombre artístico no puede quedar vacío.',
            'nombre_artistico.string' => 'El nombre artístico debe ser texto.',
            'nombre_artistico.max' => 'El nombre artístico admite hasta 255 caracteres.',
            'nombre_artistico.unique' => 'Ese nombre artístico ya está registrado.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento no puede quedar vacía.',
            'fecha_nacimiento.date_format' => 'Usa el formato AAAA-MM-DD para la fecha.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ]);

        if ($validacion->fails()) {
            return response()->json([
                'mensaje' => 'No se pudo actualizar al cantante.',
                'errores' => $validacion->errors(),
            ], 422);
        }

        try {
            $registro->update($validacion->validated());
        } catch (UniqueConstraintViolationException $exception) {
            return $this->nombreDuplicado();
        }

        return response()->json([
            'mensaje' => 'Cantante actualizado correctamente.',
            'cantante' => $registro->load('canciones'),
        ], 200);
    }

    public function toggleActive(string $cantante): JsonResponse
    {
        return DB::transaction(function () use ($cantante) {
            $registro = Cantante::query()
                ->lockForUpdate()
                ->find($cantante);

            if ($registro === null) {
                return $this->noEncontrado();
            }

            $registro->activo = !$registro->activo;
            $registro->save();

            return response()->json([
                'mensaje' => $registro->activo
                    ? 'Cantante activado correctamente.'
                    : 'Cantante desactivado correctamente.',
                'cantante' => $registro->load('canciones'),
            ], 200);
        });
    }

    public function destroy(string $cantante): JsonResponse
    {
        $registro = Cantante::find($cantante);

        if ($registro === null) {
            return $this->noEncontrado();
        }

        try {
            $registro->delete();
        } catch (QueryException $exception) {
            // MySQL devuelve 1451 cuando una canción sigue vinculada al cantante.
            if ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
                return response()->json([
                    'mensaje' => 'No se puede eliminar al cantante porque tiene canciones asociadas.',
                ], 409);
            }

            throw $exception;
        }

        return response()->json([
            'mensaje' => 'Cantante eliminado correctamente.',
        ], 200);
    }

    private function noEncontrado(): JsonResponse
    {
        return response()->json([
            'mensaje' => 'No se encontró al cantante solicitado.',
        ], 404);
    }

    private function nombreDuplicado(): JsonResponse
    {
        return response()->json([
            'mensaje' => 'Ese nombre artístico ya está registrado.',
            'errores' => [
                'nombre_artistico' => ['Elige un nombre artístico diferente.'],
            ],
        ], 422);
    }
}