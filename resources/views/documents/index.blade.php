@extends('layouts.app')

@section('title', 'Documentos')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Explorador documental</p>
            <h1 class="mt-1 text-2xl font-semibold text-slate-900">
                {{ $searchMode ? 'Resultados de búsqueda' : ($folder?->name ?? 'Documentos') }}
            </h1>
        </div>
        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-brand-700 hover:text-brand-900">Volver al panel</a>
    </div>

    <nav aria-label="Migas de pan" class="mt-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <a href="{{ route('documents.index') }}" class="hover:text-brand-700">Inicio</a>
        @foreach ($breadcrumbs as $breadcrumb)
            <span aria-hidden="true">/</span>
            @if ($loop->last)
                <span class="font-medium text-slate-800" aria-current="page">{{ $breadcrumb->name }}</span>
            @else
                <a href="{{ route('documents.index', ['folder' => $breadcrumb->id]) }}" class="hover:text-brand-700">{{ $breadcrumb->name }}</a>
            @endif
        @endforeach
    </nav>

    <form id="document-search-form" method="GET" action="{{ route('documents.index') }}" class="mt-6 w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        @if ($folder)
            <input type="hidden" name="folder" value="{{ $folder->id }}">
        @endif
        <div class="flex w-full flex-col gap-3 md:flex-row md:items-end">
            <div class="min-w-0 w-full flex-1">
                <label for="document-search" class="block text-sm font-medium text-slate-700">Buscar documentos y carpetas</label>
                <input
                    id="document-search"
                    name="q"
                    type="search"
                    value="{{ old('q', $search) }}"
                    maxlength="120"
                    placeholder="Título, nombre de archivo o carpeta"
                    autocomplete="off"
                    aria-controls="live-search-results"
                    aria-expanded="false"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-100"
                >
                <p class="mt-1 text-xs text-slate-500">La búsqueda incluye elementos activos de todas las carpetas. Los resultados aparecen mientras escribes.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <button type="submit" class="whitespace-nowrap rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Buscar</button>
                <a id="clear-document-search" href="{{ route('documents.index', array_filter(['folder' => $folder?->id])) }}" class="whitespace-nowrap rounded-lg border border-slate-200 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Limpiar filtros</a>
            </div>
        </div>
        <details class="mt-4 w-full border-t border-slate-200 pt-4" @if ($hasDocumentFilters) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-brand-800">Filtros avanzados</summary>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="filter-extension" class="block text-sm font-medium text-slate-700">Extensión</label>
                    <input id="filter-extension" name="extension" value="{{ request()->query('extension') }}" maxlength="20" placeholder="Ej. pdf o .pdf" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Escribe el tipo de archivo, con o sin punto.</p>
                    @error('extension')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="filter-author" class="block text-sm font-medium text-slate-700">Autor</label>
                    <select id="filter-author" name="author_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">Cualquier autor</option>
                        @foreach ($authorOptions as $author)
                            <option value="{{ $author->id }}" @selected((string) request()->query('author_id') === (string) $author->id)>{{ $author->name }}</option>
                        @endforeach
                    </select>
                    @error('author_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="filter-date-from" class="block text-sm font-medium text-slate-700">Desde</label>
                    <input id="filter-date-from" name="fecha_desde" type="date" value="{{ request()->query('fecha_desde') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                    @error('fecha_desde')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="filter-date-to" class="block text-sm font-medium text-slate-700">Hasta</label>
                    <input id="filter-date-to" name="fecha_hasta" type="date" value="{{ request()->query('fecha_hasta') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                    @error('fecha_hasta')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Aplicar filtros</button>
                <a href="{{ route('documents.index', array_filter(['folder' => $folder?->id])) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Limpiar filtros</a>
            </div>
        </details>
    </form>

    <section id="live-search-results" class="mt-6 hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-live="polite">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Resultados instantáneos</h2>
            <p id="live-search-status" class="mt-1 text-sm text-slate-500"></p>
        </div>
        <div id="live-search-items" class="divide-y divide-slate-100"></div>
    </section>

    <div id="documents-browse-content">
    @if (! $searchMode && auth()->user()->canManageDocuments())
        <div class="mt-6 grid gap-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('folders.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
                <h2 class="font-semibold text-slate-900">Crear carpeta</h2>
                <label for="folder-name" class="mt-4 block text-sm font-medium text-slate-700">Nombre de la carpeta</label>
                <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                    <input id="folder-name" name="name" value="{{ old('name') }}" required maxlength="255" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-100">
                    <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Crear carpeta</button>
                </div>
                @error('name')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </form>

            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                <h2 class="font-semibold text-slate-900">Subir archivo</h2>
                <label for="document-title" class="mt-4 block text-sm font-medium text-slate-700">Título</label>
                <input id="document-title" name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-100">
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <label for="document-file" class="mt-3 block text-sm font-medium text-slate-700">Archivo (máximo {{ number_format(config('filesystems.max_upload_size_kb') / 1024, 1) }} MB)</label>
                <div data-upload-dropzone class="mt-1 rounded-lg border-2 border-dashed border-slate-300 p-4 transition hover:border-brand-600">
                    <input id="document-file" name="file" type="file" required aria-describedby="document-upload-help document-upload-progress" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand-800">
                    <p id="document-upload-help" class="mt-2 text-xs text-slate-500">También puedes arrastrar un archivo aquí.</p>
                    <p class="mt-1 text-xs text-slate-500">Formatos permitidos: {{ collect(config('filesystems.allowed_upload_extensions', []))->map(fn ($extension) => '.'.strtoupper($extension))->implode(', ') }}.</p>
                </div>
                @error('file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="mt-3 rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Subir archivo</button>
                <progress id="document-upload-progress" max="100" value="0" aria-label="Progreso de carga" class="mt-3 hidden w-full accent-sky-700"></progress>
                <p data-upload-status role="status" aria-live="polite" class="mt-1 hidden text-sm text-slate-600"></p>
            </form>
        </div>
    @endif

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ $searchMode ? 'Coincidencias' : 'Contenido de la carpeta' }}</h2>
        </div>

        @if ($folders->isEmpty() && $documents->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">
                {{ $searchMode ? 'No encontramos documentos ni carpetas con ese término.' : 'Esta carpeta todavía está vacía.' }}
            </p>
        @else
            @if ($folders->isNotEmpty())
                @if ($searchMode)
                    <h3 class="px-5 pt-4 text-sm font-semibold text-slate-700">Carpetas</h3>
                @endif
                <div class="divide-y divide-slate-100">
                    @foreach ($folders as $childFolder)
                        <div class="flex flex-col gap-3 px-5 py-4 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">
                            <a href="{{ route('documents.index', ['folder' => $childFolder->id]) }}" class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700" aria-hidden="true">📁</span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-slate-800">{{ $childFolder->name }}</span>
                                    <span class="block text-xs text-slate-500">Carpeta · Creada por {{ $childFolder->creator->name }}</span>
                                </span>
                            </a>
                            <div class="flex items-center justify-end gap-2">
                                <span class="text-sm text-slate-400" aria-hidden="true">›</span>
                                @if (auth()->user()->canManageDocuments())
                                    <details class="relative">
                                        <summary class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Organizar</summary>
                                        <div class="absolute right-0 z-10 mt-2 w-72 space-y-4 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm">
                                            <form method="POST" action="{{ route('folders.rename', $childFolder) }}" class="space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="folder-name-{{ $childFolder->id }}" class="block text-xs font-medium text-slate-700">Renombrar carpeta</label>
                                                <input id="folder-name-{{ $childFolder->id }}" name="name" value="{{ $childFolder->name }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                <button type="submit" class="rounded-lg bg-brand-800 px-3 py-2 text-xs font-medium text-white">Guardar nombre</button>
                                            </form>
                                            <form method="POST" action="{{ route('folders.move', $childFolder) }}" class="space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="folder-parent-{{ $childFolder->id }}" class="block text-xs font-medium text-slate-700">Mover carpeta</label>
                                                <select id="folder-parent-{{ $childFolder->id }}" name="parent_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                    <option value="">Carpeta raíz</option>
                                                    @foreach ($folderMoveOptions[$childFolder->id] ?? [] as $option)
                                                        <option value="{{ $option['id'] }}" @selected((int) $childFolder->parent_id === $option['id'])>{{ $option['label'] }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Mover</button>
                                            </form>
                                            <form method="POST" action="{{ route('folders.tags', $childFolder) }}" class="space-y-2">
                                                @csrf
                                                <label for="folder-tags-{{ $childFolder->id }}" class="block text-xs font-medium text-slate-700">Etiquetas (separadas por coma)</label>
                                                <input id="folder-tags-{{ $childFolder->id }}" name="tags" value="{{ $childFolder->tags->pluck('name')->implode(', ') }}" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Guardar etiquetas</button>
                                            </form>
                                            @if (auth()->user()->isAdministrador())
                                                <form method="POST" action="{{ route('folders.permissions', $childFolder) }}" class="space-y-2 border-t border-slate-200 pt-3">
                                                    @csrf
                                                    <p class="text-xs font-semibold text-slate-700">Permisos por rol</p>
                                                    @foreach ($roles as $role)
                                                        @php($currentLevel = $folderPermissionsById->get($childFolder->id, collect())->firstWhere('role', $role->value)?->access_level)
                                                        <label for="permission-{{ $childFolder->id }}-{{ $role->value }}" class="block text-xs text-slate-600">{{ $role->value }}</label>
                                                        <select id="permission-{{ $childFolder->id }}-{{ $role->value }}" name="permissions[{{ $role->value }}]" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                            <option value="" @selected($currentLevel === null)>Heredar</option>
                                                            @foreach (['none' => 'Sin acceso', 'read' => 'Lectura', 'review' => 'Revisión', 'edit' => 'Edición'] as $value => $label)
                                                                <option value="{{ $value }}" @selected($currentLevel === $value)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    @endforeach
                                                    <button type="submit" class="rounded-lg bg-brand-800 px-3 py-2 text-xs font-medium text-white">Guardar permisos</button>
                                                </form>
                                            @endif
                                        </div>
                                    </details>
                                    @if (auth()->user()->isAdministrador() || ! in_array((int) $childFolder->id, $foldersBlockedFromTrash, true))
                                        <form method="POST" action="{{ route('trash.folders.destroy', $childFolder) }}" onsubmit="return confirm('¿Enviar esta carpeta y su contenido a la papelera?')">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Enviar a papelera</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-amber-700">Contiene un documento bloqueado</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($searchMode)
                    <div class="border-t border-slate-100 px-5 py-3">{{ $folders->links() }}</div>
                @endif
            @endif

            @if ($documents->isNotEmpty())
                @if ($searchMode)
                    <h3 class="border-t border-slate-100 px-5 py-4 text-sm font-semibold text-slate-700">Documentos</h3>
                @endif
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Archivo</th>
                                <th class="px-5 py-3 font-medium">Versión, revisión y bloqueo</th>
                                <th class="px-5 py-3 font-medium">Tamaño</th>
                                <th class="px-5 py-3 font-medium">Autor</th>
                                <th class="px-5 py-3 font-medium">Fecha</th>
                                <th class="px-5 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($documents as $document)
                                <tr>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $document->title }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $document->original_filename }}</p>
                                        @if ($document->tags->isNotEmpty())
                                            <p class="mt-1 text-xs text-slate-500">Etiquetas: {{ $document->tags->pluck('name')->join(', ') }}</p>
                                        @endif
                                        @if ($searchMode && $document->folder)
                                            <p class="mt-0.5 text-xs text-slate-500">Carpeta: {{ $document->folder->name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800">v{{ $document->current_version }}</span>
                                        <span @class([
                                            'mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                            'bg-emerald-100 text-emerald-800' => $document->current_review_status === 'Revisada',
                                            'bg-amber-100 text-amber-800' => $document->current_review_status === 'Con observaciones',
                                            'bg-slate-100 text-slate-700' => ! in_array($document->current_review_status, ['Revisada', 'Con observaciones'], true),
                                        ])>
                                            {{ $document->current_review_status ?? 'Pendiente' }}
                                        </span>
                                        @if ($document->current_review_comment)
                                            <span class="mt-1 block max-w-xs text-xs text-slate-600">Observación: {{ $document->current_review_comment }}</span>
                                        @endif
                                        @if (auth()->user()->canManageDocuments() && $document->hasActiveLock())
                                            <span class="mt-1 block text-xs font-medium text-amber-700">Bloqueado por {{ $document->lockedBy->name }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->readableSize() }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->creator->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('documents.preview', $document) }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-brand-800 hover:bg-brand-50">Vista previa</a>
                                            <a href="{{ route('documents.download', $document) }}" class="inline-flex rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-brand-800 hover:bg-brand-50">Descargar</a>
                                            <a href="{{ route('documents.versions.index', $document) }}" class="inline-flex rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Historial / Versiones</a>
                                            @if (auth()->user()->canManageDocuments())
                                                @if (! $document->isLockedByAnotherUser(auth()->user()))
                                                    <details class="relative">
                                                        <summary class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Organizar</summary>
                                                        <div class="absolute right-0 z-10 mt-2 w-72 space-y-4 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm">
                                                            <form method="POST" action="{{ route('documents.rename', $document) }}" class="space-y-2">
                                                                @csrf
                                                                @method('PATCH')
                                                                <label for="document-title-{{ $document->id }}" class="block text-xs font-medium text-slate-700">Renombrar documento</label>
                                                                <input id="document-title-{{ $document->id }}" name="title" value="{{ $document->title }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                                <button type="submit" class="rounded-lg bg-brand-800 px-3 py-2 text-xs font-medium text-white">Guardar nombre</button>
                                                            </form>
                                                            <form method="POST" action="{{ route('documents.move', $document) }}" class="space-y-2">
                                                                @csrf
                                                                @method('PATCH')
                                                                <label for="document-folder-{{ $document->id }}" class="block text-xs font-medium text-slate-700">Mover documento</label>
                                                                <select id="document-folder-{{ $document->id }}" name="folder_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                                    <option value="">Carpeta raíz</option>
                                                                    @foreach ($folderOptions as $option)
                                                                        <option value="{{ $option['id'] }}" @selected((int) $document->folder_id === $option['id'])>{{ $option['label'] }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Mover</button>
                                                            </form>
                                                            <form method="POST" action="{{ route('documents.tags', $document) }}" class="space-y-2">
                                                                @csrf
                                                                <label for="document-tags-{{ $document->id }}" class="block text-xs font-medium text-slate-700">Etiquetas (separadas por coma)</label>
                                                                <input id="document-tags-{{ $document->id }}" name="tags" value="{{ $document->tags->pluck('name')->implode(', ') }}" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Guardar etiquetas</button>
                                                            </form>
                                                        </div>
                                                    </details>
                                                @endif
                                                @if (! $document->isLockedByAnotherUser(auth()->user()))
                                                    <a href="{{ route('documents.versions.index', $document) }}#upload-version" class="inline-flex rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Subir nueva versión</a>
                                                @endif

                                                @if (! $document->hasActiveLock())
                                                    <form method="POST" action="{{ route('documents.lock', $document) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg border border-amber-200 px-2.5 py-1 text-xs font-medium text-amber-800 hover:bg-amber-50">Bloquear</button>
                                                    </form>
                                                @elseif ((int) $document->locked_by === (int) auth()->id() || auth()->user()->isAdministrador())
                                                    <form method="POST" action="{{ route('documents.unlock', $document) }}">
                                                        @csrf
                                                        <button type="submit" onclick="return confirm('¿Desbloquear este documento?')" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Desbloquear</button>
                                                    </form>
                                                @endif
                                                @if (auth()->user()->isAdministrador() || ! $document->isLockedByAnotherUser(auth()->user()))
                                                    <form method="POST" action="{{ route('trash.documents.destroy', $document) }}" onsubmit="return confirm('¿Enviar este documento a la papelera?')">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Enviar a papelera</button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($searchMode)
                    <div class="border-t border-slate-100 px-5 py-3">{{ $documents->links() }}</div>
                @endif
            @endif
        @endif
    </section>
    </div>

    <script type="application/json" id="document-search-index">@json($searchIndex)</script>
    <script>
        (() => {
            function enableUploadProgress(form) {
                const fileInput = form.querySelector('input[type="file"]');
                const progress = form.querySelector('progress');
                const status = form.querySelector('[data-upload-status]');
                const dropzone = form.querySelector('[data-upload-dropzone]');
                if (!fileInput || !progress || !status || !dropzone) return;

                dropzone.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    dropzone.classList.add('border-brand-600', 'bg-brand-50');
                });
                dropzone.addEventListener('dragleave', () => {
                    dropzone.classList.remove('border-brand-600', 'bg-brand-50');
                });
                dropzone.addEventListener('drop', (event) => {
                    event.preventDefault();
                    dropzone.classList.remove('border-brand-600', 'bg-brand-50');
                    if (event.dataTransfer.files.length) {
                        const transfer = new DataTransfer();
                        transfer.items.add(event.dataTransfer.files[0]);
                        fileInput.files = transfer.files;
                    }
                });
                form.addEventListener('submit', (event) => {
                    if (!fileInput.files.length || !window.XMLHttpRequest) return;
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
                        if (button) button.disabled = false;
                    });
                    xhr.addEventListener('error', () => {
                        status.textContent = 'Error de conexión durante la carga. Inténtalo de nuevo.';
                        status.classList.add('text-red-700');
                        if (button) button.disabled = false;
                    });
                    if (button) button.disabled = true;
                    status.classList.remove('hidden');
                    status.textContent = 'Preparando carga…';
                    xhr.send(new FormData(form));
                });
            }

            document.querySelectorAll('form[enctype="multipart/form-data"]').forEach(enableUploadProgress);

            const form = document.getElementById('document-search-form');
            const input = document.getElementById('document-search');
            const clearLink = document.getElementById('clear-document-search');
            const liveResults = document.getElementById('live-search-results');
            const liveStatus = document.getElementById('live-search-status');
            const liveItems = document.getElementById('live-search-items');
            const browseContent = document.getElementById('documents-browse-content');
            const searchIndex = JSON.parse(document.getElementById('document-search-index').textContent);
            const maxVisibleResults = 40;
            const hasDocumentFilters = @json($hasDocumentFilters);

            if (hasDocumentFilters) return;

            const actionClass = 'inline-flex rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-brand-800 hover:bg-brand-50';

            function normalizeWithMap(value) {
                const characters = [];
                const sourceRanges = [];
                let offset = 0;

                for (const originalCharacter of value) {
                    const start = offset;
                    offset += originalCharacter.length;
                    const expanded = originalCharacter
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .toLocaleLowerCase();

                    for (const character of expanded) {
                        if (/[\p{L}\p{N}]/u.test(character)) {
                            characters.push(character);
                            sourceRanges.push({ start, end: offset });
                        } else if (characters.length && characters[characters.length - 1] !== ' ') {
                            characters.push(' ');
                            sourceRanges.push({ start, end: offset });
                        }
                    }
                }

                while (characters[0] === ' ') {
                    characters.shift();
                    sourceRanges.shift();
                }
                while (characters[characters.length - 1] === ' ') {
                    characters.pop();
                    sourceRanges.pop();
                }

                return { text: characters.join(''), sourceRanges };
            }

            function tokensFromNormalized(value) {
                return value.split(' ').filter(Boolean);
            }

            const indexedItems = searchIndex.map((item) => {
                const fields = [item.title, item.original_filename, item.folder_path, item.tags]
                    .filter(Boolean)
                    .map((value) => normalizeWithMap(value).text);

                return {
                    item,
                    fields,
                    words: [...new Set(fields.flatMap(tokensFromNormalized))],
                };
            });

            function editDistanceAtMost(left, right, limit) {
                if (Math.abs(left.length - right.length) > limit || left.length > 32 || right.length > 32) {
                    return limit + 1;
                }

                let previous = Array.from({ length: right.length + 1 }, (_, index) => index);
                for (let row = 1; row <= left.length; row++) {
                    const current = [row];
                    let minimum = row;
                    for (let column = 1; column <= right.length; column++) {
                        const cost = left[row - 1] === right[column - 1] ? 0 : 1;
                        current[column] = Math.min(
                            current[column - 1] + 1,
                            previous[column] + 1,
                            previous[column - 1] + cost
                        );
                        minimum = Math.min(minimum, current[column]);
                    }
                    if (minimum > limit) return limit + 1;
                    previous = current;
                }

                return previous[right.length];
            }

            function subsequenceGap(needle, word) {
                let needleIndex = 0;
                let firstMatch = -1;
                let lastMatch = -1;

                for (let index = 0; index < word.length && needleIndex < needle.length; index++) {
                    if (word[index] === needle[needleIndex]) {
                        if (firstMatch === -1) firstMatch = index;
                        lastMatch = index;
                        needleIndex++;
                    }
                }

                if (needleIndex !== needle.length) return Infinity;
                const gap = lastMatch - firstMatch + 1 - needle.length;
                return gap <= Math.max(2, Math.floor(needle.length / 2)) ? gap + 1 : Infinity;
            }

            function rankItem(indexedItem, normalizedQuery, queryTerms) {
                const { fields, words } = indexedItem;
                if (fields.some((field) => field === normalizedQuery)) return { rank: 0, score: 0 };
                if (fields.some((field) => field.startsWith(normalizedQuery))) return { rank: 1, score: 0 };

                const phraseMatch = fields.some((field) => field.includes(normalizedQuery));
                let wordScore = 0;
                const allTermsMatch = queryTerms.every((term) => {
                    const word = words.find((candidate) => candidate.includes(term));
                    if (!word) return false;
                    wordScore += Math.max(0, word.length - term.length);
                    return true;
                });
                if (phraseMatch || allTermsMatch) return { rank: 2, score: wordScore };

                let fuzzyScore = 0;
                const allTermsSimilar = queryTerms.every((term) => {
                    if (term.length < 4) return false;
                    const limit = Math.min(2, Math.floor(term.length / 4));
                    let best = Infinity;
                    for (const word of words) {
                        const distance = editDistanceAtMost(term, word, limit);
                        if (distance <= limit) {
                            best = Math.min(best, distance);
                        } else if (word.length <= 32) {
                            const gap = subsequenceGap(term, word);
                            if (Number.isFinite(gap)) best = Math.min(best, limit + gap);
                        }
                        if (best === 0) break;
                    }
                    if (!Number.isFinite(best)) return false;
                    fuzzyScore += best;
                    return true;
                });

                return allTermsSimilar ? { rank: 3, score: fuzzyScore } : null;
            }

            function highlightRanges(value, queryTerms) {
                const normalized = normalizeWithMap(value);
                const ranges = [];

                for (const term of queryTerms) {
                    let position = normalized.text.indexOf(term);
                    if (position >= 0) {
                        const first = normalized.sourceRanges[position];
                        const last = normalized.sourceRanges[position + term.length - 1];
                        ranges.push({ start: first.start, end: last.end });
                        continue;
                    }

                    if (term.length < 4) continue;
                    const words = [];
                    let start = 0;
                    while (start < normalized.text.length) {
                        while (normalized.text[start] === ' ') start++;
                        if (start >= normalized.text.length) break;
                        let end = start;
                        while (end < normalized.text.length && normalized.text[end] !== ' ') end++;
                        words.push({ text: normalized.text.slice(start, end), start, end });
                        start = end + 1;
                    }

                    const limit = Math.min(2, Math.floor(term.length / 4));
                    const closest = words
                        .map((word) => ({
                            ...word,
                            score: Math.min(
                                editDistanceAtMost(term, word.text, limit),
                                subsequenceGap(term, word.text)
                            ),
                        }))
                        .filter((word) => word.score <= Math.max(2, Math.floor(term.length / 2)))
                        .sort((left, right) => left.score - right.score)[0];
                    if (closest) {
                        ranges.push({
                            start: normalized.sourceRanges[closest.start].start,
                            end: normalized.sourceRanges[closest.end - 1].end,
                        });
                    }
                }

                return ranges.sort((left, right) => left.start - right.start);
            }

            function appendHighlightedText(element, value, queryTerms) {
                const ranges = highlightRanges(value, queryTerms);
                let cursor = 0;

                for (const range of ranges) {
                    if (range.start < cursor) {
                        cursor = Math.max(cursor, range.end);
                        continue;
                    }

                    element.append(document.createTextNode(value.slice(cursor, range.start)));
                    const mark = document.createElement('mark');
                    mark.className = 'rounded bg-amber-100 px-0.5 font-semibold text-slate-900';
                    mark.textContent = value.slice(range.start, range.end);
                    element.append(mark);
                    cursor = range.end;
                }

                element.append(document.createTextNode(value.slice(cursor)));
            }

            function findMatches(query) {
                const normalizedQuery = normalizeWithMap(query).text;
                const queryTerms = tokensFromNormalized(normalizedQuery);
                if (!normalizedQuery) return { matches: [], queryTerms };

                const matches = [];
                for (const indexedItem of indexedItems) {
                    const relevance = rankItem(indexedItem, normalizedQuery, queryTerms);
                    if (relevance) matches.push({ ...indexedItem, ...relevance });
                }

                matches.sort((left, right) =>
                    left.rank - right.rank
                    || left.score - right.score
                    || left.item.title.localeCompare(right.item.title, 'es', { sensitivity: 'base' })
                );

                return { matches: matches.slice(0, maxVisibleResults), queryTerms, total: matches.length };
            }

            function restoreBrowseView() {
                liveResults.hidden = true;
                liveResults.classList.add('hidden');
                browseContent.hidden = false;
                input.setAttribute('aria-expanded', 'false');
                liveItems.replaceChildren();
                liveStatus.textContent = '';
            }

            function appendLink(container, label, href) {
                if (!href) return;
                const link = document.createElement('a');
                link.href = href;
                link.className = actionClass;
                link.textContent = label;
                container.append(link);
            }

            function renderResults(matches, queryTerms, totalMatches) {
                liveItems.replaceChildren();

                for (const result of matches) {
                    const item = result.item;
                    const row = document.createElement('article');
                    row.className = 'flex flex-col gap-3 border-b border-slate-100 px-5 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between';
                    const details = document.createElement('div');
                    details.className = 'min-w-0';
                    const title = document.createElement('p');
                    title.className = 'truncate text-sm font-semibold text-slate-800';
                    appendHighlightedText(title, item.title, queryTerms);
                    const kind = document.createElement('span');
                    kind.className = 'ml-2 text-xs font-normal text-slate-500';
                    kind.textContent = item.type === 'folder' ? 'Carpeta' : 'Documento';
                    title.append(kind);
                    details.append(title);

                    if (item.type === 'document') {
                        const filename = document.createElement('p');
                        filename.className = 'truncate text-xs text-slate-500';
                        appendHighlightedText(filename, item.original_filename, queryTerms);
                        const metadata = document.createElement('p');
                        metadata.className = 'mt-1 text-xs text-slate-500';
                        appendHighlightedText(metadata, item.folder_path, queryTerms);
                        metadata.append(document.createTextNode(` · ${item.size_formatted} · v${item.current_version}`));
                        details.append(filename, metadata);
                        const review = document.createElement('p');
                        review.className = 'mt-1 text-xs text-slate-600';
                        review.textContent = `Revisión: ${item.review_status || 'Pendiente'}${item.review_comment ? ` · Observación: ${item.review_comment}` : ''}`;
                        details.append(review);
                    } else if (item.folder_path !== item.title) {
                        const location = document.createElement('p');
                        location.className = 'mt-1 text-xs text-slate-500';
                        appendHighlightedText(location, item.folder_path, queryTerms);
                        details.append(location);
                    }

                    const actions = document.createElement('div');
                    actions.className = 'flex shrink-0 flex-wrap gap-2';
                    if (item.type === 'folder') {
                        appendLink(actions, 'Abrir carpeta', item.urls.open);
                    } else {
                        appendLink(actions, 'Vista previa', item.urls.preview);
                        appendLink(actions, 'Descargar', item.urls.download);
                        appendLink(actions, 'Historial / Versiones', item.urls.history);
                    }
                    row.append(details, actions);
                    liveItems.append(row);
                }

                liveStatus.textContent = totalMatches
                    ? `${totalMatches} coincidencia(s)${totalMatches > matches.length ? ` · mostrando las primeras ${matches.length}` : ''}.`
                    : 'No encontramos documentos ni carpetas con ese término.';
            }

            function updateAddressBar(query) {
                const url = new URL(form.action, window.location.origin);
                const folder = form.querySelector('input[name="folder"]')?.value;
                if (folder) url.searchParams.set('folder', folder);
                if (query) url.searchParams.set('q', query);
                window.history.replaceState({}, '', url);
            }

            function searchNow() {
                const query = input.value.trim();
                if (!query) {
                    restoreBrowseView();
                    return;
                }

                liveResults.hidden = false;
                liveResults.classList.remove('hidden');
                browseContent.hidden = true;
                input.setAttribute('aria-expanded', 'true');
                const result = findMatches(query);
                renderResults(result.matches, result.queryTerms, result.total);
            }

            input.addEventListener('input', () => {
                if (!input.value.trim()) {
                    restoreBrowseView();
                    updateAddressBar('');
                    return;
                }

                updateAddressBar(input.value.trim());
                searchNow();
            });

            clearLink.addEventListener('click', (event) => {
                event.preventDefault();
                input.value = '';
                restoreBrowseView();
                window.history.replaceState({}, '', clearLink.href);
                input.focus();
            });

            input.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                event.preventDefault();
                input.value = '';
                restoreBrowseView();
                window.history.replaceState({}, '', clearLink.href);
            });

            if (input.value.trim()) {
                searchNow();
            }
        })();
    </script>
@endsection
