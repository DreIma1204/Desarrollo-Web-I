@extends('layouts.app')

@section('title', 'Comparar versiones')

@section('content')
    <a href="{{ route('documents.versions.index', $document) }}" class="text-sm font-medium text-brand-800 underline">← Volver al historial</a>
    <h1 class="mt-3 text-2xl font-semibold text-slate-900">Comparar versiones de {{ $document->title }}</h1>
    <p class="mt-1 text-sm text-slate-600">Resumen verificable de metadatos; los archivos originales permanecen inmutables.</p>
    <div class="mt-5 grid gap-4 md:grid-cols-2">
        @foreach ([$from, $to] as $version)
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold">Versión v{{ $version->version_number }}</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="inline font-medium">Archivo: </dt><dd class="inline">{{ $version->original_filename }}</dd></div>
                    <div><dt class="inline font-medium">Tamaño: </dt><dd class="inline">{{ $version->readableSize() }}</dd></div>
                    <div><dt class="inline font-medium">Comentario: </dt><dd class="inline">{{ $version->comment ?: '—' }}</dd></div>
                    <div><dt class="inline font-medium">Revisión: </dt><dd class="inline">{{ $version->review_status }}</dd></div>
                    <div><dt class="inline font-medium">SHA-256: </dt><dd class="break-all font-mono text-xs">{{ $version->sha256 ?: 'No registrado' }}</dd></div>
                </dl>
            </section>
        @endforeach
    </div>
    <p class="mt-4 rounded-lg bg-slate-100 p-4 text-sm text-slate-700">
        @if ($from->sha256 && $to->sha256 && hash_equals($from->sha256, $to->sha256))
            Los hashes coinciden: el contenido binario es idéntico.
        @else
            Los hashes difieren o faltan; no se realiza una comparación textual del binario.
        @endif
    </p>
@endsection
