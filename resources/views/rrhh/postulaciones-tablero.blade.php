@extends('layouts.app')

@section('content')
    @php
        $acumuladoGrados = -90.0;
        $segmentosTorta = [];
        $cx = 110;
        $cy = 110;
        $radio = 86;

        foreach ($fuentes as $f) {
            $angulo = ($f['porcentaje'] / 100) * 360.0;
            $inicioRad = deg2rad($acumuladoGrados);
            $finRad = deg2rad($acumuladoGrados + $angulo);

            $x1 = $cx + $radio * cos($inicioRad);
            $y1 = $cy + $radio * sin($inicioRad);
            $x2 = $cx + $radio * cos($finRad);
            $y2 = $cy + $radio * sin($finRad);
            $largeArc = $angulo > 180 ? 1 : 0;

            $segmentosTorta[] = [
                'nombre' => $f['nombre'],
                'cantidad' => $f['cantidad'],
                'porcentaje' => $f['porcentaje'],
                'color' => $f['color'],
                'path' => sprintf(
                    'M %s %s L %.2f %.2f A %s %s 0 %d 1 %.2f %.2f Z',
                    $cx,
                    $cy,
                    $x1,
                    $y1,
                    $radio,
                    $radio,
                    $largeArc,
                    $x2,
                    $y2
                ),
            ];
            $acumuladoGrados += $angulo;
        }

        $gauges = [
            ['titulo' => '% Aptos con Video', 'valor' => (int) $kpis['pct_video']],
            ['titulo' => '% Aptos con CV', 'valor' => (int) $kpis['pct_cv']],
            ['titulo' => '% Aptos Inscriptos en CIDI', 'valor' => (int) $kpis['pct_cidi']],
            ['titulo' => '% Aptos Inscriptos en Plan', 'valor' => (int) $kpis['pct_plan']],
        ];
    @endphp

    <x-rrhh.page-header
        titulo="Tablero de Control Postulaciones"
        subtitulo="Indicadores de captación, aptitud, valoración por estrellas y canales de convocatoria"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => $origen === 'escritorio' ? 'Postulaciones' : 'Gerencia', 'url' => $rutaSalida],
            ['label' => 'Tablero de Control Postulaciones'],
        ]"
        :rutaSalida="$rutaSalida"
        etiquetaSalida="Salir">
        <x-slot:acciones>
            <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'consolidados', 'origen' => 'tablero']) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] text-xs font-bold transition">
                <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                <span>Ver Consolidados</span>
            </a>
            <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'valorados', 'origen' => 'tablero']) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#fff8e6] hover:bg-[#fcefc2] text-[#b47a09] border border-[#fcefc2] text-xs font-bold transition">
                <i data-lucide="star" class="w-3.5 h-3.5"></i>
                <span>Ver Valorados</span>
            </a>
        </x-slot:acciones>
    </x-rrhh.page-header>

    <form method="GET" action="{{ route('rrhh.postulaciones.tablero') }}" class="space-y-4">
        <input type="hidden" name="origen" value="{{ $origen }}">

        <!-- Filtros superiores: Localidad y Sucursal -->
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] font-bold text-[#585f69] mb-1">Localidad</label>
                <div class="relative">
                    <select name="localidad"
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
                <label class="block text-[11px] font-bold text-[#585f69] mb-1">Sucursal</label>
                <div class="relative">
                    <select name="sucursal"
                            class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                        <option value="">Todas las sucursales</option>
                        @foreach($sucursales as $suc)
                            <option value="{{ $suc }}" {{ request('sucursal') === $suc ? 'selected' : '' }}>{{ $suc }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
            <!-- Sidebar de filtros (Edad, Sexo, Estudios, Convocatoria) -->
            <div class="xl:col-span-2">
                <x-rrhh.filter-sidebar
                    :mostrarEdad="true"
                    :mostrarConvocatoria="true"
                    :rutaLimpiar="route('rrhh.postulaciones.tablero', ['origen' => $origen])" />
            </div>

            <!-- Tarjeta Gráfico de Torta: Contactos por Fuente -->
            <div class="xl:col-span-4 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-[#f0ebe3]">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#191f26]">Postulantes Consolidados</h2>
                            <p class="text-[11px] text-[#707680] font-medium">Contactos por Fuente</p>
                        </div>
                        <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'consolidados', 'origen' => 'tablero']) }}"
                           title="Abrir listado de consolidados"
                           class="p-2 rounded-xl bg-[#faf7f2] hover:bg-[#faebe8] text-[#b3493b] border border-[#ede7df] transition">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>

                    <div class="my-5 flex justify-center">
                        <svg viewBox="0 0 220 220" class="w-52 h-52 drop-shadow-xs">
                            @foreach($segmentosTorta as $seg)
                                <path d="{{ $seg['path'] }}" fill="{{ $seg['color'] }}" stroke="#ffffff" stroke-width="2">
                                    <title>{{ $seg['nombre'] }}: {{ $seg['cantidad'] }} ({{ $seg['porcentaje'] }}%)</title>
                                </path>
                            @endforeach
                            <circle cx="110" cy="110" r="38" fill="#ffffff" />
                            <text x="110" y="106" text-anchor="middle" class="fill-[#191f26] font-extrabold text-[15px]">213</text>
                            <text x="110" y="121" text-anchor="middle" class="fill-[#707680] font-semibold text-[9px]">CONSOLIDADOS</text>
                        </svg>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-[#f0ebe3]">
                        @foreach($fuentes as $f)
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-sm shrink-0" style="background-color: {{ $f['color'] }}"></span>
                                    <span class="font-semibold text-[#2c333e]">{{ $f['nombre'] }}</span>
                                </div>
                                <div class="font-mono text-[11px]">
                                    <span class="font-bold text-[#191f26]">{{ $f['cantidad'] }}</span>
                                    <span class="text-[#707680]">({{ $f['porcentaje'] }}%)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-[#f0ebe3] flex items-center gap-2 text-[11px] text-[#707680] font-medium">
                    <i data-lucide="info" class="w-4 h-4 text-[#b3493b] shrink-0"></i>
                    <span>Los filtros no aplican en el Gráfico.</span>
                </div>
            </div>

            <!-- Bloque Derecho: KPIs y Velocímetros -->
            <div class="xl:col-span-6 flex flex-col justify-between gap-4">
                <!-- Fila 1 y 2 de KPIs (3 columnas x 2 filas) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <!-- Total Postulantes -->
                    <div class="relative overflow-hidden bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between min-h-[126px]">
                        <span class="text-[11px] font-bold text-[#585f69]">Cantidad Total de Postulantes</span>
                        <div class="my-2">
                            <span class="text-3xl font-extrabold text-[#191f26] tracking-tight">
                                {{ number_format($kpis['total_postulantes'], 0, ',', '.') }}
                            </span>
                        </div>
                        <span class="text-[10px] font-semibold text-[#707680] relative z-10">Incluye Postulantes APTOS / NO APTOS</span>
                        <svg viewBox="0 0 200 40" preserveAspectRatio="none" class="absolute bottom-0 left-0 w-full h-9 opacity-15 pointer-events-none">
                            <polygon points="0,8 120,35 200,15 200,40 0,40" fill="#b3493b" />
                        </svg>
                    </div>

                    <!-- Inscriptos APTOS -->
                    <div class="relative overflow-hidden bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between min-h-[126px]">
                        <span class="text-[11px] font-bold text-[#585f69]">Postulantes Inscriptos APTOS</span>
                        <div class="my-2">
                            <span class="text-3xl font-extrabold text-[#2c7a51] tracking-tight">
                                {{ number_format($kpis['inscriptos_aptos'], 0, ',', '.') }}
                            </span>
                        </div>
                        <span class="text-[10px] font-bold text-[#2c7a51] relative z-10">Habilitados para preselección</span>
                        <svg viewBox="0 0 200 40" preserveAspectRatio="none" class="absolute bottom-0 left-0 w-full h-9 opacity-15 pointer-events-none">
                            <polygon points="0,25 85,5 200,28 200,40 0,40" fill="#2c7a51" />
                        </svg>
                    </div>

                    <!-- Valorados Altos (3-5 estrellas) -->
                    <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'valorados', 'origen' => 'tablero']) }}"
                       class="bg-white rounded-2xl border border-[#ede7df] hover:border-[#2c7a51] shadow-sm p-4 flex flex-col justify-between min-h-[126px] transition">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-[#585f69]">Postulantes Valorados</span>
                            <span class="text-[11px] text-[#d97706] tracking-tighter">★★★ a ★★★★★</span>
                        </div>
                        <div class="my-2 flex items-center justify-between">
                            <span class="text-3xl font-extrabold text-[#2c7a51] tracking-tight">{{ $kpis['valorados_altos'] }}</span>
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-[#eaf5ef] text-[#2c7a51]">
                                <i data-lucide="trending-up" class="w-4 h-4"></i>
                            </span>
                        </div>
                        <span class="text-[10px] font-semibold text-[#707680]">Calificación favorable</span>
                    </a>

                    <!-- Consolidados -->
                    <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'consolidados', 'origen' => 'tablero']) }}"
                       class="relative overflow-hidden bg-white rounded-2xl border border-[#ede7df] hover:border-[#3730a3] shadow-sm p-4 flex flex-col justify-between min-h-[126px] transition">
                        <span class="text-[11px] font-bold text-[#585f69]">Postulantes Consolidados</span>
                        <div class="my-2">
                            <span class="text-3xl font-extrabold text-[#3730a3] tracking-tight">{{ $kpis['consolidados'] }}</span>
                        </div>
                        <span class="text-[10px] font-bold text-[#3730a3] relative z-10">Valoración entre 3 y 5 ★</span>
                        <svg viewBox="0 0 200 40" preserveAspectRatio="none" class="absolute bottom-0 left-0 w-full h-9 opacity-15 pointer-events-none">
                            <polygon points="0,30 95,8 200,34 200,40 0,40" fill="#3730a3" />
                        </svg>
                    </a>

                    <!-- Inscriptos NO APTOS -->
                    <div class="relative overflow-hidden bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between min-h-[126px]">
                        <span class="text-[11px] font-bold text-[#585f69]">Postulantes Inscriptos NO APTOS</span>
                        <div class="my-2">
                            <span class="text-3xl font-extrabold text-[#b3493b] tracking-tight">
                                {{ number_format($kpis['inscriptos_no_aptos'], 0, ',', '.') }}
                            </span>
                        </div>
                        <span class="text-[10px] font-semibold text-[#b3493b] relative z-10">Requisitos incompletos</span>
                        <svg viewBox="0 0 200 40" preserveAspectRatio="none" class="absolute bottom-0 left-0 w-full h-9 opacity-15 pointer-events-none">
                            <polygon points="0,35 55,6 105,36 200,24 200,40 0,40" fill="#b3493b" />
                        </svg>
                    </div>

                    <!-- Valorados Bajos (1-2 estrellas) -->
                    <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between min-h-[126px]">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-[#585f69]">Postulantes Valorados</span>
                            <span class="text-[11px] text-[#d97706] tracking-tighter">★☆☆ a ★★☆</span>
                        </div>
                        <div class="my-2 flex items-center justify-between">
                            <span class="text-3xl font-extrabold text-[#b3493b] tracking-tight">{{ $kpis['valorados_bajos'] }}</span>
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-[#faebe8] text-[#b3493b]">
                                <i data-lucide="trending-down" class="w-4 h-4"></i>
                            </span>
                        </div>
                        <span class="text-[10px] font-semibold text-[#707680]">Valoración inicial baja</span>
                    </div>
                </div>

                <!-- Fila Inferior: 4 Velocímetros (Gauges) + Tarjeta 5 Estrellas -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 flex-1">
                    <div class="lg:col-span-9 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 grid grid-cols-2 sm:grid-cols-4 gap-3 items-center">
                        @foreach($gauges as $g)
                            @php
                                $pct = max(0, min(100, $g['valor']));
                                $anguloAguja = -90 + ($pct * 1.8);
                            @endphp
                            <div class="flex flex-col items-center text-center">
                                <span class="text-[10px] font-bold text-[#585f69] leading-tight min-h-[26px] flex items-center">
                                    {{ $g['titulo'] }}
                                </span>
                                <svg viewBox="0 0 120 78" class="w-28 h-20 mt-1">
                                    <!-- Arco base semicircular -->
                                    <path d="M 16 62 A 44 44 0 0 1 104 62" fill="none" stroke="#f0ebe3" stroke-width="10" stroke-linecap="round" />
                                    <!-- Arco progreso -->
                                    <path d="M 16 62 A 44 44 0 0 1 104 62" fill="none" stroke="#b3493b" stroke-width="10" stroke-linecap="round"
                                          pathLength="100" stroke-dasharray="{{ $pct }} 100" />
                                    <!-- Aguja -->
                                    <g transform="rotate({{ $anguloAguja }} 60 62)">
                                        <line x1="60" y1="62" x2="60" y2="24" stroke="#191f26" stroke-width="2.5" stroke-linecap="round" />
                                        <circle cx="60" cy="62" r="4.5" fill="#191f26" />
                                    </g>
                                    <text x="16" y="75" text-anchor="middle" class="fill-[#707680] text-[8px] font-bold">0</text>
                                    <text x="60" y="75" text-anchor="middle" class="fill-[#191f26] text-[11px] font-extrabold">{{ $pct }}%</text>
                                    <text x="104" y="75" text-anchor="middle" class="fill-[#707680] text-[8px] font-bold">100</text>
                                </svg>
                            </div>
                        @endforeach
                    </div>

                    <!-- Máxima Valoración 5 Estrellas -->
                    <div class="lg:col-span-3 bg-[#191f26] text-white rounded-2xl shadow-sm p-4 flex flex-col items-center justify-between text-center">
                        <div class="text-[#f59e0b] text-sm tracking-widest font-bold" aria-label="5 estrellas">
                            ★★★★★
                        </div>
                        <div class="my-1">
                            <span class="text-4xl font-extrabold text-[#4ade80]">{{ $kpis['maxima_valoracion'] }}</span>
                        </div>
                        <span class="text-[10px] font-semibold text-[#ccd2db] leading-snug">
                            Cantidad Postulantes con máxima Valoración
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
