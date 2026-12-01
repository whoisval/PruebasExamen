<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Sistema Musical')</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <nav class="bg-slate-900 text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-4">
            <a href="{{ auth()->check() ? url('/panel') : url('/login') }}"
               class="text-xl font-bold tracking-wide">
                Sistema Musical
            </a>

            <div class="flex flex-wrap items-center gap-6 text-sm">
                @auth
                    <a href="{{ url('/panel') }}"
                       class="text-slate-300 hover:text-white">
                        Inicio
                    </a>

                    <a href="{{ url('/cantantes') }}"
                       class="font-semibold text-white hover:text-slate-300">
                        Cantantes
                    </a>

                    <a href="{{ url('/canciones') }}"
                       class="font-semibold text-white hover:text-slate-300">
                        Canciones
                    </a>

                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf

                        <button type="submit"
                                class="text-slate-300 hover:text-white">
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    <a href="{{ url('/login') }}"
                       class="text-slate-300 hover:text-white">
                        Iniciar sesión
                    </a>

                    <a href="{{ url('/registro') }}"
                       class="font-semibold text-white hover:text-slate-300">
                        Registrarse
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-6 py-8">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>