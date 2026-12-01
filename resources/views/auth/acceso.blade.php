@extends('layout')

@section('title', $registro ? 'Crear cuenta' : 'Iniciar sesión')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-3xl font-bold text-slate-900">
            {{ $registro ? 'Crear cuenta' : 'Iniciar sesión' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            {{ $registro
                ? 'Ingresa tus datos para registrarte en el Sistema Musical.'
                : 'Ingresa con tu correo y contraseña.' }}
        </p>

        @if (session('ok'))
            <p class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('ok') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert"
                 class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $registro ? route('registro') : route('login') }}"
              class="mt-6 space-y-4">
            @csrf

            @if ($registro)
                <div>
                    <label for="nombre" class="block text-sm font-semibold text-slate-700">
                        Nombre
                    </label>

                    <input id="nombre"
                           name="nombre"
                           type="text"
                           value="{{ old('nombre') }}"
                           autocomplete="name"
                           maxlength="255"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-4 py-2.5"
                           required>
                </div>
            @endif

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700">
                    Correo electrónico
                </label>

                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       autocomplete="email"
                       maxlength="255"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-4 py-2.5"
                       required>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700">
                    Contraseña
                </label>

                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="{{ $registro ? 'new-password' : 'current-password' }}"
                       @if ($registro) minlength="8" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-4 py-2.5"
                       required>

                @if ($registro)
                    <p class="mt-1 text-sm text-slate-500">Usa al menos 8 caracteres.</p>
                @endif
            </div>

            @if ($registro)
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">
                        Confirmar contraseña
                    </label>

                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           autocomplete="new-password"
                           minlength="8"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-4 py-2.5"
                           required>
                </div>
            @endif

            <button type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                {{ $registro ? 'Crear cuenta' : 'Entrar' }}
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            @if ($registro)
                ¿Ya tienes una cuenta?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-700 hover:underline">
                    Inicia sesión
                </a>
            @else
                ¿Aún no tienes una cuenta?
                <a href="{{ route('registro') }}" class="font-semibold text-indigo-700 hover:underline">
                    Regístrate
                </a>
            @endif
        </p>
    </div>
@endsection