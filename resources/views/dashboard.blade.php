@extends('layouts.app')

@section('title', 'Panel principal')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-sm text-slate-500">Bienvenido</p>
        <div class="mt-1 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-semibold text-slate-900">{{ auth()->user()->name }}</h1>
            <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold {{ auth()->user()->roleBadgeClasses() }}">
                {{ auth()->user()->role->value }}
            </span>
        </div>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
            Este es su panel de trabajo. Desde aquí puede consultar los documentos y las carpetas disponibles para su rol.
        </p>
        <a href="{{ route('documents.index') }}" class="mt-5 inline-flex rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">
            Abrir explorador de documentos
        </a>
    </section>

    <section class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white/70 p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Documentos</h2>
                <p class="mt-1 text-sm text-slate-500">Navegue por carpetas, consulte archivos y descargue los documentos disponibles.</p>
            </div>
            <a href="{{ route('documents.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-brand-800 hover:bg-brand-50">Explorar</a>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm font-medium text-slate-700">Carpetas</p>
                <p class="mt-1 text-xs text-slate-500">Exploración jerárquica de documentos.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm font-medium text-slate-700">Archivos privados</p>
                <p class="mt-1 text-xs text-slate-500">Descarga protegida por su sesión.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm font-medium text-slate-700">Permisos por rol</p>
                <p class="mt-1 text-xs text-slate-500">Subida disponible para Administrador y Editor.</p>
            </div>
        </div>
    </section>
@endsection
