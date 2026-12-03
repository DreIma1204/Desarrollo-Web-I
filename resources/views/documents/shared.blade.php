<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documento compartido</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 p-6 text-slate-800">
    <main class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Enlace temporal de solo lectura</p>
        <h1 class="mt-2 text-2xl font-semibold">{{ $document->title }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $version->original_filename }} · v{{ $version->version_number }}</p>
        <p class="mt-1 text-xs text-slate-500">El enlace vence: {{ $share->expires_at->format('d/m/Y H:i') }}</p>
        <a href="{{ route('shares.download', $token) }}" class="mt-5 inline-flex rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white">Descargar documento</a>
    </main>
</body>
</html>
