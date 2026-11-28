@props([
    'mostrarEdad' => false,
    'mostrarConvocatoria' => false,
    'rutaLimpiar' => '#',
])

@php
    $sexoActual = request('sexo', 'ambos');
    $estudiosActual = request('estudios', 'todos');
    $convocatoriaActual = request('convocatoria', 'todos');
    $todasEdades = (string) request('todas_edades', '1') === '1';
    $edadDesde = (int) request('edad_desde', 18);
    $edadHasta = (int) request('edad_hasta', 99);
@endphp

<div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between gap-4 h-full" data-rrhh-filter-sidebar>
    <div class="space-y-4 text-xs">
        <div class="flex items-center justify-between pb-2 border-b border-[#f0ebe3]">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#191f26] flex items-center gap-1.5">
                <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-[#b3493b]"></i>
                Filtros
            </span>
        </div>

        @if($mostrarEdad)
            <div class="space-y-2.5 pb-3.5 border-b border-[#f0ebe3]">
                <span class="block text-[11px] font-extrabold text-[#191f26]">Rango de Edad</span>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-[#585f69]">
                        <span>Edad Desde</span>
                        <input type="number" name="edad_desde" id="inputEdadDesde" min="18" max="99" value="{{ $edadDesde }}"
                            {{ $todasEdades ? 'readonly' : '' }}
                            class="w-14 px-2 py-0.5 text-center font-bold bg-[#faf7f2] border border-[#ede7df] rounded-lg text-[#191f26] text-xs focus:outline-none focus:border-[#b3493b]">
                    </div>
                    <input type="range" id="rangeEdadDesde" min="18" max="99" value="{{ $edadDesde }}"
                        {{ $todasEdades ? 'disabled' : '' }}
                        class="w-full accent-[#b3493b] cursor-pointer disabled:opacity-40">
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-[#585f69]">
                        <span>Edad Hasta</span>
                        <input type="number" name="edad_hasta" id="inputEdadHasta" min="18" max="99" value="{{ $edadHasta }}"
                            {{ $todasEdades ? 'readonly' : '' }}
                            class="w-14 px-2 py-0.5 text-center font-bold bg-[#faf7f2] border border-[#ede7df] rounded-lg text-[#191f26] text-xs focus:outline-none focus:border-[#b3493b]">
                    </div>
                    <input type="range" id="rangeEdadHasta" min="18" max="99" value="{{ $edadHasta }}"
                        {{ $todasEdades ? 'disabled' : '' }}
                        class="w-full accent-[#b3493b] cursor-pointer disabled:opacity-40">
                </div>

                <input type="hidden" name="todas_edades" id="hiddenTodasEdades" value="{{ $todasEdades ? '1' : '0' }}">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-0.5">
                    <input type="checkbox" id="checkTodasEdades" {{ $todasEdades ? 'checked' : '' }}
                        class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                    <span class="text-[11px] font-bold text-[#191f26]">Todas las Edades</span>
                </label>
            </div>
        @endif

        <!-- Sexo -->
        <div class="space-y-1.5 pb-3.5 border-b border-[#f0ebe3]">
            <span class="block text-[11px] font-extrabold text-[#191f26]">Sexo</span>
            @foreach(['Femenino' => 'Femenino', 'Masculino' => 'Masculino', 'ambos' => 'Ambos Sexos'] as $val => $label)
                <label class="flex items-center gap-2 cursor-pointer text-[11px] font-medium text-[#585f69] hover:text-[#191f26]">
                    <input type="radio" name="sexo" value="{{ $val }}" {{ strcasecmp($sexoActual, $val) === 0 ? 'checked' : '' }}
                        class="text-[#b3493b] focus:ring-0">
                    <span class="{{ $val === 'ambos' ? 'font-bold text-[#191f26]' : '' }}">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <!-- Estudios Cursados -->
        <div class="space-y-1.5 {{ $mostrarConvocatoria ? 'pb-3.5 border-b border-[#f0ebe3]' : '' }}">
            <span class="block text-[11px] font-extrabold text-[#191f26]">Estudios Cursados</span>
            @foreach([
                'Primarios' => 'Primarios',
                'Secundarios' => 'Secundarios',
                'Terciarios' => 'Terciarios',
                'Universitarios' => 'Universitarios',
                'todos' => 'Todos los Estudios',
            ] as $val => $label)
                <label class="flex items-center gap-2 cursor-pointer text-[11px] font-medium text-[#585f69] hover:text-[#191f26]">
                    <input type="radio" name="estudios" value="{{ $val }}" {{ strcasecmp($estudiosActual, $val) === 0 ? 'checked' : '' }}
                        class="text-[#b3493b] focus:ring-0">
                    <span class="{{ $val === 'todos' ? 'font-bold text-[#191f26]' : '' }}">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        @if($mostrarConvocatoria)
            <div class="space-y-1.5">
                <span class="block text-[11px] font-extrabold text-[#191f26]">Convocatoria</span>
                @foreach([
                    'Facebook' => 'Facebook',
                    'Instagram' => 'Instagram',
                    'Publicación' => 'Publicación',
                    'Nuestra Web' => 'Nuestra Web',
                    'Otro' => 'Otro',
                    'todos' => 'Todos los Medios',
                ] as $val => $label)
                    <label class="flex items-center gap-2 cursor-pointer text-[11px] font-medium text-[#585f69] hover:text-[#191f26]">
                        <input type="radio" name="convocatoria" value="{{ $val }}" {{ strcasecmp($convocatoriaActual, $val) === 0 ? 'checked' : '' }}
                            class="text-[#b3493b] focus:ring-0">
                        <span class="{{ $val === 'todos' ? 'font-bold text-[#191f26]' : '' }}">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        @endif
    </div>

    <div class="space-y-2 pt-3 border-t border-[#f0ebe3]">
        <button type="submit"
            class="w-full bg-[#b3493b] hover:bg-[#9d3f32] text-white py-2 px-3 rounded-xl text-xs font-bold shadow-sm transition flex items-center justify-center gap-1.5">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Aplicar Filtro</span>
        </button>
        <a href="{{ $rutaLimpiar }}"
            class="w-full bg-[#faf7f2] hover:bg-[#f0ebe3] text-[#191f26] border border-[#ede7df] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-[#707680]"></i>
            <span>Limpiar Filtro</span>
        </a>
    </div>
</div>

@if($mostrarEdad)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkAll = document.getElementById('checkTodasEdades');
        const hiddenAll = document.getElementById('hiddenTodasEdades');
        const rDesde = document.getElementById('rangeEdadDesde');
        const rHasta = document.getElementById('rangeEdadHasta');
        const iDesde = document.getElementById('inputEdadDesde');
        const iHasta = document.getElementById('inputEdadHasta');

        if (!checkAll || !rDesde || !rHasta || !iDesde || !iHasta || !hiddenAll) return;

        checkAll.addEventListener('change', function () {
            const disabled = checkAll.checked;
            hiddenAll.value = disabled ? '1' : '0';
            rDesde.disabled = disabled;
            rHasta.disabled = disabled;
            iDesde.readOnly = disabled;
            iHasta.readOnly = disabled;
        });

        rDesde.addEventListener('input', function () {
            if (parseInt(rDesde.value, 10) > parseInt(rHasta.value, 10)) {
                rHasta.value = rDesde.value;
                iHasta.value = rDesde.value;
            }
            iDesde.value = rDesde.value;
        });

        rHasta.addEventListener('input', function () {
            if (parseInt(rHasta.value, 10) < parseInt(rDesde.value, 10)) {
                rDesde.value = rHasta.value;
                iDesde.value = rHasta.value;
            }
            iHasta.value = rHasta.value;
        });
    });
</script>
@endif
