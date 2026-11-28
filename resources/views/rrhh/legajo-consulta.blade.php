@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Consulta de Legajo Digital"
        subtitulo="Ficha integral del colaborador · Datos personales, domicilio y encuadre impositivo-laboral"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => $origen === 'gerencia' ? 'Gerencia' : 'Legajo Digital', 'url' => $rutaSalida],
            ['label' => 'Consulta de Legajo Digital'],
        ]"
        :rutaSalida="$rutaSalida"
        etiquetaSalida="Salir" />

    <form method="GET" action="{{ route('rrhh.legajo.consulta') }}" id="legajoFilterForm" class="space-y-4">
        <input type="hidden" name="origen" value="{{ $origen }}">

        <!-- Barra superior: Localidad, Sección, Cargo -->
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 grid grid-cols-1 md:grid-cols-3 gap-3.5">
            <div>
                <label for="selectLocalidad" class="block text-[11px] font-bold text-[#585f69] mb-1">Localidad</label>
                <div class="relative">
                    <select name="localidad" id="selectLocalidad"
                        class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                        <option value="">Todas las localidades</option>
                        @foreach($localidades as $loc)
                            <option value="{{ $loc }}" {{ request('localidad') === $loc ? 'selected' : '' }}>{{ $loc }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                </div>
            </div>

            <div>
                <label for="selectSeccion" class="block text-[11px] font-bold text-[#585f69] mb-1">Sección</label>
                <div class="relative">
                    <select name="seccion" id="selectSeccion"
                        class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                        <option value="">Todas las secciones</option>
                        @foreach($secciones as $sec)
                            <option value="{{ $sec }}" {{ request('seccion') === $sec ? 'selected' : '' }}>{{ $sec }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                </div>
            </div>

            <div>
                <label for="selectCargo" class="block text-[11px] font-bold text-[#585f69] mb-1">Cargo</label>
                <div class="relative">
                    <select name="cargo" id="selectCargo"
                        class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                        <option value="">Todos los cargos</option>
                        @foreach($cargos as $car)
                            <option value="{{ $car }}" {{ request('cargo') === $car ? 'selected' : '' }}>{{ $car }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                </div>
            </div>
        </div>

        <!-- Cuerpo de 4 columnas -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
            <!-- Columna 1: Filtros laterales -->
            <div class="xl:col-span-2">
                <x-rrhh.filter-sidebar :rutaLimpiar="route('rrhh.legajo.consulta', ['origen' => $origen])" />
            </div>

            <!-- Columna 2: Tira vertical de empleados con avatar -->
            <div class="xl:col-span-2 bg-white rounded-2xl border border-[#ede7df] shadow-sm overflow-hidden flex flex-col max-h-[540px]">
                <div class="px-3.5 py-2.5 bg-[#191f26] text-white flex items-center justify-between text-[10px] font-bold uppercase tracking-wider">
                    <span>Nómina</span>
                    <span class="bg-[#b3493b] text-white px-2 py-0.5 rounded-full text-[9px]">{{ count($empleados) }}</span>
                </div>

                <div class="overflow-y-auto divide-y divide-[#f0ebe3] flex-1 p-2 space-y-1" id="listaEmpleadosStrip">
                    @forelse($empleados as $emp)
                        @php
                            $seleccionado = $emp['legajo'] === $empleadoActivo['legajo'];
                        @endphp
                        <button type="button"
                                data-legajo-card="{{ $emp['legajo'] }}"
                                onclick="seleccionarEmpleado({{ $emp['legajo'] }})"
                                class="w-full p-2.5 rounded-xl transition flex flex-col items-center text-center cursor-pointer border {{ $seleccionado ? 'bg-[#faebe8] border-[#f3d6d2]' : 'bg-white border-transparent hover:bg-[#fbf8f2]' }}">
                            <div class="w-11 h-11 rounded-full flex items-center justify-center font-extrabold text-xs mb-1.5 {{ $seleccionado ? 'bg-[#b3493b] text-white' : 'bg-[#f0ebe3] text-[#585f69]' }}"
                                 data-avatar-badge>
                                {{ $emp['iniciales'] }}
                            </div>
                            <span class="text-[10px] font-extrabold text-[#191f26] leading-tight line-clamp-2">
                                {{ $emp['nombre_completo'] }}
                            </span>
                            <span class="text-[10px] font-mono text-[#707680] mt-0.5">#{{ $emp['legajo'] }}</span>
                        </button>
                    @empty
                        <div class="p-6 text-center text-xs text-[#707680] font-medium">
                            No hay legajos que coincidan con los filtros aplicados.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Columna 3: Buscador superior + Banner + 3 Pestañas -->
            <div class="xl:col-span-6 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <!-- Buscador de legajo rápido + selector desplegable + vista grilla -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <div class="flex items-center gap-1.5 shrink-0">
                            <label for="inputLegajoNum" class="text-xs font-bold text-[#585f69]">Legajo</label>
                            <input type="number" id="inputLegajoNum" value="{{ $empleadoActivo['legajo'] }}"
                                   onkeydown="if (event.key === 'Enter') { event.preventDefault(); buscarPorNumeroLegajo(); }"
                                   class="w-24 px-2.5 py-1.5 text-xs font-mono font-bold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            <button type="button" onclick="buscarPorNumeroLegajo()" title="Buscar por número de legajo"
                                    class="p-2 rounded-xl bg-[#faf7f2] hover:bg-[#faebe8] text-[#b3493b] border border-[#ede7df] transition">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>

                        <div class="relative flex-1 min-w-[180px]">
                            <select id="selectEmpleadoRapido"
                                    onchange="seleccionarEmpleado(parseInt(this.value, 10))"
                                    class="w-full px-3 py-1.5 text-xs font-bold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                                @foreach($empleados as $emp)
                                    <option value="{{ $emp['legajo'] }}" {{ $emp['legajo'] === $empleadoActivo['legajo'] ? 'selected' : '' }}>
                                        {{ $emp['nombre_completo'] }}
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                        </div>

                        <button type="button" onclick="toggleModalGrillaNomina(true)" title="Ver listado completo en grilla"
                                class="p-2 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white transition shrink-0">
                            <i data-lucide="grid-3x3" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <!-- Banner del empleado activo -->
                    <div class="bg-[#191f26] text-white rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="text-[10px] uppercase tracking-wider text-[#9ca3af] font-bold">Legajo</span>
                            <span id="bannerLegajoNumero" class="px-2.5 py-0.5 rounded-lg bg-[#b3493b] text-white font-mono text-xs font-extrabold">
                                {{ $empleadoActivo['legajo'] }}
                            </span>
                            <span id="bannerLegajoNombre" class="text-sm font-extrabold tracking-wide">
                                {{ $empleadoActivo['nombre_completo'] }}
                            </span>
                        </div>
                        <span id="bannerLegajoCargo" class="text-[11px] font-semibold text-[#ccd2db]">
                            {{ $empleadoActivo['cargo'] }} · {{ $empleadoActivo['seccion'] }}
                        </span>
                    </div>

                    <!-- Navegación de 3 Pestañas -->
                    <div>
                        <div class="flex flex-wrap gap-1.5 border-b border-[#ede7df] pb-2" role="tablist">
                            <button type="button" data-tab-btn="personales" onclick="activarTabLegajo('personales')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition bg-[#b3493b] text-white shadow-sm">
                                Datos Personales
                            </button>
                            <button type="button" data-tab-btn="geograficos" onclick="activarTabLegajo('geograficos')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-[#faf7f2] text-[#585f69] hover:text-[#191f26] border border-[#ede7df]">
                                Datos Geográficos
                            </button>
                            <button type="button" data-tab-btn="impositivos" onclick="activarTabLegajo('impositivos')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-[#faf7f2] text-[#585f69] hover:text-[#191f26] border border-[#ede7df]">
                                Datos Impositivos
                            </button>
                        </div>

                        <!-- Panel Tab 1: Datos Personales -->
                        <div id="tabPanel-personales" data-tab-panel class="pt-4 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Documento</span>
                                <div class="sm:col-span-8 flex items-center gap-2">
                                    <input type="text" id="fieldTipoDoc" readonly value="{{ $empleadoActivo['tipo_doc'] }}"
                                           class="w-40 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <input type="text" id="fieldNumDoc" readonly value="{{ $empleadoActivo['num_doc'] }}"
                                           class="flex-1 px-3 py-1.5 text-xs font-mono font-bold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Fecha de Nacimiento</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldFechaNac" readonly value="{{ $empleadoActivo['fecha_nacimiento'] }}"
                                           class="w-40 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Sexo</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldSexo" readonly value="{{ $empleadoActivo['sexo'] }}"
                                           class="w-48 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Estado Civil</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldEstadoCivil" readonly value="{{ $empleadoActivo['estado_civil'] }}"
                                           class="w-48 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Estudios Cursados</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldEstudios" readonly value="{{ $empleadoActivo['estudios'] }}"
                                           class="w-48 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>
                        </div>

                        <!-- Panel Tab 2: Datos Geográficos -->
                        <div id="tabPanel-geograficos" data-tab-panel class="hidden pt-4 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Domicilio</span>
                                <div class="sm:col-span-9 grid grid-cols-12 gap-2">
                                    <input type="text" id="fieldDomicilio" readonly value="{{ $empleadoActivo['domicilio'] }}"
                                           class="col-span-12 sm:col-span-6 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <div class="col-span-4 sm:col-span-2">
                                        <input type="text" id="fieldPuerta" readonly value="{{ $empleadoActivo['puerta'] }}" placeholder="Puerta" title="Puerta"
                                               class="w-full px-2 py-1.5 text-xs text-center font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    </div>
                                    <div class="col-span-4 sm:col-span-2">
                                        <input type="text" id="fieldPiso" readonly value="{{ $empleadoActivo['piso'] ?: '—' }}" placeholder="Piso" title="Piso"
                                               class="w-full px-2 py-1.5 text-xs text-center font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    </div>
                                    <div class="col-span-4 sm:col-span-2">
                                        <input type="text" id="fieldDepto" readonly value="{{ $empleadoActivo['depto'] ?: '—' }}" placeholder="Depto" title="Departamento"
                                               class="w-full px-2 py-1.5 text-xs text-center font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Localidad / CP</span>
                                <div class="sm:col-span-9 flex items-center gap-2">
                                    <input type="text" id="fieldLocalidad" readonly value="{{ $empleadoActivo['localidad'] }}"
                                           class="flex-1 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <input type="text" id="fieldCodigoPostal" readonly value="CP {{ $empleadoActivo['codigo_postal'] }}"
                                           class="w-24 px-2.5 py-1.5 text-xs text-center font-mono font-bold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Provincia / País</span>
                                <div class="sm:col-span-9 grid grid-cols-2 gap-2">
                                    <input type="text" id="fieldProvincia" readonly value="{{ $empleadoActivo['provincia'] }}"
                                           class="px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <input type="text" id="fieldPais" readonly value="{{ $empleadoActivo['pais'] }}"
                                           class="px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Teléfono</span>
                                <div class="sm:col-span-9">
                                    <input type="text" id="fieldTelefono" readonly value="{{ $empleadoActivo['telefono'] ?: 'Sin teléfono fijo' }}"
                                           class="w-full sm:w-64 px-3 py-1.5 text-xs font-mono font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Celular</span>
                                <div class="sm:col-span-9 flex items-center gap-2">
                                    <input type="text" id="fieldCodArea" readonly value="{{ $empleadoActivo['cod_area'] }}"
                                           class="w-20 px-2.5 py-1.5 text-xs text-center font-mono font-bold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <input type="text" id="fieldCelular" readonly value="{{ $empleadoActivo['celular'] }}"
                                           class="flex-1 sm:max-w-xs px-3 py-1.5 text-xs font-mono font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-3 text-xs font-bold text-[#585f69]">Mail</span>
                                <div class="sm:col-span-9">
                                    <input type="text" id="fieldMail" readonly value="{{ $empleadoActivo['mail'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>
                        </div>

                        <!-- Panel Tab 3: Datos Impositivos -->
                        <div id="tabPanel-impositivos" data-tab-panel class="hidden pt-4 space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">CUIL</span>
                                <div class="sm:col-span-8 flex flex-wrap items-center gap-3">
                                    <input type="text" id="fieldCuil" readonly value="{{ $empleadoActivo['cuil'] }}"
                                           class="w-44 px-3 py-1.5 text-xs font-mono font-bold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                    <span class="text-xs font-bold text-[#585f69]">Fecha Ingreso:</span>
                                    <input type="text" id="fieldFechaIngreso" readonly value="{{ $empleadoActivo['fecha_ingreso'] }}"
                                           class="w-32 px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Categoría</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldCategoria" readonly value="{{ $empleadoActivo['categoria'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Cargo</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldCargo" readonly value="{{ $empleadoActivo['cargo'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Sección</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldSeccion" readonly value="{{ $empleadoActivo['seccion'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Obra Social</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldObraSocial" readonly value="{{ $empleadoActivo['obra_social'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Sindicato</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldSindicato" readonly value="{{ $empleadoActivo['sindicato'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2">
                                <span class="sm:col-span-4 text-xs font-bold text-[#585f69]">Modalidad Contratación</span>
                                <div class="sm:col-span-8">
                                    <input type="text" id="fieldModalidad" readonly value="{{ $empleadoActivo['modalidad_contratacion'] }}"
                                           class="w-full px-3 py-1.5 text-xs font-semibold bg-[#fbf8f2] border border-[#ede7df] rounded-xl text-[#191f26]">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#f0ebe3] flex items-center justify-between text-[11px] text-[#707680]">
                    <span>Expediente sincronizado con RRHHGandia</span>
                    <span class="font-semibold text-[#2c7a51] flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-[#2c7a51]"></span>
                        Legajo Activo
                    </span>
                </div>
            </div>

            <!-- Columna 4: Foto circular + 10 accesos contextuales + Salir -->
            <div class="xl:col-span-2 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col items-center justify-between gap-4">
                <div class="flex flex-col items-center text-center w-full">
                    <div id="rightPanelAvatar"
                         class="w-28 h-28 rounded-full bg-[#fbf8f2] border-2 border-[#ede7df] flex items-center justify-center text-2xl font-extrabold text-[#b3493b] shadow-inner">
                        {{ $empleadoActivo['iniciales'] }}
                    </div>
                    <span class="text-[11px] font-bold text-[#707680] mt-2">Accesos del Legajo</span>
                </div>

                <!-- Botonera contextual (5 filas x 2 columnas como en la captura) -->
                <div class="grid grid-cols-2 gap-2 w-full">
                    <a id="quickLinkFamilia"
                       href="{{ route('rrhh.situacion-familiar', ['legajo' => $empleadoActivo['legajo'], 'origen' => 'ficha']) }}"
                       title="Situación Familiar"
                       class="p-2.5 rounded-xl bg-[#fff8e6] hover:bg-[#fcefc2] text-[#b47a09] border border-[#fcefc2] flex flex-col items-center gap-1 transition">
                        <i data-lucide="home" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Familia</span>
                    </a>

                    <a id="quickLinkObservaciones"
                       href="{{ route('rrhh.observaciones', ['legajo' => $empleadoActivo['legajo'], 'modo' => $origen === 'gerencia' ? 'consulta' : 'abm', 'origen' => 'ficha']) }}"
                       title="Observaciones del Empleado"
                       class="p-2.5 rounded-xl bg-[#eff6ff] hover:bg-[#dbeafe] text-[#1d4ed8] border border-[#bfdbfe] flex flex-col items-center gap-1 transition">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Observac.</span>
                    </a>

                    <button type="button" title="Control de Reloj (Deshabilitado)" disabled
                            class="p-2.5 rounded-xl bg-[#f6f3ec] text-[#9ca3af] border border-[#ebe5dc] flex flex-col items-center gap-1 opacity-60 cursor-not-allowed">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Reloj</span>
                    </button>

                    <button type="button" title="Evaluación de Desempeño (Deshabilitado)" disabled
                            class="p-2.5 rounded-xl bg-[#f6f3ec] text-[#9ca3af] border border-[#ebe5dc] flex flex-col items-center gap-1 opacity-60 cursor-not-allowed">
                        <i data-lucide="flag" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Desempeño</span>
                    </button>

                    <button type="button" title="Justicia y Legales"
                            onclick="alert('Historial legal sin actuaciones activas para este legajo.')"
                            class="p-2.5 rounded-xl bg-[#eef2ff] hover:bg-[#e0e7ff] text-[#3730a3] border border-[#c7d2fe] flex flex-col items-center gap-1 transition">
                        <i data-lucide="scale" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Justicia</span>
                    </button>

                    <button type="button" title="Ausentismo (Deshabilitado)" disabled
                            class="p-2.5 rounded-xl bg-[#f6f3ec] text-[#9ca3af] border border-[#ebe5dc] flex flex-col items-center gap-1 opacity-60 cursor-not-allowed">
                        <i data-lucide="flag-off" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Ausentismo</span>
                    </button>

                    <button type="button" title="Reconocimientos y Antigüedad"
                            onclick="alert('Antigüedad registrada desde ' + document.getElementById('fieldFechaIngreso').value)"
                            class="p-2.5 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] flex flex-col items-center gap-1 transition">
                        <i data-lucide="award" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Menciones</span>
                    </button>

                    <button type="button" title="Licencias (Deshabilitado)" disabled
                            class="p-2.5 rounded-xl bg-[#f6f3ec] text-[#9ca3af] border border-[#ebe5dc] flex flex-col items-center gap-1 opacity-60 cursor-not-allowed">
                        <i data-lucide="umbrella" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Licencias</span>
                    </button>

                    <button type="button" title="ART y Cobertura Médica (Deshabilitado)" disabled
                            class="p-2.5 rounded-xl bg-[#f6f3ec] text-[#9ca3af] border border-[#ebe5dc] flex flex-col items-center gap-1 opacity-60 cursor-not-allowed">
                        <i data-lucide="shield-plus" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">ART</span>
                    </button>

                    <a href="{{ route('cola-revision.index') }}"
                       title="Centro de Notificaciones Push"
                       class="p-2.5 rounded-xl bg-[#eaf5ef] hover:bg-[#d4f0df] text-[#2c7a51] border border-[#c1ebd4] flex flex-col items-center gap-1 transition">
                        <i data-lucide="megaphone" class="w-4 h-4"></i>
                        <span class="text-[9px] font-bold">Notificac.</span>
                    </a>
                </div>

                <a href="{{ $rutaSalida }}"
                   class="w-full py-2 px-4 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white text-xs font-bold text-center transition">
                    Salir
                </a>
            </div>
        </div>
    </form>

    <!-- Modal de vista en grilla rápida -->
    <div id="modalGrillaNomina" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-xl max-w-4xl w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#191f26] text-white flex items-center justify-between">
                <span class="text-xs font-extrabold uppercase tracking-wider">Vista Rápida de Nómina Filtrada ({{ count($empleados) }})</span>
                <button type="button" onclick="toggleModalGrillaNomina(false)" class="text-gray-400 hover:text-white">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="max-h-[420px] overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#fbf8f2] text-[10px] font-bold uppercase text-[#707680] border-b border-[#ede7df] sticky top-0">
                        <tr>
                            <th class="py-2.5 px-4">Legajo</th>
                            <th class="py-2.5 px-4">Apellido y Nombre</th>
                            <th class="py-2.5 px-4">CUIL</th>
                            <th class="py-2.5 px-4">Cargo / Sección</th>
                            <th class="py-2.5 px-4">Localidad</th>
                            <th class="py-2.5 px-4 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0ebe3]">
                        @foreach($empleados as $emp)
                            <tr class="hover:bg-[#fbf8f2]">
                                <td class="py-2.5 px-4 font-mono font-bold text-[#b3493b]">{{ $emp['legajo'] }}</td>
                                <td class="py-2.5 px-4 font-bold text-[#191f26]">{{ $emp['nombre_completo'] }}</td>
                                <td class="py-2.5 px-4 font-mono text-[#585f69]">{{ $emp['cuil'] }}</td>
                                <td class="py-2.5 px-4 text-[#585f69]">{{ $emp['cargo'] }} · {{ $emp['seccion'] }}</td>
                                <td class="py-2.5 px-4 text-[#585f69]">{{ $emp['localidad'] }}</td>
                                <td class="py-2.5 px-4 text-right">
                                    <button type="button"
                                            onclick="seleccionarEmpleado({{ $emp['legajo'] }}); toggleModalGrillaNomina(false);"
                                            class="px-3 py-1 rounded-full border border-[#c5c0b8] hover:bg-[#191f26] hover:text-white text-[11px] font-bold transition">
                                        Ver ficha
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const EMPLEADOS_DATA = @json($empleados);
        const RUTA_FAMILIA_BASE = @json(route('rrhh.situacion-familiar'));
        const RUTA_OBS_BASE = @json(route('rrhh.observaciones'));
        const MODO_OBS_DEFAULT = @json($origen === 'gerencia' ? 'consulta' : 'abm');

        function activarTabLegajo(nombreTab) {
            document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
                panel.classList.add('hidden');
            });
            const activo = document.getElementById('tabPanel-' + nombreTab);
            if (activo) {
                activo.classList.remove('hidden');
            }

            document.querySelectorAll('[data-tab-btn]').forEach((btn) => {
                const esActual = btn.getAttribute('data-tab-btn') === nombreTab;
                btn.className = esActual
                    ? 'px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition bg-[#b3493b] text-white shadow-sm'
                    : 'px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-[#faf7f2] text-[#585f69] hover:text-[#191f26] border border-[#ede7df]';
            });
        }

        function seleccionarEmpleado(legajoNum) {
            const emp = EMPLEADOS_DATA.find((item) => item.legajo === Number(legajoNum));
            if (!emp) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            document.getElementById('inputLegajoNum').value = emp.legajo;
            document.getElementById('selectEmpleadoRapido').value = String(emp.legajo);
            document.getElementById('bannerLegajoNumero').textContent = emp.legajo;
            document.getElementById('bannerLegajoNombre').textContent = emp.nombre_completo;
            document.getElementById('bannerLegajoCargo').textContent = emp.cargo + ' · ' + emp.seccion;
            document.getElementById('rightPanelAvatar').textContent = emp.iniciales;

            setVal('fieldTipoDoc', emp.tipo_doc);
            setVal('fieldNumDoc', emp.num_doc);
            setVal('fieldFechaNac', emp.fecha_nacimiento);
            setVal('fieldSexo', emp.sexo);
            setVal('fieldEstadoCivil', emp.estado_civil);
            setVal('fieldEstudios', emp.estudios);

            setVal('fieldDomicilio', emp.domicilio);
            setVal('fieldPuerta', emp.puerta);
            setVal('fieldPiso', emp.piso || '—');
            setVal('fieldDepto', emp.depto || '—');
            setVal('fieldLocalidad', emp.localidad);
            setVal('fieldCodigoPostal', 'CP ' + emp.codigo_postal);
            setVal('fieldProvincia', emp.provincia);
            setVal('fieldPais', emp.pais);
            setVal('fieldTelefono', emp.telefono || 'Sin teléfono fijo');
            setVal('fieldCodArea', emp.cod_area);
            setVal('fieldCelular', emp.celular);
            setVal('fieldMail', emp.mail);

            setVal('fieldCuil', emp.cuil);
            setVal('fieldFechaIngreso', emp.fecha_ingreso);
            setVal('fieldCategoria', emp.categoria);
            setVal('fieldCargo', emp.cargo);
            setVal('fieldSeccion', emp.seccion);
            setVal('fieldObraSocial', emp.obra_social);
            setVal('fieldSindicato', emp.sindicato);
            setVal('fieldModalidad', emp.modalidad_contratacion);

            document.getElementById('quickLinkFamilia').href = RUTA_FAMILIA_BASE + '?legajo=' + emp.legajo + '&origen=ficha';
            document.getElementById('quickLinkObservaciones').href = RUTA_OBS_BASE + '?legajo=' + emp.legajo + '&modo=' + MODO_OBS_DEFAULT + '&origen=ficha';

            document.querySelectorAll('[data-legajo-card]').forEach((card) => {
                const activo = Number(card.getAttribute('data-legajo-card')) === emp.legajo;
                card.className = 'w-full p-2.5 rounded-xl transition flex flex-col items-center text-center cursor-pointer border ' +
                    (activo ? 'bg-[#faebe8] border-[#f3d6d2]' : 'bg-white border-transparent hover:bg-[#fbf8f2]');
                const badge = card.querySelector('[data-avatar-badge]');
                if (badge) {
                    badge.className = 'w-11 h-11 rounded-full flex items-center justify-center font-extrabold text-xs mb-1.5 ' +
                        (activo ? 'bg-[#b3493b] text-white' : 'bg-[#f0ebe3] text-[#585f69]');
                }
            });

            const url = new URL(window.location.href);
            url.searchParams.set('legajo', String(emp.legajo));
            window.history.replaceState({}, '', url);
        }

        function buscarPorNumeroLegajo() {
            const val = parseInt(document.getElementById('inputLegajoNum').value, 10);
            if (!val) return;
            const existe = EMPLEADOS_DATA.find((item) => item.legajo === val);
            if (existe) {
                seleccionarEmpleado(val);
            } else {
                alert('No se encontró el legajo #' + val + ' dentro de la nómina filtrada actual.');
            }
        }

        function toggleModalGrillaNomina(mostrar) {
            const modal = document.getElementById('modalGrillaNomina');
            if (!modal) return;
            modal.classList.toggle('hidden', !mostrar);
        }
    </script>
@endsection
