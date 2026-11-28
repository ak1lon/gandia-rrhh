@extends('layouts.app')

@section('content')
    @php
        $esConsolidados = $variante === 'consolidados';
        $tituloPagina = $esConsolidados
            ? 'Consulta de Postulantes Consolidados'
            : 'Consulta de Postulantes Valorados';
        $leyendaPie = $esConsolidados
            ? 'En tabla solo se muestran los Postulantes Consolidados (Valoración entre 3 y 5)'
            : 'En tabla solo se muestran los Postulantes Valorados';
        $etiquetaTotal = $esConsolidados ? 'TOTAL CONSOLIDADOS' : 'TOTAL VALORADOS';
        $postulanteInicial = $postulantes[0] ?? null;
    @endphp

    <x-rrhh.page-header
        :titulo="$tituloPagina"
        subtitulo="Evaluación de candidatos postulados, documentación adjunta y calificación por estrellas"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => $origen === 'tablero' ? 'Tablero Postulaciones' : 'Gerencia', 'url' => $rutaSalida],
            ['label' => $tituloPagina],
        ]"
        :rutaSalida="$rutaSalida"
        etiquetaSalida="Salir">
        <x-slot:acciones>
            <!-- Conmutador rápido entre ambas vistas hermanas -->
            <div class="inline-flex rounded-xl bg-[#faf7f2] p-1 border border-[#ede7df]">
                <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'consolidados', 'origen' => $origen]) }}"
                   class="px-3 py-1 rounded-lg text-xs font-bold transition {{ $esConsolidados ? 'bg-[#b3493b] text-white shadow-xs' : 'text-[#585f69] hover:text-[#191f26]' }}">
                    Consolidados
                </a>
                <a href="{{ route('rrhh.postulaciones.listado', ['tipo' => 'valorados', 'origen' => $origen]) }}"
                   class="px-3 py-1 rounded-lg text-xs font-bold transition {{ !$esConsolidados ? 'bg-[#b3493b] text-white shadow-xs' : 'text-[#585f69] hover:text-[#191f26]' }}">
                    Valorados
                </a>
            </div>
        </x-slot:acciones>
    </x-rrhh.page-header>

    <form method="GET" action="{{ route('rrhh.postulaciones.listado', ['tipo' => $variante]) }}" class="space-y-4">
        <input type="hidden" name="origen" value="{{ $origen }}">

        <!-- Barra superior: Tipo de Postulación, Localidad, Sucursal + Acciones Video/PDF -->
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col lg:flex-row lg:items-end justify-between gap-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <div>
                    <label class="block text-[11px] font-bold text-[#585f69] mb-1">Tipo de Postulación</label>
                    <div class="relative">
                        <select name="tipo_postulacion"
                                class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                            <option value="">Todos los puestos</option>
                            @foreach($tiposPostulacion as $tp)
                                <option value="{{ $tp }}" {{ request('tipo_postulacion') === $tp ? 'selected' : '' }}>{{ $tp }}</option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                    </div>
                </div>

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

            <!-- Botonera derecha superior (Video, PDF, Ficha interna, Origen Web) -->
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="accionPostulante('video')" title="Reproducir video de presentación"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#faf7f2] hover:bg-[#f0ebe3] text-[#191f26] border border-[#ede7df] text-xs font-bold transition">
                    <i data-lucide="video" class="w-4 h-4 text-[#585f69]"></i>
                    <span>Video</span>
                </button>
                <button type="button" onclick="accionPostulante('cv')" title="Descargar / Visualizar CV en PDF"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] text-xs font-bold transition">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    <span>PDF</span>
                </button>
                <button type="button" onclick="accionPostulante('cidi')" title="Estado de inscripción CIDI / Plan"
                        class="p-2 rounded-xl bg-[#eaf5ef] hover:bg-[#d4f0df] text-[#2c7a51] border border-[#c1ebd4] transition">
                    <i data-lucide="user-cog" class="w-4 h-4"></i>
                </button>
                <button type="button" onclick="accionPostulante('web')" title="Ver postulación original web"
                        class="p-2 rounded-xl bg-[#fff8e6] hover:bg-[#fcefc2] text-[#b47a09] border border-[#fcefc2] transition">
                    <i data-lucide="globe" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Cuerpo de 3 columnas: Filtros laterales + Grilla + Panel Foto/Detalle -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
            <div class="xl:col-span-2">
                <x-rrhh.filter-sidebar
                    :mostrarEdad="true"
                    :mostrarConvocatoria="true"
                    :rutaLimpiar="route('rrhh.postulaciones.listado', ['tipo' => $variante, 'origen' => $origen])" />
            </div>

            <!-- Tabla central -->
            <div class="xl:col-span-8 bg-white rounded-2xl border border-[#ede7df] shadow-sm overflow-hidden flex flex-col justify-between">
                <div class="overflow-x-auto max-h-[480px] overflow-y-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="sticky top-0 bg-[#191f26] text-white text-[10px] font-bold uppercase tracking-wider z-10">
                            <tr>
                                <th class="py-3 px-3.5">Postulante</th>
                                <th class="py-3 px-3.5">Apellido</th>
                                <th class="py-3 px-3.5">Nombre</th>
                                <th class="py-3 px-3.5">Valoración</th>
                                <th class="py-3 px-3.5 text-center">Consolidado</th>
                                <th class="py-3 px-3.5">Prov. / Celular</th>
                                <th class="py-3 px-3.5">Convocatoria</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f0ebe3]">
                            @forelse($postulantes as $idx => $post)
                                @php
                                    $activo = $idx === 0;
                                    $estrellas = str_repeat('★', (int) $post['valoracion']) . str_repeat('☆', 5 - (int) $post['valoracion']);
                                @endphp
                                <tr data-postulante-row="{{ $post['codigo'] }}"
                                    onclick="seleccionarPostulante('{{ $post['codigo'] }}')"
                                    class="cursor-pointer transition select-none {{ $activo ? 'bg-[#faebe8]' : 'hover:bg-[#fbf8f2]' }}">
                                    <td class="py-2.5 px-3.5 font-mono font-extrabold text-[#191f26] bg-[#faf7f2]/70 border-r border-[#f0ebe3]">
                                        {{ $post['dni'] }}
                                        <span class="block text-[10px] font-sans font-medium text-[#707680]">{{ $post['tipo_postulacion'] }}</span>
                                    </td>
                                    <td class="py-2.5 px-3.5 font-bold text-[#191f26]">{{ $post['apellido'] }}</td>
                                    <td class="py-2.5 px-3.5 font-semibold text-[#2c333e]">{{ $post['nombre'] }}</td>
                                    <td class="py-2.5 px-3.5">
                                        <span class="text-[#d97706] font-bold tracking-tight text-sm">{{ $estrellas }}</span>
                                    </td>
                                    <td class="py-2.5 px-3.5 text-center">
                                        @if($post['consolidado'])
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#eaf5ef] text-[#2c7a51] border border-[#c1ebd4]">Sí</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#f3f4f6] text-[#6b7280] border border-[#e5e7eb]">No</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3.5">
                                        <span class="font-semibold text-[#191f26] block">{{ $post['provincia'] }}</span>
                                        <span class="font-mono text-[11px] text-[#707680]">{{ $post['celular'] }}</span>
                                    </td>
                                    <td class="py-2.5 px-3.5">
                                        <span class="px-2 py-0.5 rounded-md bg-[#fbf8f2] border border-[#ede7df] text-[10px] font-bold text-[#585f69]">
                                            {{ $post['convocatoria'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-[#707680] font-semibold">
                                        No hay postulantes que coincidan con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pie de tabla con totalizador y nota de alcance -->
                <div class="border-t border-[#ede7df]">
                    <div class="px-4 py-2.5 bg-[#faf7f2] flex items-center justify-between text-xs font-extrabold text-[#191f26]">
                        <span>{{ $etiquetaTotal }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#191f26] text-white font-mono">{{ count($postulantes) }}</span>
                    </div>
                    <div class="px-4 py-2.5 bg-white border-t border-[#f0ebe3] flex items-center gap-2 text-[11px] text-[#585f69] font-medium">
                        <i data-lucide="info" class="w-4 h-4 text-[#b3493b] shrink-0"></i>
                        <span>{{ $leyendaPie }}</span>
                    </div>
                </div>
            </div>

            <!-- Panel derecho: Foto / Ficha rápida del postulante seleccionado -->
            <div class="xl:col-span-2 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 flex flex-col justify-between gap-4">
                <div class="space-y-3 text-center">
                    <div class="w-full aspect-square max-w-[160px] mx-auto rounded-2xl bg-[#fbf8f2] border border-[#ede7df] flex flex-col items-center justify-center p-3">
                        <div id="postAvatarInitials" class="w-16 h-16 rounded-full bg-[#faebe8] text-[#b3493b] flex items-center justify-center text-xl font-extrabold mb-1.5">
                            {{ $postulanteInicial ? substr($postulanteInicial['nombre'], 0, 1) . substr($postulanteInicial['apellido'], 0, 1) : '—' }}
                        </div>
                        <span id="postPreviewNombre" class="text-xs font-extrabold text-[#191f26] leading-tight">
                            {{ $postulanteInicial ? $postulanteInicial['apellido'] . ', ' . $postulanteInicial['nombre'] : 'Sin selección' }}
                        </span>
                        <span id="postPreviewEdadEstudios" class="text-[10px] font-medium text-[#707680] mt-0.5">
                            {{ $postulanteInicial ? $postulanteInicial['edad'] . ' años · ' . $postulanteInicial['estudios'] : '' }}
                        </span>
                    </div>

                    @if($postulanteInicial)
                        <div class="text-left space-y-2 pt-2 border-t border-[#f0ebe3] text-[11px]">
                            <div>
                                <span class="text-[#707680] block font-semibold">Sucursal objetivo</span>
                                <span id="postPreviewSucursal" class="font-bold text-[#191f26]">{{ $postulanteInicial['sucursal'] }}</span>
                            </div>
                            <div>
                                <span class="text-[#707680] block font-semibold">Contacto</span>
                                <span id="postPreviewMail" class="font-semibold text-[#585f69] break-all block">{{ $postulanteInicial['mail'] }}</span>
                            </div>
                            <div class="flex flex-wrap gap-1 pt-1" id="postPreviewBadges">
                                <span id="badgeVideo" class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $postulanteInicial['tiene_video'] ? 'bg-[#eaf5ef] text-[#2c7a51]' : 'bg-[#f3f4f6] text-[#9ca3af]' }}">
                                    Video: {{ $postulanteInicial['tiene_video'] ? 'Sí' : 'No' }}
                                </span>
                                <span id="badgeCv" class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $postulanteInicial['tiene_cv'] ? 'bg-[#eaf5ef] text-[#2c7a51]' : 'bg-[#f3f4f6] text-[#9ca3af]' }}">
                                    CV: {{ $postulanteInicial['tiene_cv'] ? 'Sí' : 'No' }}
                                </span>
                                <span id="badgeCidi" class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $postulanteInicial['inscripto_cidi'] ? 'bg-[#eef2ff] text-[#3730a3]' : 'bg-[#f3f4f6] text-[#9ca3af]' }}">
                                    CIDI: {{ $postulanteInicial['inscripto_cidi'] ? 'Sí' : 'No' }}
                                </span>
                            </div>
                        </div>
                    @endif
                </div>

                <a href="{{ $rutaSalida }}"
                   class="w-full py-2 px-4 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white text-xs font-bold text-center transition">
                    Salir
                </a>
            </div>
        </div>
    </form>

    <script>
        const POSTULANTES_LIST = @json($postulantes);
        let codigoPostulanteActivo = POSTULANTES_LIST.length > 0 ? POSTULANTES_LIST[0].codigo : null;

        function seleccionarPostulante(codigo) {
            const p = POSTULANTES_LIST.find((item) => item.codigo === codigo);
            if (!p) return;
            codigoPostulanteActivo = codigo;

            document.querySelectorAll('[data-postulante-row]').forEach((tr) => {
                const esActual = tr.getAttribute('data-postulante-row') === codigo;
                tr.className = 'cursor-pointer transition select-none ' + (esActual ? 'bg-[#faebe8]' : 'hover:bg-[#fbf8f2]');
            });

            document.getElementById('postAvatarInitials').textContent = p.nombre.charAt(0) + p.apellido.charAt(0);
            document.getElementById('postPreviewNombre').textContent = p.apellido + ', ' + p.nombre;
            document.getElementById('postPreviewEdadEstudios').textContent = p.edad + ' años · ' + p.estudios;

            const elSuc = document.getElementById('postPreviewSucursal');
            const elMail = document.getElementById('postPreviewMail');
            if (elSuc) elSuc.textContent = p.sucursal;
            if (elMail) elMail.textContent = p.mail;

            const setBadge = (id, label, ok, activeClass) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = label + ': ' + (ok ? 'Sí' : 'No');
                el.className = 'px-2 py-0.5 rounded-md text-[10px] font-bold ' + (ok ? activeClass : 'bg-[#f3f4f6] text-[#9ca3af]');
            };

            setBadge('badgeVideo', 'Video', p.tiene_video, 'bg-[#eaf5ef] text-[#2c7a51]');
            setBadge('badgeCv', 'CV', p.tiene_cv, 'bg-[#eaf5ef] text-[#2c7a51]');
            setBadge('badgeCidi', 'CIDI', p.inscripto_cidi, 'bg-[#eef2ff] text-[#3730a3]');
        }

        function accionPostulante(tipo) {
            const p = POSTULANTES_LIST.find((item) => item.codigo === codigoPostulanteActivo);
            if (!p) {
                alert('Selecciona primero un postulante en la tabla.');
                return;
            }
            if (tipo === 'video') {
                alert(p.tiene_video
                    ? 'Vista previa de video presentación de ' + p.apellido + ', ' + p.nombre + ' (Dato dummy).'
                    : 'El postulante seleccionado no adjuntó video de presentación.');
            } else if (tipo === 'cv') {
                alert(p.tiene_cv
                    ? 'Abriendo CV PDF de ' + p.apellido + ', ' + p.nombre + ' (DNI ' + p.dni + ').'
                    : 'El postulante seleccionado no posee CV cargado.');
            } else if (tipo === 'cidi') {
                alert('Estado programas de empleo — CIDI: ' + (p.inscripto_cidi ? 'Inscripto' : 'No') + ' · Plan: ' + (p.inscripto_plan ? 'Inscripto' : 'No'));
            } else {
                alert('Postulación ingresada el ' + p.fecha_postulacion + ' vía ' + p.convocatoria + '.');
            }
        }
    </script>
@endsection
