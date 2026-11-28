@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Consulta de Situación Familiar"
        subtitulo="Declaración de vínculos familiares, cargas de familia, discapacidad y estado de vigencia agrupados por legajo"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => $origen === 'escritorio' ? 'Situación Familiar' : ($origen === 'ficha' ? 'Ficha de Legajo' : 'Gerencia'), 'url' => $rutaSalida],
            ['label' => 'Consulta de Situación Familiar'],
        ]"
        :rutaSalida="$rutaSalida"
        etiquetaSalida="Salir" />

    <!-- Barra de filtros rápidos -->
    <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 mb-4">
        <form method="GET" action="{{ route('rrhh.situacion-familiar') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="origen" value="{{ $origen }}">

            <div class="flex-1 min-w-[210px]">
                <label class="block text-[11px] font-bold text-[#585f69] mb-1">Empleado / Familiar / Documento</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-gray-400 absolute left-3 top-2.5 pointer-events-none"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Ej: Ramos, 2013 o 18016209..."
                           class="w-full pl-8 pr-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                </div>
            </div>

            <div class="w-40">
                <label class="block text-[11px] font-bold text-[#585f69] mb-1">Tipo Vínculo</label>
                <select name="vinculo"
                        class="w-full px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                    <option value="">Todos</option>
                    <option value="CONYUGE" {{ request('vinculo') === 'CONYUGE' ? 'selected' : '' }}>CÓNYUGE</option>
                    <option value="HIJO" {{ request('vinculo') === 'HIJO' ? 'selected' : '' }}>HIJO / A</option>
                </select>
            </div>

            <div class="w-36">
                <label class="block text-[11px] font-bold text-[#585f69] mb-1">Sexo</label>
                <select name="sexo"
                        class="w-full px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                    <option value="">Todos</option>
                    <option value="Femenino" {{ request('sexo') === 'Femenino' ? 'selected' : '' }}>Femenino</option>
                    <option value="Masculino" {{ request('sexo') === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                </select>
            </div>

            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#faf7f2] border border-[#ede7df] cursor-pointer text-xs font-semibold text-[#585f69]">
                <input type="checkbox" name="discapacidad" value="1" {{ request()->boolean('discapacidad') ? 'checked' : '' }}
                       class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                <span>Con discapacidad</span>
            </label>

            <button type="submit" class="px-4 py-1.5 rounded-xl bg-[#b3493b] hover:bg-[#9d3f32] text-white text-xs font-bold shadow-sm transition">
                Filtrar
            </button>

            @if(request()->hasAny(['q', 'vinculo', 'sexo', 'discapacidad', 'legajo']))
                <a href="{{ route('rrhh.situacion-familiar', ['origen' => $origen]) }}"
                   class="px-3 py-1.5 rounded-xl bg-[#faf7f2] hover:bg-[#f0ebe3] text-[#191f26] border border-[#ede7df] text-xs font-bold transition">
                    Ver todos
                </a>
            @endif
        </form>
    </div>

    <!-- Tabla agrupada por Legajo -->
    <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm overflow-hidden">
        <div class="overflow-x-auto max-h-[580px] overflow-y-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="sticky top-0 bg-[#191f26] text-white text-[10px] font-bold uppercase tracking-wider z-10">
                    <tr>
                        <th class="py-3 px-3.5">Legajo</th>
                        <th class="py-3 px-3.5">Empleado</th>
                        <th class="py-3 px-3.5">Apellido y Nombre (Familiar)</th>
                        <th class="py-3 px-3.5">Tipo Vínculo</th>
                        <th class="py-3 px-3.5">Fecha Nacimiento</th>
                        <th class="py-3 px-3.5">Tipo Documento</th>
                        <th class="py-3 px-3.5">N° Documento</th>
                        <th class="py-3 px-3.5">Sexo</th>
                        <th class="py-3 px-3.5 text-center">Discapacidad</th>
                        <th class="py-3 px-3.5 text-center">De Baja</th>
                        <th class="py-3 px-3.5">Estado Civil</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($gruposPorLegajo as $legajoNumero => $familiares)
                        @foreach($familiares as $idx => $fam)
                            <tr class="border-b border-[#f0ebe3] hover:bg-[#fbf8f2] transition {{ $fam['de_baja'] ? 'opacity-60' : '' }}">
                                <td class="py-2.5 px-3.5 font-mono font-extrabold text-[#b3493b]">
                                    <a href="{{ route('rrhh.legajo.consulta', ['legajo' => $fam['legajo'], 'origen' => 'gerencia']) }}"
                                       class="hover:underline" title="Abrir Legajo Digital">
                                        {{ $fam['legajo'] }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3.5 font-bold text-[#191f26]">{{ $fam['empleado'] }}</td>
                                <td class="py-2.5 px-3.5 font-semibold text-[#2c333e]">{{ $fam['familiar'] }}</td>
                                <td class="py-2.5 px-3.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $fam['vinculo'] === 'CONYUGE' ? 'bg-[#faebe8] text-[#b3493b]' : 'bg-[#eef2ff] text-[#3730a3]' }}">
                                        {{ $fam['vinculo'] }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3.5 font-mono text-[#585f69]">{{ $fam['fecha_nacimiento'] }}</td>
                                <td class="py-2.5 px-3.5 text-[#585f69]">{{ $fam['tipo_documento'] }}</td>
                                <td class="py-2.5 px-3.5 font-mono font-semibold text-[#191f26]">{{ $fam['nro_documento'] }}</td>
                                <td class="py-2.5 px-3.5 text-[#585f69]">{{ $fam['sexo'] }}</td>
                                <td class="py-2.5 px-3.5 text-center">
                                    @if($fam['discapacidad'])
                                        <span class="inline-flex items-center justify-center w-4 h-4 rounded bg-[#b3493b] text-white text-[10px] font-bold">✓</span>
                                    @else
                                        <span class="inline-block w-4 h-4 rounded border border-[#c5c0b8] bg-white align-middle"></span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3.5 text-center">
                                    @if($fam['de_baja'])
                                        <span class="inline-flex items-center justify-center w-4 h-4 rounded bg-[#6b7280] text-white text-[10px] font-bold">✓</span>
                                    @else
                                        <span class="inline-block w-4 h-4 rounded border border-[#c5c0b8] bg-white align-middle"></span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3.5 font-semibold text-[#585f69]">{{ $fam['estado_civil'] }}</td>
                            </tr>
                        @endforeach

                        <!-- Franja separadora de grupo familiar por empleado (fiel al agrupamiento de la captura) -->
                        <tr class="bg-[#232b34] text-[#ccd2db]">
                            <td colspan="11" class="py-1.5 px-4 text-[10px] font-bold tracking-wider uppercase flex items-center justify-between">
                                <span>Grupo Familiar Legajo #{{ $legajoNumero }} · {{ count($familiares) }} {{ count($familiares) === 1 ? 'integrante declarado' : 'integrantes declarados' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-10 text-center text-[#707680] font-semibold">
                                No se encontraron vínculos familiares para los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 bg-[#fbf8f2] border-t border-[#ede7df] flex items-center justify-between text-xs">
            <span class="font-bold text-[#585f69]">
                Total familiares listados: <strong class="text-[#191f26]">{{ $totalRegistros }}</strong> en <strong class="text-[#191f26]">{{ count($gruposPorLegajo) }}</strong> legajos
            </span>
            <a href="{{ $rutaSalida }}" class="px-4 py-1.5 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white font-bold transition">
                Salir
            </a>
        </div>
    </div>
@endsection
