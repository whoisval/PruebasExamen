<?php

namespace App\Http\Controllers;

use App\Models\Cancion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CancionController extends Controller
{
    public function index(): JsonResponse
    {
        $canciones = Cancion::with('cantante')
            ->orderBy('id')
            ->get();

        return response()->json([
            'mensaje' => 'Canciones consultadas correctamente.',
            'canciones' => $canciones,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validacion = Validator::make(
            $request->all(),
            $this->reglas(),
            $this->mensajesValidacion()
        );

        if ($validacion->fails()) {
            return response()->json([
                'mensaje' => 'No se pudo registrar la canción.',
                'errores' => $validacion->errors(),
            ], 422);
        }

        try {
            $cancion = Cancion::create($validacion->validated());
        } catch (UniqueConstraintViolationException $exception) {
            return $this->nombreDuplicado();
        }

        return response()->json([
            'mensaje' => 'Canción registrada correctamente.',
            'cancion' => $cancion->refresh()->load('cantante'),
        ], 201);
    }

    public function show(string $cancion): JsonResponse
    {
        $registro = Cancion::with('cantante')->find($cancion);

        if ($registro === null) {
            return $this->noEncontrada();
        }

        return response()->json([
            'mensaje' => 'Canción consultada correctamente.',
            'cancion' => $registro,
        ], 200);
    }

    public function update(Request $request, string $cancion): JsonResponse
    {
        $registro = Cancion::find($cancion);

        if ($registro === null) {
            return $this->noEncontrada();
        }

        if ($request->has('activo')) {
            return response()->json([
                'mensaje' => 'Para activar o desactivar la canción, usa la ruta toggle-active.',
            ], 422);
        }

        if (!$request->hasAny(['nombre', 'cantante_id', 'duracion'])) {
            return response()->json([
                'mensaje' => 'Envía al menos uno de estos campos: nombre, cantante_id o duracion.',
            ], 422);
        }

        $validacion = Validator::make(
            $request->all(),
            $this->reglas($registro),
            $this->mensajesValidacion()
        );

        if ($validacion->fails()) {
            return response()->json([
                'mensaje' => 'No se pudo actualizar la canción.',
                'errores' => $validacion->errors(),
            ], 422);
        }

        try {
            $registro->update($validacion->validated());
        } catch (UniqueConstraintViolationException $exception) {
            return $this->nombreDuplicado();
        }

        return response()->json([
            'mensaje' => 'Canción actualizada correctamente.',
            'cancion' => $registro->refresh()->load('cantante'),
        ], 200);
    }

    public function toggleActive(string $cancion): JsonResponse
    {
        return DB::transaction(function () use ($cancion) {
            $registro = Cancion::query()
                ->lockForUpdate()
                ->find($cancion);

            if ($registro === null) {
                return $this->noEncontrada();
            }

            $registro->activo = !$registro->activo;
            $registro->save();

            return response()->json([
                'mensaje' => $registro->activo
                    ? 'Canción activada correctamente.'
                    : 'Canción desactivada correctamente.',
                'cancion' => $registro->load('cantante'),
            ], 200);
        });
    }

    public function destroy(string $cancion): JsonResponse
    {
        $registro = Cancion::find($cancion);

        if ($registro === null) {
            return $this->noEncontrada();
        }

        $registro->delete();

        return response()->json([
            'mensaje' => 'Canción eliminada correctamente.',
        ], 200);
    }

    public function duracion(string $orden): JsonResponse
    {
        if (!in_array($orden, ['asc', 'desc'], true)) {
            return response()->json([
                'mensaje' => 'El orden debe ser asc o desc.',
            ], 404);
        }

        $canciones = Cancion::with('cantante')
            ->orderBy('duracion', $orden)
            ->orderBy('id')
            ->get();

        return response()->json([
            'mensaje' => $orden === 'asc'
                ? 'Canciones ordenadas de menor a mayor duración.'
                : 'Canciones ordenadas de mayor a menor duración.',
            'canciones' => $canciones,
        ], 200);
    }

    private function reglas(?Cancion $cancion = null): array
    {
        $nombreUnico = Rule::unique('canciones', 'nombre');

        if ($cancion !== null) {
            $nombreUnico->ignore($cancion);
        }

        // Al crear, los tres campos son obligatorios.
        // Al editar, se valida únicamente cada campo que se envíe.
        $presencia = $cancion === null
            ? ['required']
            : ['sometimes', 'required'];

        return [
            'nombre' => [
                ...$presencia,
                'string',
                'max:255',
                $nombreUnico,
            ],
            'cantante_id' => [
                ...$presencia,
                'integer',
                'exists:cantantes,id',
            ],
            'duracion' => [
                ...$presencia,
                'integer',
                'min:1',
                'max:4294967295',
            ],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    private function mensajesValidacion(): array
    {
        return [
            'nombre.required' => 'El nombre de la canción es obligatorio.',
            'nombre.string' => 'El nombre de la canción debe ser texto.',
            'nombre.max' => 'El nombre de la canción admite hasta 255 caracteres.',
            'nombre.unique' => 'Ya existe una canción con ese nombre.',

            'cantante_id.required' => 'Debes indicar el cantante de la canción.',
            'cantante_id.integer' => 'El ID del cantante debe ser un número entero.',
            'cantante_id.exists' => 'El cantante indicado no existe.',

            'duracion.required' => 'La duración es obligatoria.',
            'duracion.integer' => 'La duración debe ser un número entero de segundos.',
            'duracion.min' => 'La duración debe ser de al menos un segundo.',
            'duracion.max' => 'La duración supera el máximo permitido.',

            'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
        ];
    }

    private function noEncontrada(): JsonResponse
    {
        return response()->json([
            'mensaje' => 'No se encontró la canción solicitada.',
        ], 404);
    }

    private function nombreDuplicado(): JsonResponse
    {
        return response()->json([
            'mensaje' => 'Ya existe una canción con ese nombre.',
            'errores' => [
                'nombre' => ['Elige un nombre diferente para la canción.'],
            ],
        ], 422);
    }
}