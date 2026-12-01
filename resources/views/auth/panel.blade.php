@extends('layout')

@section('title', 'Panel de inicio')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">
                Bienvenido, {{ auth()->user()->nombre }}
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Selecciona el catálogo que deseas administrar.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">
                    Cantantes
                </h2>

                <p class="mt-2 text-sm text-slate-600">
                    Registra cantantes, actualiza sus datos y consulta sus canciones.
                </p>

                <a href="{{ url('/cantantes') }}"
                   class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Ver cantantes
                </a>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">
                    Canciones
                </h2>

                <p class="mt-2 text-sm text-slate-600">
                    Administra las canciones y ordénalas por duración.
                </p>

                <a href="{{ url('/canciones') }}"
                   class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Ver canciones
                </a>
            </div>
        </div>
    </div>
@endsection