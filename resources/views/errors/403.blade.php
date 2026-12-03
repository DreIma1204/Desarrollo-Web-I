@extends('layouts.guest')

@section('title', 'Acceso restringido')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">No tiene permiso para esta página</h2>
    <p class="mt-2 text-sm text-slate-500">
        {{ isset($exception) && $exception->getMessage() !== ''
            ? $exception->getMessage()
            : 'No tiene permiso para realizar esta acción. Si necesita acceso, solicítelo a un administrador.' }}
    </p>
    <a href="{{ route('dashboard') }}" class="mt-6 inline-flex rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Volver al panel</a>
@endsection
