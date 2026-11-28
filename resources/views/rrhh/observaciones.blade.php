@extends('layouts.app')

@section('content')
    @php
        $esAbm = $modo === 'abm';
        $tituloVista = $esAbm
            ? 'Actualización de Observaciones por Legajo/Motivo'
            : 'Consulta de Observaciones del Personal';
        $subtituloVista = $esAbm
            ? 'Registro, edición y seguimiento de novedades disciplinarias, operativas y administrativas'
            : 'Vista gerencial de solo lectura del historial de observaciones registradas en RRHHGandia';
    @endphp

    <x-rrhh.page-header
        :titulo="$tituloVista"
        :subtitulo="$subtituloVista"
        :migas="[
            ['label' => 'Escritorio RR.HH', 'url' => route('rrhh.escritorio')],
            ['label' => $esAbm ? 'Legajo Digital' : 'Gerencia', 'url' => $rutaSalida],
            ['label' => $esAbm ? 'Actualización de Observaciones' : 'Consulta de Observaciones'],
        ]"
        :rutaSalida="$rutaSalida"
        etiquetaSalida="Salir" />

    <div id="obsFeedbackToast" class="hidden mb-4 bg-[#eaf5ef] text-[#2c7a51] border border-[#c1ebd4] px-4 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            <span id="obsFeedbackText"></span>
        </div>
        <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-[#2c7a51] hover:opacity-75">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    <div class="space-y-4">
        <!-- Grilla superior + barra de herramientas -->
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm overflow-hidden">
            <div class="p-3.5 bg-[#fbf8f2] border-b border-[#ede7df] flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[240px]">
                    <div class="relative flex-1 max-w-xs">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-gray-400 absolute left-3 top-2.5 pointer-events-none"></i>
                        <input type="text" id="filtroTextoObs" oninput="renderTablaObservaciones()"
                               placeholder="Filtrar por legajo, apellido o motivo..."
                               class="w-full pl-8 pr-3 py-1.5 text-xs font-medium bg-white border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                    </div>

                    <select id="filtroMotivoTabla" onchange="renderTablaObservaciones()"
                            class="px-3 py-1.5 text-xs font-semibold bg-white border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                        <option value="">Todos los motivos</option>
                        @foreach($motivos as $mot)
                            <option value="{{ $mot }}">{{ $mot }}</option>
                        @endforeach
                    </select>

                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-[#ede7df] cursor-pointer text-[11px] font-semibold text-[#585f69]">
                        <input type="checkbox" id="filtroSoloConfidencial" onchange="renderTablaObservaciones()"
                               class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                        <span>Solo confidenciales</span>
                    </label>
                </div>

                <!-- Barra de herramientas estilo RRHHGandia -->
                <div class="flex items-center gap-1.5">
                    @if($esAbm)
                        <button type="button" onclick="iniciarNuevaObservacion()" title="Nueva observación"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#b3493b] hover:bg-[#9d3f32] text-white text-xs font-bold shadow-sm transition">
                            <i data-lucide="file-plus-2" class="w-3.5 h-3.5"></i>
                            <span>Nuevo</span>
                        </button>
                        <button type="button" onclick="habilitarEdicionSeleccionada()" title="Editar fila seleccionada"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#faf7f2] text-[#191f26] border border-[#ede7df] text-xs font-bold transition">
                            <i data-lucide="pencil" class="w-3.5 h-3.5 text-[#585f69]"></i>
                            <span>Editar</span>
                        </button>
                        <button type="button" onclick="eliminarObservacionSeleccionada()" title="Eliminar fila seleccionada"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] text-xs font-bold transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span class="hidden sm:inline">Eliminar</span>
                        </button>
                    @endif
                    <button type="button" onclick="window.print()" title="Imprimir listado"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#faf7f2] text-[#191f26] border border-[#ede7df] text-xs font-bold transition">
                        <i data-lucide="printer" class="w-3.5 h-3.5 text-[#585f69]"></i>
                        <span class="hidden sm:inline">Imprimir</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="sticky top-0 bg-[#191f26] text-white text-[10px] font-bold uppercase tracking-wider z-10">
                        <tr>
                            <th class="py-2.5 px-3 w-14">ID</th>
                            <th class="py-2.5 px-3 w-24">Legajo</th>
                            <th class="py-2.5 px-3">Apellido</th>
                            <th class="py-2.5 px-3">Nombre</th>
                            <th class="py-2.5 px-3 w-32">Fecha Obs.</th>
                            <th class="py-2.5 px-3 w-28 text-center">Confidencial</th>
                            <th class="py-2.5 px-3">Motivo</th>
                            <th class="py-2.5 px-3">Observación</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyObservaciones" class="divide-y divide-[#f0ebe3]"></tbody>
                </table>
            </div>
        </div>

        <!-- Formulario inferior de carga / detalle -->
        <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm p-5">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#f0ebe3]">
                <div class="flex items-center gap-2">
                    <span id="estadoFormularioBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#fbf8f2] text-[#585f69] border border-[#ede7df]">
                        Visualizando registro
                    </span>
                    <span class="text-xs font-bold text-[#707680]" id="subtituloFormularioObs">Selecciona una fila de la tabla superior para inspeccionar su detalle.</span>
                </div>
            </div>

            <form id="formObservacion" onsubmit="guardarObservacion(event)" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-4">
                    <div class="md:col-span-4 flex items-center gap-3">
                        <label for="obsInputFecha" class="text-xs font-bold text-[#585f69] shrink-0">Fecha de Observación</label>
                        <input type="date" id="obsInputFecha" disabled
                               value="{{ now()->format('Y-m-d') }}"
                               class="px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] disabled:opacity-75 focus:outline-none focus:border-[#b3493b]">
                    </div>

                    <div class="md:col-span-8 flex md:justify-end">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none px-3 py-1.5 rounded-xl bg-[#fbf8f2] border border-[#ede7df]">
                            <input type="checkbox" id="obsInputConfidencial" disabled
                                   class="w-4 h-4 rounded border-[#ede7df] text-[#b3493b] focus:ring-0 disabled:opacity-60">
                            <span class="text-xs font-bold text-[#191f26]">Confidencial (Visible solo para RRHH / Gerencia)</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-6">
                        <label for="obsSelectMotivo" class="block text-xs font-bold text-[#585f69] mb-1">Motivo</label>
                        <div class="relative">
                            <select id="obsSelectMotivo" disabled required
                                    class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] disabled:opacity-75 focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                                <option value="">Seleccionar motivo...</option>
                                @foreach($motivos as $mot)
                                    <option value="{{ $mot }}">{{ $mot }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="md:col-span-6">
                        <label for="obsSelectLegajo" class="block text-xs font-bold text-[#585f69] mb-1">Legajo</label>
                        <div class="relative">
                            <select id="obsSelectLegajo" disabled required
                                    class="w-full px-3 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] disabled:opacity-75 focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                                <option value="">Seleccionar empleado...</option>
                                @foreach($empleados as $emp)
                                    <option value="{{ $emp['legajo'] }}"
                                            data-apellido="{{ $emp['apellido'] }}"
                                            data-nombre="{{ $emp['nombre'] }}"
                                            {{ $legajoPreseleccionado === $emp['legajo'] ? 'selected' : '' }}>
                                        #{{ $emp['legajo'] }} — {{ $emp['nombre_completo'] }}
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="obsTextareaDetalle" class="block text-xs font-bold text-[#585f69] mb-1">Descripción de la Observación</label>
                    <textarea id="obsTextareaDetalle" rows="3" disabled required
                              placeholder="Detalle completo de la observación registrada..."
                              class="w-full px-3.5 py-2 text-xs font-medium bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] disabled:opacity-75 focus:outline-none focus:border-[#b3493b]"></textarea>
                </div>

                <div class="pt-3 border-t border-[#f0ebe3] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-[11px] font-extrabold tracking-wider text-[#707680] uppercase">
                        <span class="text-[#191f26]">CYRE SA</span>
                        <span>·</span>
                        <span class="text-[#b3493b]">Cordiez</span>
                        <span>·</span>
                        <span class="text-[#d97706]">Mercamax</span>
                    </div>

                    <div class="flex items-center gap-2">
                        @if($esAbm)
                            <button type="submit" id="btnAceptarObs" disabled
                                    class="px-4 py-2 rounded-xl bg-[#b3493b] hover:bg-[#9d3f32] disabled:bg-[#e5e0d8] disabled:text-[#9ca3af] disabled:cursor-not-allowed text-white text-xs font-bold transition">
                                Aceptar
                            </button>
                            <button type="button" id="btnCancelarObs" onclick="cancelarEdicionObs()" disabled
                                    class="px-4 py-2 rounded-xl bg-[#faf7f2] hover:bg-[#f0ebe3] disabled:opacity-50 disabled:cursor-not-allowed text-[#191f26] border border-[#ede7df] text-xs font-bold transition">
                                Cancelar
                            </button>
                        @endif
                        <a href="{{ $rutaSalida }}"
                           class="px-4 py-2 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white text-xs font-bold transition">
                            Salir
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let OBSERVACIONES_STATE = @json($observaciones);
        const EMPLEADOS_OBS = @json($empleados);
        const ES_MODO_ABM = @json($esAbm);
        let idSeleccionado = OBSERVACIONES_STATE.length > 0 ? OBSERVACIONES_STATE[0].id : null;
        let modoFormulario = 'lectura'; // lectura | nuevo | editar

        function formatearFechaIso(iso) {
            if (!iso || !iso.includes('-')) return iso || '';
            const [y, m, d] = iso.split('-');
            return d + '/' + m + '/' + y;
        }

        function setControlesHabilitados(habilitar) {
            ['obsInputFecha', 'obsInputConfidencial', 'obsSelectMotivo', 'obsSelectLegajo', 'obsTextareaDetalle'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.disabled = !habilitar;
            });
            const btnAceptar = document.getElementById('btnAceptarObs');
            const btnCancelar = document.getElementById('btnCancelarObs');
            if (btnAceptar) btnAceptar.disabled = !habilitar;
            if (btnCancelar) btnCancelar.disabled = !habilitar;
        }

        function cargarFilaEnFormulario(obs) {
            if (!obs) return;
            document.getElementById('obsInputFecha').value = obs.fecha;
            document.getElementById('obsInputConfidencial').checked = Boolean(obs.confidencial);
            document.getElementById('obsSelectMotivo').value = obs.motivo;
            document.getElementById('obsSelectLegajo').value = String(obs.legajo);
            document.getElementById('obsTextareaDetalle').value = obs.observacion;
        }

        function seleccionarFilaObs(id) {
            idSeleccionado = id;
            modoFormulario = 'lectura';
            setControlesHabilitados(false);

            const badge = document.getElementById('estadoFormularioBadge');
            badge.textContent = 'Visualizando registro #' + id;
            badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#fbf8f2] text-[#585f69] border border-[#ede7df]';

            const encontrada = OBSERVACIONES_STATE.find((o) => o.id === id);
            if (encontrada) {
                cargarFilaEnFormulario(encontrada);
            }
            renderTablaObservaciones();
        }

        function renderTablaObservaciones() {
            const tbody = document.getElementById('tbodyObservaciones');
            const q = (document.getElementById('filtroTextoObs').value || '').toLowerCase().trim();
            const mot = document.getElementById('filtroMotivoTabla').value;
            const soloConf = document.getElementById('filtroSoloConfidencial').checked;

            const filtradas = OBSERVACIONES_STATE.filter((item) => {
                if (mot && item.motivo !== mot) return false;
                if (soloConf && !item.confidencial) return false;
                if (q) {
                    const texto = (item.id + ' ' + item.legajo + ' ' + item.apellido + ' ' + item.nombre + ' ' + item.motivo + ' ' + item.observacion).toLowerCase();
                    if (!texto.includes(q)) return false;
                }
                return true;
            });

            if (filtradas.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-[#707680] font-semibold">No se encontraron observaciones con los criterios actuales.</td></tr>';
                return;
            }

            tbody.innerHTML = filtradas.map((obs) => {
                const activa = obs.id === idSeleccionado;
                const clasesFila = activa
                    ? 'bg-[#faebe8] text-[#b3493b] font-bold'
                    : 'hover:bg-[#fbf8f2] text-[#2c333e]';
                const checkHtml = obs.confidencial
                    ? '<span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#b3493b] text-white text-[10px] font-bold">✓</span>'
                    : '<span class="inline-block w-4 h-4 rounded border border-[#c5c0b8] bg-white"></span>';

                return `
                    <tr onclick="seleccionarFilaObs(${obs.id})" class="cursor-pointer transition select-none ${clasesFila}">
                        <td class="py-2.5 px-3 font-mono font-bold">${obs.id}</td>
                        <td class="py-2.5 px-3 font-mono font-bold">${obs.legajo}</td>
                        <td class="py-2.5 px-3">${obs.apellido}</td>
                        <td class="py-2.5 px-3">${obs.nombre}</td>
                        <td class="py-2.5 px-3 font-mono">${obs.fecha_formateada}</td>
                        <td class="py-2.5 px-3 text-center">${checkHtml}</td>
                        <td class="py-2.5 px-3 font-semibold">${obs.motivo}</td>
                        <td class="py-2.5 px-3 max-w-xs truncate" title="${obs.observacion.replace(/"/g, '&quot;')}">${obs.observacion}</td>
                    </tr>
                `;
            }).join('');
        }

        function iniciarNuevaObservacion() {
            if (!ES_MODO_ABM) return;
            modoFormulario = 'nuevo';
            setControlesHabilitados(true);
            document.getElementById('obsInputFecha').value = new Date().toISOString().slice(0, 10);
            document.getElementById('obsInputConfidencial').checked = false;
            document.getElementById('obsSelectMotivo').value = '';
            document.getElementById('obsTextareaDetalle').value = '';

            const badge = document.getElementById('estadoFormularioBadge');
            badge.textContent = 'Alta de nueva observación';
            badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#faebe8] text-[#b3493b] border border-[#f3d6d2]';
            document.getElementById('obsSelectMotivo').focus();
        }

        function habilitarEdicionSeleccionada() {
            if (!ES_MODO_ABM || idSeleccionado === null) return;
            const encontrada = OBSERVACIONES_STATE.find((o) => o.id === idSeleccionado);
            if (!encontrada) return;
            cargarFilaEnFormulario(encontrada);
            modoFormulario = 'editar';
            setControlesHabilitados(true);

            const badge = document.getElementById('estadoFormularioBadge');
            badge.textContent = 'Editando registro #' + idSeleccionado;
            badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#fff8e6] text-[#b47a09] border border-[#fcefc2]';
            document.getElementById('obsTextareaDetalle').focus();
        }

        function cancelarEdicionObs() {
            modoFormulario = 'lectura';
            setControlesHabilitados(false);
            if (idSeleccionado !== null) {
                seleccionarFilaObs(idSeleccionado);
            }
        }

        function mostrarFeedbackObs(mensaje) {
            const toast = document.getElementById('obsFeedbackToast');
            const text = document.getElementById('obsFeedbackText');
            text.textContent = mensaje;
            toast.classList.remove('hidden');
        }

        function guardarObservacion(e) {
            e.preventDefault();
            if (!ES_MODO_ABM || modoFormulario === 'lectura') return;

            const fecha = document.getElementById('obsInputFecha').value;
            const confidencial = document.getElementById('obsInputConfidencial').checked;
            const motivo = document.getElementById('obsSelectMotivo').value;
            const legajo = parseInt(document.getElementById('obsSelectLegajo').value, 10);
            const observacion = document.getElementById('obsTextareaDetalle').value.trim();

            const emp = EMPLEADOS_OBS.find((item) => item.legajo === legajo);
            if (!emp || !motivo || !observacion) return;

            if (modoFormulario === 'nuevo') {
                const maxId = OBSERVACIONES_STATE.reduce((acc, cur) => Math.max(acc, cur.id), 10);
                const nueva = {
                    id: maxId + 1,
                    legajo: emp.legajo,
                    apellido: emp.apellido,
                    nombre: emp.nombre,
                    fecha: fecha,
                    fecha_formateada: formatearFechaIso(fecha),
                    confidencial: confidencial,
                    motivo: motivo,
                    observacion: observacion,
                };
                OBSERVACIONES_STATE.unshift(nueva);
                seleccionarFilaObs(nueva.id);
                mostrarFeedbackObs('Observación #' + nueva.id + ' agregada correctamente (vista previa frontend).');
            } else if (modoFormulario === 'editar' && idSeleccionado !== null) {
                const idx = OBSERVACIONES_STATE.findIndex((o) => o.id === idSeleccionado);
                if (idx !== -1) {
                    OBSERVACIONES_STATE[idx] = {
                        ...OBSERVACIONES_STATE[idx],
                        legajo: emp.legajo,
                        apellido: emp.apellido,
                        nombre: emp.nombre,
                        fecha: fecha,
                        fecha_formateada: formatearFechaIso(fecha),
                        confidencial: confidencial,
                        motivo: motivo,
                        observacion: observacion,
                    };
                    seleccionarFilaObs(idSeleccionado);
                    mostrarFeedbackObs('Observación #' + idSeleccionado + ' actualizada en la tabla.');
                }
            }
        }

        function eliminarObservacionSeleccionada() {
            if (!ES_MODO_ABM || idSeleccionado === null) return;
            if (!confirm('¿Eliminar la observación #' + idSeleccionado + ' de la vista actual?')) return;
            const eliminado = idSeleccionado;
            OBSERVACIONES_STATE = OBSERVACIONES_STATE.filter((o) => o.id !== eliminado);
            idSeleccionado = OBSERVACIONES_STATE.length > 0 ? OBSERVACIONES_STATE[0].id : null;
            if (idSeleccionado !== null) {
                seleccionarFilaObs(idSeleccionado);
            } else {
                renderTablaObservaciones();
            }
            mostrarFeedbackObs('Observación #' + eliminado + ' eliminada.');
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (idSeleccionado !== null) {
                seleccionarFilaObs(idSeleccionado);
            } else {
                renderTablaObservaciones();
            }
        });
    </script>
@endsection
