<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear clave de firma</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100">
<main class="mx-auto max-w-md p-6">
    <form method="POST" action="{{ route('signature-resets.reset', $token) }}" class="mt-10 rounded bg-white p-6 shadow">
        @csrf
        <h1 class="text-xl font-bold">Nueva clave de firma</h1>
        <p class="mt-2 text-sm text-slate-600">Empleado: {{ $employee->name }}</p>
        <label class="mt-5 block text-sm font-semibold" for="clave">Clave de 6 dígitos</label>
        <input id="clave" name="clave_firma" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
               class="mt-2 w-full rounded border p-3">
        @error('clave_firma')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        <button class="mt-5 w-full rounded bg-orange-600 p-3 font-bold text-white">Guardar clave</button>
    </form>
</main>
</body>
</html>
