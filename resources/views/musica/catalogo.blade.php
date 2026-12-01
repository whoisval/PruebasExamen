@extends('layout')

@section('title', ucfirst($tipo))

@section('content')
    @php
        $esCancion = $tipo === 'canciones';

        $columnas = $esCancion
            ? ['ID', 'Canción', 'Cantante', 'Duración (segundos)', 'Estado', 'Acciones']
            : ['ID', 'Nombre artístico', 'Fecha de nacimiento', 'Canciones', 'Estado', 'Acciones'];

        $campo = 'w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm';
        $botonPrincipal = 'rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700';
    @endphp

    <div id="catalogo"
         data-tipo="{{ $tipo }}"
         data-base="{{ url('/gestion') }}"
         class="space-y-6">

        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">
                    {{ ucfirst($tipo) }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $esCancion ? 'Administración de canciones registradas' : 'Administración de cantantes registrados' }}
                </p>
            </div>

            <button id="nuevo" type="button" class="{{ $botonPrincipal }}">
                {{ $esCancion ? '+ Nueva canción' : '+ Nuevo cantante' }}
            </button>
        </div>

        <p id="aviso" role="status" hidden></p>

        {{-- Búsqueda y filtros --}}
        <div class="flex flex-col gap-3 sm:flex-row">
            <input id="buscar"
                   type="search"
                   aria-label="Buscar por ID o nombre"
                   placeholder="Buscar por ID o nombre..."
                   class="{{ $campo }}">

            <select id="estado" aria-label="Filtrar por estado" class="{{ $campo }}">
                <option value="">Todos los estados</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </select>

            @if ($esCancion)
                <select id="orden" aria-label="Ordenar por duración" class="{{ $campo }}">
                    <option value="">Orden por ID</option>
                    <option value="asc">Menor duración primero</option>
                    <option value="desc">Mayor duración primero</option>
                </select>
            @endif
        </div>

        {{-- catalogo.js genera las filas y los botones de cada registro. --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        @foreach ($columnas as $columna)
                            <th scope="col" class="px-5 py-4">
                                {{ $columna }}
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody id="filas" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        {{-- Formulario de alta y edición --}}
        <dialog id="editor"
                aria-labelledby="titulo"
                class="m-auto w-full max-w-md rounded-xl bg-white p-6 shadow-lg backdrop:bg-black/40">

            <h2 id="titulo" class="text-xl font-bold text-slate-900"></h2>

            <form id="formulario" class="mt-5 space-y-4">
                <div>
                    <label for="nombre" class="mb-1 block text-sm font-semibold text-slate-700">
                        {{ $esCancion ? 'Nombre de la canción' : 'Nombre artístico' }}
                    </label>

                    <input id="nombre"
                           name="nombre"
                           type="text"
                           maxlength="255"
                           class="{{ $campo }}"
                           required>
                </div>

                @if ($esCancion)
                    <div>
                        <label for="cantante_id" class="mb-1 block text-sm font-semibold text-slate-700">
                            Cantante
                        </label>

                        <select id="cantante_id"
                                name="cantante_id"
                                class="{{ $campo }}"
                                required>
                        </select>
                    </div>

                    <div>
                        <label for="duracion" class="mb-1 block text-sm font-semibold text-slate-700">
                            Duración en segundos
                        </label>

                        <input id="duracion"
                               name="duracion"
                               type="number"
                               min="1"
                               step="1"
                               placeholder="Ejemplo: 180"
                               class="{{ $campo }}"
                               required>
                    </div>
                @else
                    <div>
                        <label for="fecha_nacimiento" class="mb-1 block text-sm font-semibold text-slate-700">
                            Fecha de nacimiento
                        </label>

                        <input id="fecha_nacimiento"
                               name="fecha_nacimiento"
                               type="date"
                               max="{{ now()->toDateString() }}"
                               class="{{ $campo }}"
                               required>
                    </div>
                @endif

                <p id="errorForm" role="alert" class="text-sm text-red-700"></p>

                <div class="flex justify-end gap-3">
                    <button type="button"
                            onclick="this.closest('dialog').close()"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                        Cancelar
                    </button>

                    <button type="submit" class="{{ $botonPrincipal }}">
                        Guardar
                    </button>
                </div>
            </form>
        </dialog>

        {{-- Detalle del registro seleccionado --}}
        <!-- <dialog id="detalle"
                aria-labelledby="tituloDetalle"
                class="m-auto w-full max-w-md rounded-xl bg-white p-6 shadow-lg backdrop:bg-black/40">

            <h2 id="tituloDetalle" class="text-xl font-bold text-slate-900">
                {{ $esCancion ? 'Detalle de la canción' : 'Detalle del cantante' }}
            </h2>

            <p id="textoDetalle" class="my-4 whitespace-pre-line text-sm text-slate-700"></p>

            <button type="button"
                    onclick="this.closest('dialog').close()"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                Cerrar
            </button>
        </dialog> -->
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/catalogo.js') }}"></script>
@endpush