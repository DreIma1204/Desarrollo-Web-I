@extends('layouts.app')

@section('title', 'Versiones de '.$document->title)

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('documents.index', array_filter(['folder' => $document->folder_id])) }}" class="text-sm font-medium text-brand-700 hover:text-brand-900">← Volver a documentos</a>
            <h1 class="mt-3 text-2xl font-semibold text-slate-900">Historial de versiones</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $document->title }} · Versión actual v{{ $document->current_version }}</p>
            <p class="mt-1 text-sm text-slate-600">La revisión es opcional: puedes consultar y descargar cualquier versión aunque esté pendiente.</p>
            @if (auth()->user()->canManageDocuments())
                @if (! $document->isLockedByAnotherUser(auth()->user()))
                    <div class="mt-4 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('documents.rename', $document) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="detail-document-title" class="block text-xs font-medium text-slate-700">Nombre del documento</label>
                                <input id="detail-document-title" name="title" value="{{ $document->title }}" required maxlength="255" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Renombrar</button>
                        </form>
                        <form method="POST" action="{{ route('documents.move', $document) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="detail-document-folder" class="block text-xs font-medium text-slate-700">Carpeta</label>
                                <select id="detail-document-folder" name="folder_id" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Carpeta raíz</option>
                                    @foreach ($folderOptions as $option)
                                        <option value="{{ $option['id'] }}" @selected((int) $document->folder_id === $option['id'])>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Mover</button>
                        </form>
                    </div>
                @else
                    <p class="mt-3 text-sm text-amber-800">No puedes renombrar ni mover este documento mientras esté bloqueado por otro usuario.</p>
                @endif
            @endif
        </div>
        @if ($document->hasActiveLock())
            <span class="inline-flex w-fit rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800">
                Bloqueado por {{ $document->lockedBy->name }}
            </span>
        @endif
    </div>

    @if (auth()->user()->canManageDocuments() && ! $document->isLockedByAnotherUser(auth()->user()))
        <form id="upload-version" method="POST" action="{{ route('documents.versions.store', $document) }}" enctype="multipart/form-data" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="font-semibold text-slate-900">Subir nueva versión</h2>
            <p class="mt-1 text-sm text-slate-500">El archivo anterior se conservará en el historial. Máximo {{ number_format(config('filesystems.max_upload_size_kb') / 1024, 1) }} MB.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="version-file" class="block text-sm font-medium text-slate-700">Archivo nuevo</label>
                    <input id="version-file" name="file" type="file" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand-800">
                    @error('file')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="version-comment" class="block text-sm font-medium text-slate-700">¿Qué cambió en esta versión? (Obligatorio)</label>
                    <input id="version-comment" name="comment" value="{{ old('comment') }}" required minlength="3" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-100" placeholder="Ej. Se actualizaron los importes">
                    @error('comment')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <button type="submit" class="mt-4 rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Guardar nueva versión</button>
        </form>
    @elseif ($document->isLockedByAnotherUser(auth()->user()))
        <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            No se puede subir una versión mientras el documento esté bloqueado por {{ $document->lockedBy->name }}.
        </p>
    @endif

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Versión</th>
                        <th class="px-5 py-3 font-medium">Comentario de carga</th>
                        <th class="px-5 py-3 font-medium">Revisión</th>
                        <th class="px-5 py-3 font-medium">Archivo y tamaño</th>
                        <th class="px-5 py-3 font-medium">Autor</th>
                        <th class="px-5 py-3 font-medium">Fecha y hora</th>
                        <th class="px-5 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($versions as $version)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="inline-flex rounded-full {{ $version->version_number === $document->current_version ? 'bg-brand-800 text-white' : 'bg-slate-100 text-slate-700' }} px-2.5 py-1 text-xs font-semibold">v{{ $version->version_number }}</span>
                                @if ($version->version_number === $document->current_version)
                                    <span class="mt-1 block text-xs text-slate-500">Actual</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $version->comment ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $version->review_status === 'Revisada',
                                    'bg-amber-100 text-amber-800' => $version->review_status === 'Con observaciones',
                                    'bg-slate-100 text-slate-700' => $version->review_status === 'Pendiente',
                                ])>{{ $version->review_status }}</span>
                                @if ($version->review_comment)
                                    <p class="mt-1 text-xs text-slate-600">Observación: {{ $version->review_comment }}</p>
                                @endif
                                @if ($version->reviewer)
                                    <p class="mt-1 text-xs text-slate-500">Revisión por {{ $version->reviewer->name }} · {{ $version->reviewed_at?->format('d/m/Y H:i') }}</p>
                                @endif
                                @if (auth()->user()->canReviewDocuments())
                                    <form method="POST" action="{{ route('documents.versions.review', [$document, $version]) }}" class="mt-3 min-w-56 space-y-2">
                                        @csrf
                                        <label class="sr-only" for="review-status-{{ $version->id }}">Estado de revisión</label>
                                        <select id="review-status-{{ $version->id }}" name="review_status" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                            @foreach (\App\Enums\DocumentReviewStatus::cases() as $status)
                                                <option value="{{ $status->value }}" @selected(old('review_status', $version->review_status) === $status->value)>{{ $status->value }}</option>
                                            @endforeach
                                        </select>
                                        <label class="sr-only" for="review-comment-{{ $version->id }}">Nota de revisión</label>
                                        <textarea id="review-comment-{{ $version->id }}" name="review_comment" maxlength="2000" rows="2" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs" placeholder="Escribe una nota u observación (opcional)">{{ old('review_comment', $version->review_comment) }}</textarea>
                                        @error('review_status')
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        @error('review_comment')
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" class="rounded-lg bg-brand-800 px-3 py-2 text-xs font-medium text-white hover:bg-brand-700">Guardar revisión</button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">{{ $version->original_filename }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $version->readableSize() }}</p>
                                <p class="mt-1 text-xs text-slate-500">SHA-256</p>
                                <code class="block max-w-xs break-all text-[10px] text-slate-600">{{ $version->sha256 ?: 'No registrado para esta versión anterior' }}</code>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $version->creator->name }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $version->created_at->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('documents.versions.preview', [$document, $version]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-brand-800 hover:bg-brand-50">Vista previa</a>
                                    <a href="{{ route('documents.versions.download', [$document, $version]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-brand-800 hover:bg-brand-50">Descargar</a>
                                    @if (auth()->user()->canManageDocuments() && $version->version_number !== $document->current_version && ! $document->isLockedByAnotherUser(auth()->user()))
                                        <form method="POST" action="{{ route('documents.versions.restore', [$document, $version]) }}" onsubmit="return confirm('¿Restaurar esta versión? Se guardará como una versión nueva y se conservará el historial.')">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Restaurar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
