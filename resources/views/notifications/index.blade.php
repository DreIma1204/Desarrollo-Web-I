@extends('layouts.app')

@section('title', 'Notificaciones')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-slate-900">Notificaciones</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-white">Marcar todas como leídas</button>
        </form>
    </div>
    <section class="mt-5 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
        @forelse ($notifications as $notification)
            <div class="flex items-start justify-between gap-4 p-4 {{ $notification->read_at ? 'bg-white' : 'bg-sky-50' }}">
                <div>
                    <p class="font-medium text-slate-900">{{ $notification->data['title'] ?? 'Notificación' }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $notification->created_at->format('d/m/Y H:i') }}</p>
                </div>
                @if (! $notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="text-sm font-medium text-brand-800 underline">Abrir y marcar leída</button>
                    </form>
                @else
                    <a href="{{ $notification->data['url'] ?? route('notifications.index') }}" class="text-sm font-medium text-brand-800 underline">Abrir</a>
                @endif
            </div>
        @empty
            <p class="p-6 text-sm text-slate-500">No hay notificaciones.</p>
        @endforelse
    </section>
    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection
