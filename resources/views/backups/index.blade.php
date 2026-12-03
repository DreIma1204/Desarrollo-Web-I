@extends('layouts.app')

@section('title', 'Respaldos')

@section('content')
    <h1 class="text-2xl font-semibold text-slate-900">Respaldos y restauración</h1>
    <p class="mt-1 text-sm text-slate-600">El respaldo incluye registros y archivos privados. La restauración agrega datos faltantes y no sobrescribe datos existentes.</p>
    <form method="POST" action="{{ route('backups.create') }}" class="mt-5 rounded-xl border border-slate-200 bg-white p-5">
        @csrf
        <button class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white">Generar y descargar respaldo</button>
    </form>
    <form method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data" class="mt-5 rounded-xl border border-amber-200 bg-white p-5" onsubmit="return confirm('La restauración incorporará registros faltantes. ¿Continuar?')">
        @csrf
        <h2 class="font-semibold">Restaurar desde un respaldo</h2>
        <label for="backup-file" class="mt-3 block text-sm font-medium">Archivo ZIP</label>
        <input id="backup-file" name="backup" type="file" accept=".zip,application/zip" required class="mt-1 block w-full rounded-lg border border-slate-300 p-2">
        <label class="mt-3 flex items-start gap-2 text-sm"><input type="checkbox" name="confirmation" value="1" required class="mt-1"><span>Confirmo que entiendo que la restauración es de tipo aditivo y que debo conservar una copia de seguridad antes de proceder.</span></label>
        <button class="mt-4 rounded-lg border border-amber-500 px-4 py-2 text-sm font-medium text-amber-900">Validar e integrar respaldo</button>
    </form>
@endsection
