@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Escritorio RR.HH"
        subtitulo="Gestión Integral de Personal · Selecciona el módulo con el que deseas trabajar"
        :empleadosSelector="$empleadosSelector">
        <x-slot:acciones>
            @if(auth()->user()?->role === 'admin')
                <a href="{{ route('rrhh.recibos') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#b3493b] hover:bg-[#993b30] text-white text-xs font-bold shadow-sm transition">
                    <i data-lucide="file-up" class="w-3.5 h-3.5"></i>
                    <span>Publicar recibos</span>
                </a>
            @endif
            <div class="hidden md:flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#fbf8f2] border border-[#ede7df] text-xs font-semibold text-[#585f69]">
                <i data-lucide="clock" class="w-3.5 h-3.5 text-[#b3493b]"></i>
                <span id="rrhhLiveClock">{{ now()->format('d/m/Y H:i') }}</span>
            </div>
        </x-slot:acciones>
    </x-rrhh.page-header>

    <div id="moduloToast" class="hidden mb-4 bg-[#191f26] text-white px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-[#e06655]"></i>
            <span id="moduloToastText"></span>
        </div>
        <button type="button" onclick="document.getElementById('moduloToast').classList.add('hidden')" class="text-gray-400 hover:text-white">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        @foreach($modulos as $mod)
            @php
                $esActivo = (bool) $mod['activo'];
                $tieneRuta = !empty($mod['ruta']);
                $url = $tieneRuta ? route($mod['ruta'], $mod['parametros']) : '#';

                $badgePalette = match ($mod['acento']) {
                    'terracotta' => 'bg-[#faebe8] text-[#b3493b] border-[#f3d6d2]',
                    'emerald' => 'bg-[#eaf5ef] text-[#2c7a51] border-[#c1ebd4]',
                    'indigo' => 'bg-[#eef2ff] text-[#3730a3] border-[#c7d2fe]',
                    'amber' => 'bg-[#fff8e6] text-[#b47a09] border-[#fcefc2]',
                    default => 'bg-[#f3f0ea] text-[#585f69] border-[#e4dfd7]',
                };
            @endphp

            @if($esActivo && $tieneRuta)
                <a href="{{ $url }}"
                   class="group bg-white rounded-2xl border border-[#ede7df] hover:border-[#b3493b] p-5 shadow-sm hover:shadow-md transition flex flex-col items-center text-center justify-between min-h-[156px]">
                    <div class="w-12 h-12 rounded-2xl border {{ $badgePalette }} flex items-center justify-center group-hover:scale-105 transition">
                        <i data-lucide="{{ $mod['icono'] }}" class="w-6 h-6"></i>
                    </div>
                    <div class="mt-3.5">
                        <h2 class="text-sm font-extrabold text-[#191f26] group-hover:text-[#b3493b] transition leading-snug">
                            {{ $mod['titulo'] }}
                        </h2>
                        <p class="text-[11px] text-[#707680] font-medium mt-1 leading-tight">
                            {{ $mod['subtitulo'] }}
                        </p>
                    </div>
                </a>
            @elseif($esActivo)
                <button type="button"
                        onclick="mostrarAvisoModulo('{{ addslashes($mod['titulo']) }}')"
                        class="group bg-white rounded-2xl border border-[#ede7df] hover:border-[#c5c0b8] p-5 shadow-sm transition flex flex-col items-center text-center justify-between min-h-[156px] cursor-pointer">
                    <div class="w-12 h-12 rounded-2xl border {{ $badgePalette }} flex items-center justify-center group-hover:scale-105 transition">
                        <i data-lucide="{{ $mod['icono'] }}" class="w-6 h-6"></i>
                    </div>
                    <div class="mt-3.5">
                        <h2 class="text-sm font-extrabold text-[#191f26] leading-snug">
                            {{ $mod['titulo'] }}
                        </h2>
                        <p class="text-[11px] text-[#707680] font-medium mt-1 leading-tight">
                            {{ $mod['subtitulo'] }}
                        </p>
                    </div>
                </button>
            @else
                <div class="bg-[#f6f3ec] rounded-2xl border border-[#ebe5dc] p-5 opacity-55 select-none flex flex-col items-center text-center justify-between min-h-[156px]"
                     title="Módulo deshabilitado para este perfil">
                    <div class="w-12 h-12 rounded-2xl bg-[#ece7de] text-[#8d949e] flex items-center justify-center">
                        <i data-lucide="{{ $mod['icono'] }}" class="w-6 h-6"></i>
                    </div>
                    <div class="mt-3.5">
                        <h2 class="text-sm font-bold text-[#7d848f] leading-snug">
                            {{ $mod['titulo'] }}
                        </h2>
                        <p class="text-[11px] text-[#969ca6] font-medium mt-1 leading-tight">
                            {{ $mod['subtitulo'] }}
                        </p>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <script>
        function mostrarAvisoModulo(nombre) {
            const toast = document.getElementById('moduloToast');
            const text = document.getElementById('moduloToastText');
            if (!toast || !text) return;
            text.textContent = 'El módulo "' + nombre + '" está habilitado en el Escritorio y se conectará en una próxima fase.';
            toast.classList.remove('hidden');
        }

        (function iniciarReloj() {
            const el = document.getElementById('rrhhLiveClock');
            if (!el) return;
            const actualizar = () => {
                const ahora = new Date();
                const fecha = ahora.toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' });
                const hora = ahora.toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                el.textContent = fecha + ' · ' + hora;
            };
            actualizar();
            setInterval(actualizar, 1000);
        })();
    </script>
@endsection
