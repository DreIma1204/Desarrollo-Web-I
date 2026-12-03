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

    @if (auth()->user()->canManageDocuments())
        @if (session('share_url'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4" role="status">
                <p class="text-sm font-semibold text-emerald-900">Enlace copiable, mostrado una sola vez:</p>
                <input aria-label="Enlace compartido temporal" readonly value="{{ session('share_url') }}" onclick="this.select()" class="mt-2 w-full rounded-lg border border-emerald-300 bg-white px-3 py-2 text-sm">
            </div>
        @endif
        <div class="mt-4 flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-4">
            <form method="POST" action="{{ route('documents.shares.store', $document) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="share-version" class="block text-xs font-medium">Versión a compartir</label>
                    <select id="share-version" name="version_id" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Versión vigente</option>
                        @foreach ($versions as $version)
                            <option value="{{ $version->id }}">v{{ $version->version_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="share-expiry" class="block text-xs font-medium">Vence el</label>
                    <input id="share-expiry" type="datetime-local" name="expires_at" required value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->addDays(30)->format('Y-m-d\TH:i') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button class="rounded-lg bg-brand-800 px-3 py-2 text-sm font-medium text-white">Crear enlace temporal</button>
            </form>
        </div>
        @if ($shares->isNotEmpty())
            <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="font-semibold">Enlaces emitidos</h2>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($shares as $share)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                            <span>Vence {{ $share->expires_at->format('d/m/Y H:i') }} · {{ $share->revoked_at ? 'Revocado' : ($share->expires_at->isPast() ? 'Vencido' : 'Activo') }}</span>
                            @if (! $share->revoked_at && ! $share->expires_at->isPast())
                                <form method="POST" action="{{ route('documents.shares.revoke', [$document, $share]) }}">
                                    @csrf
                                    <button class="text-red-700 underline">Revocar</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
    @if (auth()->user()->canReviewDocuments())
        <form method="GET" action="{{ route('documents.compare', $document) }}" class="mt-4 flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 bg-white p-4">
            <div>
                <label for="compare-from" class="block text-xs font-medium">Comparar versión</label>
                <select id="compare-from" name="from" required class="mt-1 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach ($versions as $version)
                        <option value="{{ $version->id }}">v{{ $version->version_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="compare-to" class="block text-xs font-medium">con</label>
                <select id="compare-to" name="to" required class="mt-1 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach ($versions as $version)
                        <option value="{{ $version->id }}" @selected($version->version_number === $document->current_version)>v{{ $version->version_number }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Comparar</button>
        </form>
    @endif

    @if (auth()->user()->canManageDocuments() && ! $document->isLockedByAnotherUser(auth()->user()))
        <form id="upload-version" method="POST" action="{{ route('documents.versions.store', $document) }}" enctype="multipart/form-data" data-version-upload class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="font-semibold text-slate-900">Subir nueva versión</h2>
            <p class="mt-1 text-sm text-slate-500">El archivo anterior se conservará en el historial. Máximo {{ number_format(config('filesystems.max_upload_size_kb') / 1024, 1) }} MB.</p>
            <p class="mt-1 text-xs text-slate-500">Formatos permitidos: {{ collect(config('filesystems.allowed_upload_extensions', []))->map(fn ($extension) => '.'.strtoupper($extension))->implode(', ') }}.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="version-file" class="block text-sm font-medium text-slate-700">Archivo nuevo</label>
                    <div data-upload-dropzone class="mt-1 rounded-lg border-2 border-dashed border-slate-300 p-4 transition hover:border-brand-600">
                        <input id="version-file" name="file" type="file" required aria-describedby="version-upload-help version-upload-progress" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand-800">
                        <p id="version-upload-help" class="mt-2 text-xs text-slate-500">También puedes arrastrar un archivo aquí.</p>
                    </div>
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
            <progress id="version-upload-progress" max="100" value="0" aria-label="Progreso de carga" class="mt-3 hidden w-full accent-sky-700"></progress>
            <p data-upload-status role="status" aria-live="polite" class="mt-1 hidden text-sm text-slate-600"></p>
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
                                @if ($version->comments->isNotEmpty())
                                    <ul class="mt-3 space-y-2 border-l-2 border-slate-200 pl-3">
                                        @foreach ($version->comments as $comment)
                                            <li class="text-xs text-slate-700"><span class="font-semibold">{{ $comment->user->name }}:</span> {{ $comment->body }} <span class="text-slate-400">· {{ $comment->created_at->format('d/m/Y H:i') }}</span></li>
                                        @endforeach
                                    </ul>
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
                                    <form method="POST" action="{{ route('documents.versions.comments.store', [$document, $version]) }}" class="mt-3 space-y-2">
                                        @csrf
                                        <label for="version-comment-{{ $version->id }}" class="block text-xs font-medium text-slate-700">Comentario / mención</label>
                                        <textarea id="version-comment-{{ $version->id }}" name="body" required minlength="2" maxlength="4000" rows="2" placeholder="Usa @nombre-apellido para mencionar a alguien" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs"></textarea>
                                        @error('body')
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium">Agregar comentario</button>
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
    <script>
        (() => {
            const form = document.querySelector('[data-version-upload]');
            if (!form) return;
            const input = form.querySelector('input[type="file"]');
            const dropzone = form.querySelector('[data-upload-dropzone]');
            const progress = form.querySelector('progress');
            const status = form.querySelector('[data-upload-status]');
            dropzone.addEventListener('dragover', (event) => {
                event.preventDefault();
                dropzone.classList.add('border-brand-600', 'bg-brand-50');
            });
            dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-brand-600', 'bg-brand-50'));
            dropzone.addEventListener('drop', (event) => {
                event.preventDefault();
                dropzone.classList.remove('border-brand-600', 'bg-brand-50');
                if (!event.dataTransfer.files.length) return;
                const transfer = new DataTransfer();
                transfer.items.add(event.dataTransfer.files[0]);
                input.files = transfer.files;
            });
            form.addEventListener('submit', (event) => {
                if (!input.files.length || !window.XMLHttpRequest) return;
                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action);
                xhr.upload.addEventListener('progress', (progressEvent) => {
                    if (!progressEvent.lengthComputable) return;
                    progress.value = Math.round(progressEvent.loaded / progressEvent.total * 100);
                    progress.classList.remove('hidden');
                    status.classList.remove('hidden');
                    status.textContent = `Cargando: ${progress.value}%`;
                });
                xhr.addEventListener('load', () => {
                    if (xhr.status >= 200 && xhr.status < 400 && xhr.responseURL) {
                        window.location.assign(xhr.responseURL);
                        return;
                    }
                    status.textContent = 'No se pudo completar la carga. Revisa el archivo e inténtalo de nuevo.';
                    status.classList.add('text-red-700');
                    button.disabled = false;
                });
                xhr.addEventListener('error', () => {
                    status.textContent = 'Error de conexión durante la carga. Inténtalo de nuevo.';
                    status.classList.add('text-red-700');
                    button.disabled = false;
                });
                button.disabled = true;
                status.classList.remove('hidden');
                status.textContent = 'Preparando carga…';
                xhr.send(new FormData(form));
            });
        })();
    </script>
@endsection
