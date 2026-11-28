@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Gerencia"
        subtitulo="Gestión y reportes gerenciales · Consultas consolidadas de personal y postulaciones"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => 'Gerencia'],
        ]"
        :empleadosSelector="$empleadosSelector"
        :rutaSalida="route('rrhh.escritorio')"
        etiquetaSalida="Escritorio" />

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($accesos as $acceso)
            @php
                $estilo = match ($acceso['variante']) {
                    'blue' => [
                        'borde' => 'hover:border-[#2563eb]',
                        'barra' => 'bg-[#2563eb]',
                        'icono' => 'bg-[#eff6ff] text-[#1d4ed8] border-[#bfdbfe]',
                        'tag' => 'text-[#1d4ed8]',
                    ],
                    'sky' => [
                        'borde' => 'hover:border-[#0284c7]',
                        'barra' => 'bg-[#0284c7]',
                        'icono' => 'bg-[#f0f9ff] text-[#0369a1] border-[#bae6fd]',
                        'tag' => 'text-[#0369a1]',
                    ],
                    'rose' => [
                        'borde' => 'hover:border-[#b3493b]',
                        'barra' => 'bg-[#b3493b]',
                        'icono' => 'bg-[#faebe8] text-[#b3493b] border-[#f3d6d2]',
                        'tag' => 'text-[#b3493b]',
                    ],
                    default => [
                        'borde' => 'hover:border-[#d97706]',
                        'barra' => 'bg-[#d97706]',
                        'icono' => 'bg-[#fff8e6] text-[#b47a09] border-[#fcefc2]',
                        'tag' => 'text-[#b47a09]',
                    ],
                };
            @endphp

            <a href="{{ route($acceso['ruta'], $acceso['parametros']) }}"
               class="group relative overflow-hidden bg-white rounded-2xl border border-[#ede7df] {{ $estilo['borde'] }} p-5 shadow-sm hover:shadow-md transition flex items-center gap-4">
                <span class="absolute left-0 top-0 bottom-0 w-1.5 {{ $estilo['barra'] }}"></span>

                <div class="w-12 h-12 rounded-2xl border {{ $estilo['icono'] }} flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                    <i data-lucide="{{ $acceso['icono'] }}" class="w-6 h-6"></i>
                </div>

                <div class="min-w-0 flex-1">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider {{ $estilo['tag'] }}">
                        {{ $acceso['modulo'] }}
                    </span>
                    <h2 class="text-sm font-extrabold text-[#191f26] mt-0.5 leading-snug group-hover:text-[#b3493b] transition">
                        {{ $acceso['titulo'] }}
                    </h2>
                    <span class="block text-[11px] text-[#707680] font-medium mt-0.5">
                        {{ $acceso['sistema'] }}
                    </span>
                </div>

                <i data-lucide="arrow-up-right" class="w-4 h-4 text-gray-400 group-hover:text-[#191f26] shrink-0 transition"></i>
            </a>
        @endforeach
    </div>
@endsection
