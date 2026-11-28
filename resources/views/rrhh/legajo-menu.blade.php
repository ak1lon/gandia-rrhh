@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Legajo Digital"
        subtitulo="Documentación y Expedientes · Consulta integral de nómina y registro de observaciones"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => 'Legajo Digital'],
        ]"
        :empleadosSelector="$empleadosSelector"
        :rutaSalida="route('rrhh.escritorio')"
        etiquetaSalida="Escritorio" />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 max-w-4xl">
        <a href="{{ route('rrhh.legajo.consulta', ['origen' => 'legajo']) }}"
           class="group bg-white rounded-2xl border border-[#ede7df] hover:border-[#b3493b] p-6 shadow-sm hover:shadow-md transition flex items-start gap-4">
            <div class="w-13 h-13 rounded-2xl bg-[#faebe8] text-[#b3493b] border border-[#f3d6d2] flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
            <div class="flex-1 min-w-0">
                <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider text-[#b3493b] mb-1">Expediente Integral</span>
                <h2 class="text-base font-extrabold text-[#191f26] group-hover:text-[#b3493b] transition">
                    Consulta de Datos de la Nómina de Empleados
                </h2>
                <p class="text-xs text-[#707680] font-medium mt-1 leading-relaxed">
                    Ficha individual por legajo con pestañas de Datos Personales, Geográficos e Impositivos y accesos contextuales.
                </p>
                <span class="inline-flex items-center gap-1 text-xs font-bold text-[#191f26] mt-3 group-hover:translate-x-0.5 transition">
                    <span>Abrir nómina</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </span>
            </div>
        </a>

        <a href="{{ route('rrhh.observaciones', ['modo' => 'abm', 'origen' => 'legajo']) }}"
           class="group bg-white rounded-2xl border border-[#ede7df] hover:border-[#191f26] p-6 shadow-sm hover:shadow-md transition flex items-start gap-4">
            <div class="w-13 h-13 rounded-2xl bg-[#f3f0ea] text-[#191f26] border border-[#e4dfd7] flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <i data-lucide="file-pen-line" class="w-6 h-6"></i>
            </div>
            <div class="flex-1 min-w-0">
                <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider text-[#585f69] mb-1">Gestión de Novedades</span>
                <h2 class="text-base font-extrabold text-[#191f26] group-hover:text-[#b3493b] transition">
                    Actualización de Observaciones del Empleado
                </h2>
                <p class="text-xs text-[#707680] font-medium mt-1 leading-relaxed">
                    Alta, modificación, baja e impresión de observaciones por legajo y motivo, incluyendo marcas de confidencialidad.
                </p>
                <span class="inline-flex items-center gap-1 text-xs font-bold text-[#191f26] mt-3 group-hover:translate-x-0.5 transition">
                    <span>Administrar observaciones</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </span>
            </div>
        </a>
    </div>
@endsection
