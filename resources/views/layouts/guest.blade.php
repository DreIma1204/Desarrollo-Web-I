<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Iniciar sesión') — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f4f6f8',
                            100: '#e8edf2',
                            600: '#2f4a63',
                            700: '#243a4e',
                            800: '#1b2d3d',
                            900: '#142230',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="mb-8 text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Gestión documental</p>
            <h1 class="mt-2 text-2xl font-semibold text-brand-800">{{ config('app.name') }}</h1>
        </div>
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            @yield('content')
        </div>
        <p class="mt-6 text-center text-xs text-slate-500">Acceso interno. Use el correo y la contraseña que le asignó el administrador.</p>
    </div>
</body>
</html>
