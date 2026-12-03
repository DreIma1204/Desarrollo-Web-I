@extends('layouts.app')

@section('title', 'Bitácora de actividad')

@section('content')
    <div>
        <p class="text-sm text-slate-500">Auditoría del sistema</p>
        <h1 class="mt-1 text-2xl font-semibold text-slate-900">Bitácora de actividad</h1>
        <p class="mt-2 text-sm text-slate-600">Registro de acciones sobre usuarios, carpetas y documentos. Solo los Administradores pueden consultarlo.</p>
    </div>

    <form method="GET" action="{{ route('activity-logs.index') }}" class="mt-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-3 sm:items-end">
        <div>
            <label for="filter-action" class="block text-sm font-medium text-slate-700">Acción</label>
            <select id="filter-action" name="action" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                <option value="">Todas las acciones</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-user" class="block text-sm font-medium text-slate-700">Usuario</label>
            <select id="filter-user" name="user_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                <option value="">Todos los usuarios</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Filtrar</button>
            <a href="{{ route('activity-logs.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Limpiar</a>
        </div>
    </form>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($logs->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">No hay actividades que coincidan con los filtros.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Fecha y hora</th>
                            <th class="px-5 py-3 font-medium">Usuario</th>
                            <th class="px-5 py-3 font-medium">Acción</th>
                            <th class="px-5 py-3 font-medium">Descripción</th>
                            <th class="px-5 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $log->user?->name ?? 'Usuario eliminado' }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $log->action }}</span>
                                </td>
                                <td class="min-w-64 px-5 py-4 text-slate-600">{{ $log->description }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
        @endif
    </section>
@endsection
