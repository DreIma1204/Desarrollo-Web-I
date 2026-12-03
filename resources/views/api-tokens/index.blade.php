@extends('layouts.app')

@section('title', 'Tokens API')

@section('content')
    <h1 class="text-2xl font-semibold">Tokens de acceso API</h1>
    <p class="mt-1 text-sm text-slate-600">Crea tokens personales para consumir la API versionada. El token completo se muestra una sola vez.</p>
    @if (session('new_api_token'))
        <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4" role="alert">
            <p class="font-semibold">Copia el token ahora; no volverá a mostrarse.</p>
            <code class="mt-2 block break-all">{{ session('new_api_token') }}</code>
        </div>
    @endif
    <form method="POST" action="{{ route('api-tokens.store') }}" class="mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4">
        @csrf
        <div><label for="token-name" class="block text-sm font-medium">Nombre</label><input id="token-name" name="name" required maxlength="80" class="mt-1 rounded-lg border px-3 py-2"></div>
        <button class="rounded-lg bg-brand-800 px-4 py-2 text-sm text-white">Crear token</button>
    </form>
    <section class="mt-5 divide-y rounded-xl border bg-white">
        @forelse ($tokens as $token)
            <div class="flex items-center justify-between p-4">
                <span>{{ $token->name }} <span class="text-xs text-slate-500">· {{ $token->last_used_at?->diffForHumans() ?? 'No utilizado' }}</span></span>
                <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm text-red-700 underline">Revocar</button>
                </form>
            </div>
        @empty
            <p class="p-4 text-sm text-slate-500">No hay tokens activos.</p>
        @endforelse
    </section>
@endsection
