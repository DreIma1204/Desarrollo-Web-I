<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel') — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :focus-visible { outline: 3px solid #0e7490; outline-offset: 2px; }
    </style>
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
    <header class="border-b border-slate-200 bg-white">
        @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Gestión documental</p>
                <a href="{{ route('dashboard') }}" class="text-lg font-semibold text-brand-800">{{ config('app.name') }}</a>
            </div>
            <nav aria-label="Navegación principal" class="flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Panel principal</a>
                <a href="{{ route('documents.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('documents.*', 'folders.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Documentos</a>
                <a href="{{ route('notifications.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('notifications.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Notificaciones @if ($unreadNotificationCount)<span class="ml-1 rounded-full bg-red-100 px-1.5 py-0.5 text-xs text-red-800">{{ $unreadNotificationCount }}</span>@endif</a>
                <a href="{{ route('api-tokens.index') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-50">API</a>
                @if (auth()->user()->isAdministrador())
                    <a href="{{ route('backups.index') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-50">Respaldos</a>
                @endif
                @if (auth()->user()->canManageDocuments())
                    <a href="{{ route('trash.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('trash.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Papelera</a>
                @endif
                @if (auth()->user()->isAdministrador())
                    <a href="{{ route('activity-logs.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('activity-logs.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Bitácora</a>
                @endif
                @if (auth()->user()->isAdministrador())
                    <a href="{{ route('users.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('users.*') ? 'bg-brand-50 font-medium text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}">Usuarios</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-slate-600 hover:bg-slate-50">Cerrar sesión</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div role="status" aria-live="polite" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
