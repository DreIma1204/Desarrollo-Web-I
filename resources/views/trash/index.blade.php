@extends('layouts.app')

@section('title', 'Papelera')

@section('content')
    <div>
        <p class="text-sm text-slate-500">Elementos eliminados lógicamente</p>
        <h1 class="mt-1 text-2xl font-semibold text-slate-900">Papelera</h1>
        <p class="mt-2 text-sm text-slate-600">
            Los elementos se eliminan automáticamente después de {{ $retentionDays }} días. El tiempo restante aparece en cada fila.
        </p>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Carpetas</h2>
        </div>
        @if ($folders->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">No hay carpetas en la papelera.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Carpeta</th>
                            <th class="px-5 py-3 font-medium">Enviada por</th>
                            <th class="px-5 py-3 font-medium">Fecha de eliminación</th>
                            <th class="px-5 py-3 font-medium">Días restantes</th>
                            <th class="px-5 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($folders as $folder)
                            @php($parentIsTrashed = $folder->parent_id && in_array((int) $folder->parent_id, $trashedParentIds, true))
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $folder->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $folder->parent_id ? 'Subcarpeta' : 'Carpeta principal' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $folder->deletedBy?->name ?? 'Usuario eliminado' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $folder->deleted_at->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $folder->retention_days_left }} {{ $folder->retention_days_left === 1 ? 'día' : 'días' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($parentIsTrashed)
                                            <span class="self-center text-xs text-slate-500">Restaure primero la carpeta superior</span>
                                        @elseif (auth()->user()->isAdministrador() || (int) $folder->deleted_by === (int) auth()->id())
                                            <form method="POST" action="{{ route('trash.folders.restore', $folder) }}" onsubmit="return confirm('¿Restaurar esta carpeta y los elementos enviados a la papelera junto con ella?')">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-medium text-emerald-800 hover:bg-emerald-50">Restaurar</button>
                                            </form>
                                        @endif
                                        @if (auth()->user()->isAdministrador())
                                            <form method="POST" action="{{ route('trash.folders.force-delete', $folder) }}" onsubmit="return confirm('Esta acción es permanente y eliminará también todos los archivos de la carpeta. ¿Continuar?')">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Eliminar definitivamente</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $folders->links() }}</div>
        @endif
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Documentos</h2>
        </div>
        @if ($documents->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">No hay documentos en la papelera.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Documento</th>
                            <th class="px-5 py-3 font-medium">Enviado por</th>
                            <th class="px-5 py-3 font-medium">Fecha de eliminación</th>
                            <th class="px-5 py-3 font-medium">Días restantes</th>
                            <th class="px-5 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documents as $document)
                            @php($parentIsTrashed = $document->folder_id && in_array((int) $document->folder_id, $trashedParentIds, true))
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $document->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $document->original_filename }} · {{ $document->readableSize() }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->deletedBy?->name ?? 'Usuario eliminado' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->deleted_at->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $document->retention_days_left }} {{ $document->retention_days_left === 1 ? 'día' : 'días' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($parentIsTrashed)
                                            <span class="self-center text-xs text-slate-500">Restaure primero la carpeta superior</span>
                                        @elseif (auth()->user()->isAdministrador() || (int) $document->deleted_by === (int) auth()->id())
                                            <form method="POST" action="{{ route('trash.documents.restore', $document) }}" onsubmit="return confirm('¿Restaurar este documento y sus versiones?')">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-medium text-emerald-800 hover:bg-emerald-50">Restaurar</button>
                                            </form>
                                        @endif
                                        @if (auth()->user()->isAdministrador())
                                            <form method="POST" action="{{ route('trash.documents.force-delete', $document) }}" onsubmit="return confirm('La eliminación es permanente e incluye todas las versiones. ¿Continuar?')">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Eliminar definitivamente</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $documents->links() }}</div>
        @endif
    </section>
@endsection
