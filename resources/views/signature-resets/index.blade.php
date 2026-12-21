<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reseteos de clave de firma</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800">
<main class="mx-auto max-w-5xl p-6">
    <h1 class="text-2xl font-bold">Reseteos de clave de firma</h1>

    @if(session('reset_link'))
        <div class="mt-4 rounded border border-emerald-300 bg-emerald-50 p-4">
            <p class="font-semibold">Solicitud aprobada. Enlace de un solo uso (vence en 30 minutos):</p>
            <a class="break-all text-blue-700 underline" href="{{ session('reset_link') }}">{{ session('reset_link') }}</a>
        </div>
    @endif

    <section class="mt-6 rounded bg-white p-5 shadow">
        <h2 class="text-lg font-semibold">Pendientes</h2>
        <div class="mt-3 divide-y">
            @forelse($pending as $request)
                <div class="py-4">
                    <p><strong>{{ $request->user->name }}</strong> · {{ $request->user->legajo }}</p>
                    @if($request->reason)<p class="text-sm text-slate-600">{{ $request->reason }}</p>@endif
                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('rrhh.signature-resets.approve', $request) }}">
                            @csrf
                            <button class="rounded bg-emerald-700 px-3 py-2 text-sm text-white">Aprobar</button>
                        </form>
                        <form method="POST" action="{{ route('rrhh.signature-resets.reject', $request) }}">
                            @csrf
                            <button class="rounded bg-red-700 px-3 py-2 text-sm text-white">Rechazar</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">No hay solicitudes pendientes.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-6 rounded bg-white p-5 shadow">
        <h2 class="text-lg font-semibold">Recientes</h2>
        <table class="mt-3 w-full text-left text-sm">
            <thead><tr><th>Empleado</th><th>Estado</th><th>Revisor</th><th>Fecha</th></tr></thead>
            <tbody>
            @foreach($recent as $request)
                <tr class="border-t">
                    <td class="py-2">{{ $request->user->name }}</td>
                    <td>{{ $request->status }}</td>
                    <td>{{ $request->reviewer?->name }}</td>
                    <td>{{ $request->reviewed_at?->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
