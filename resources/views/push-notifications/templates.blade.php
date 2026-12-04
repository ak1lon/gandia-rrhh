@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-[#191f26] tracking-tight">Notificaciones Preestablecidas</h1>
            <p class="text-xs text-[#707680] font-medium">Plantillas guardadas con contenido, enlace y adjuntos. Los destinatarios se eligen al usarlas.</p>
        </div>
        <a href="{{ route('cola-revision.index') }}" class="rounded-xl border border-[#b3493b] px-3 py-1.5 text-xs font-bold text-[#b3493b] hover:bg-[#faebe8]">
            Nueva notificación
        </a>
    </div>

    @if(session('success'))
        <div class="bg-[#eaf5ef] text-[#2c7a51] px-3.5 py-1.5 rounded-xl text-xs font-bold border border-[#c1ebd4]">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
        @forelse($templates as $template)
            <div class="space-y-2 rounded-2xl border border-[#ede7df] bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-[#191f26]">{{ $template->nombre }}</h2>
                    <span class="rounded-lg bg-[#faebe8] px-2 py-0.5 text-[10px] font-bold uppercase text-[#b3493b]">{{ $template->priority }}</span>
                </div>
                <p class="text-[11px] font-semibold text-[#585f69]">{{ $template->title ?: $template->reason }} · {{ $template->sender }}</p>
                <p class="line-clamp-4 whitespace-pre-line text-xs text-[#2c333e]">{{ $template->body }}</p>
                @if($template->link_url)
                    <p class="truncate text-[11px] text-[#585f69]">
                        Enlace: <a href="{{ $template->link_url }}" target="_blank" rel="noopener noreferrer" class="text-[#b3493b] underline">{{ $template->action_text ?: $template->link_url }}</a>
                    </p>
                @endif
                @if(! empty($template->attachments))
                    <ul class="space-y-0.5 text-[10px] text-[#707680]">
                        @foreach($template->attachments as $attachment)
                            <li class="truncate">Adjunto: {{ $attachment['name'] ?? basename((string) ($attachment['path'] ?? '')) }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ route('cola-revision.index', ['plantilla' => $template->id]) }}"
                        class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">Usar plantilla</a>
                    <form method="POST" action="{{ route('cola-revision.templates.destroy', $template) }}"
                        onsubmit="return confirm('¿Eliminar la plantilla {{ e($template->nombre) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-[#ede7df] px-3 py-1.5 text-[10px] font-bold text-[#585f69] hover:bg-[#fbf8f2]">Eliminar</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-xs text-[#707680]">Todavía no hay plantillas. Guárdalas desde el formulario de notificaciones con "Guardar plantilla".</p>
        @endforelse
    </div>
</div>
@endsection
