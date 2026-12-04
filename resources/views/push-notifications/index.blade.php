@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <!-- Header de sección sutil -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-[#191f26] tracking-tight">Actualización de Notificaciones</h1>
            <p class="text-xs text-[#707680] font-medium">Gestión y distribución de notificaciones por cargo, sección, legajo, empresa y receptores externos.</p>
        </div>

        @if(session('success'))
            <div class="bg-[#eaf5ef] text-[#2c7a51] px-3.5 py-1.5 rounded-xl text-xs font-bold border border-[#c1ebd4] flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-[#faebe8] text-[#b3493b] px-3.5 py-1.5 rounded-xl text-xs font-bold border border-[#f3d6d2] flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="bg-[#faebe8] text-[#b3493b] px-3.5 py-1.5 rounded-xl text-xs font-bold border border-[#f3d6d2] flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
    </div>

    <!-- Layout de 2 columnas con tarjetas delicadas y equilibradas (rounded-2xl) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- ========================================== -->
        <!-- PANEL IZQUIERDO: FORMULARIO Y FILTROS PARA -->
        <!-- ========================================== -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-[#ede7df] shadow-sm p-4 sm:p-5 flex flex-col justify-between">
            <form id="notificationForm" action="{{ route('cola-revision.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf

                <div id="notificationTemplates" class="rounded-xl border border-[#ede7df] bg-[#fbf8f2] p-2.5 space-y-2">
                    <label for="notificationTemplateSelect" class="block text-xs font-bold text-[#585f69]">
                        Notificaciones Preestablecidas
                    </label>
                    <div class="flex gap-2">
                        <select id="notificationTemplateSelect"
                            data-template-url="{{ route('cola-revision.templates.show', ['template' => '__TEMPLATE__']) }}"
                            class="min-w-0 flex-1 px-3 py-1.5 bg-white border border-[#ede7df] rounded-xl text-xs text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            <option value="">-- Seleccionar plantilla --</option>
                            @foreach($notificationTemplates as $template)
                                <option value="{{ $template->id }}">{{ $template->nombre }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="btnApplyNotificationTemplate"
                            class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">
                            Cargar
                        </button>
                    </div>
                    <div id="formPrefillStatus" class="hidden text-[10px] text-[#585f69]" role="status" aria-live="polite"></div>
                    <div class="flex gap-2">
                        <input type="text" name="template_name" id="templateNameInput" maxlength="100"
                            value="{{ old('template_name') }}" placeholder="Nombre para guardar esta plantilla"
                            class="min-w-0 flex-1 px-3 py-1.5 bg-white border border-[#ede7df] rounded-xl text-xs focus:outline-none focus:border-[#b3493b]">
                        <button type="submit" id="btnSaveNotificationTemplate"
                            formaction="{{ route('cola-revision.templates.store') }}" formmethod="POST"
                            data-template-submit
                            class="rounded-xl border border-[#b3493b] px-3 py-1.5 text-[10px] font-bold text-[#b3493b] hover:bg-[#faebe8]">
                            Guardar plantilla
                        </button>
                    </div>
                    <p class="text-[10px] text-[#707680]">Guarda contenido, enlaces y adjuntos, sin destinatarios ni programación.</p>
                </div>

                <!-- Fecha -->
                <div class="grid grid-cols-12 items-center gap-2.5">
                    <label class="col-span-3 text-xs font-bold text-[#585f69]">Fecha</label>
                    <div class="col-span-9">
                        <input type="date" name="notification_date" id="notification_date"
                            value="{{ old('notification_date', date('Y-m-d')) }}"
                            class="w-full sm:w-44 px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                    </div>
                </div>

                <!-- Emisor -->
                <div class="grid grid-cols-12 items-start gap-2.5">
                    <label class="col-span-3 text-xs font-bold text-[#585f69] pt-1.5">Emisor</label>
                    <div class="col-span-9 space-y-1.5">
                        <div class="relative">
                            <select name="sender" id="senderSelect" required
                                class="w-full px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8">
                                <option value="" disabled {{ old('sender') ? '' : 'selected' }}>Emisor de la Notificación</option>
                                @foreach($emisores as $emisor)
                                    <option value="{{ $emisor }}" {{ old('sender') === $emisor ? 'selected' : '' }}>{{ $emisor }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="sender_show_section" value="1" {{ old('sender_show_section') ? 'checked' : '' }}
                                class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                            <span class="text-[11px] font-semibold text-[#585f69]">Muestra Sección como Emisor</span>
                        </label>
                    </div>
                </div>

                <!-- Motivo -->
                <div class="grid grid-cols-12 items-center gap-2.5">
                    <label for="titleInput" class="col-span-3 text-xs font-bold text-[#585f69]">Título</label>
                    <div class="col-span-9">
                        <input type="text" name="title" id="titleInput" maxlength="255" value="{{ old('title') }}"
                            placeholder="Opcional; por defecto se usa el motivo"
                            class="w-full px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                    </div>
                </div>
                <div class="grid grid-cols-12 items-center gap-2.5">
                    <label class="col-span-3 text-xs font-bold text-[#585f69]">Motivo</label>
                    <div class="col-span-9 relative">
                        <select name="motivo_id" id="motivoIdInput"
                            data-latest-url="{{ route('cola-revision.motivo-latest', ['motivo' => '__MOTIVO__']) }}"
                            class="mb-1.5 w-full px-3 py-1.5 pr-8 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none">
                            <option value="">-- Elegir motivo del catálogo --</option>
                            @foreach($motivoCatalogo as $motivo)
                                <option value="{{ $motivo->id }}" data-description="{{ $motivo->descripcion }}"
                                    {{ (string) old('motivo_id') === (string) $motivo->id ? 'selected' : '' }}>
                                    {{ $motivo->descripcion }}
                                </option>
                            @endforeach
                        </select>
                        <style>#reasonInput::-webkit-calendar-picker-indicator { display: none !important; }</style>
                        <input list="motivosList" name="reason" id="reasonInput" required value="{{ old('reason') }}" placeholder="Seleccionar o escribir motivo..."
                            class="w-full px-3 py-1.5 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] pr-8">
                        <datalist id="motivosList">
                            @foreach($motivos as $motivo)
                                <option value="{{ $motivo }}"></option>
                            @endforeach
                        </datalist>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Prioridad -->
                <div class="grid grid-cols-12 items-center gap-2.5">
                    <label class="col-span-3 text-xs font-bold text-[#585f69]">Prioridad</label>
                    <div class="col-span-9 flex items-center gap-5">
                        @php
                            $oldPriority = old('priority', 'normal');
                        @endphp
                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-[#585f69]">
                            <input type="radio" name="priority" value="baja" {{ $oldPriority === 'baja' ? 'checked' : '' }} class="text-[#b3493b] focus:ring-0">
                            <span>Baja</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-[#585f69]">
                            <input type="radio" name="priority" value="normal" {{ $oldPriority === 'normal' ? 'checked' : '' }} class="text-[#b3493b] focus:ring-0">
                            <span>Normal</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-[#585f69]">
                            <input type="radio" name="priority" value="alta" {{ $oldPriority === 'alta' ? 'checked' : '' }} class="text-[#b3493b] focus:ring-0">
                            <span class="text-[#b3493b] font-bold">Alta</span>
                        </label>
                    </div>
                </div>

                <!-- SECCIÓN "PARA" (FILTROS Y SUBLISTAS) -->
                <div class="pt-2.5 border-t border-[#ede7df] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-0.5 bg-[#faebe8] text-[#b3493b] text-[11px] font-extrabold rounded-lg border border-[#f3d6d2]">Para</span>
                        <div class="flex items-center gap-1.5 text-gray-500">
                            <button type="button" id="btnFilterLink" title="Aplicar filtro actual" class="p-1 hover:text-[#b3493b] hover:bg-[#faf7f2] rounded-lg transition">
                                <i data-lucide="link-2" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" id="btnClearSelection" title="Limpiar selección" class="p-1 hover:text-[#b3493b] hover:bg-[#faf7f2] rounded-lg transition">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" id="btnSelectAllVisible" title="Seleccionar todos los visibles" class="p-1 hover:text-[#b3493b] hover:bg-[#faf7f2] rounded-lg transition">
                                <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Radios de Criterio de Selección -->
                    <div class="p-2 bg-[#fbf8f2] rounded-xl border border-[#ede7df] flex flex-wrap items-center justify-start gap-x-4 gap-y-2 text-xs font-bold text-[#585f69]">
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="filterMode" value="cargo" checked class="text-[#b3493b] focus:ring-0">
                            <span>Cargo Sap</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="filterMode" value="seccion" class="text-[#b3493b] focus:ring-0">
                            <span>Sección</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="filterMode" value="legajo" class="text-[#b3493b] focus:ring-0">
                            <span>Legajo</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="filterMode" value="empresa" class="text-[#b3493b] focus:ring-0">
                            <span>Empresa</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="filterMode" value="lider" class="text-[#b3493b] focus:ring-0">
                            <span>Líder de sucursal</span>
                        </label>
                    </div>

                    <!-- Sub Filtros Dinámicos -->
                    <div class="space-y-2 text-xs">
                        <!-- Cargo Sap Filter -->
                        <div id="filterBlockCargo" class="filter-block space-y-1">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="checkAllCargos" class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                                <span class="font-bold text-[#585f69] text-[11px]">Todos los Cargos Sap</span>
                            </label>
                            <div class="relative">
                                <select id="selectCargo" class="w-full px-3 py-1.5 bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8 text-xs">
                                    <option value="">-- Seleccionar Cargo específico --</option>
                                    @foreach($cargos as $cargo)
                                        <option value="{{ $cargo }}">{{ $cargo }}</option>
                                    @endforeach
                                </select>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                            </div>
                        </div>

                        <!-- Sección Filter -->
                        <div id="filterBlockSeccion" class="filter-block space-y-1">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="checkAllSecciones" class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                                <span class="font-bold text-[#585f69] text-[11px]">Todas las Secciones</span>
                            </label>
                            <div class="relative">
                                <select id="selectSeccion" class="w-full px-3 py-1.5 bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8 text-xs">
                                    <option value="">-- Seleccionar Sección específica --</option>
                                    @foreach($secciones as $seccion)
                                        <option value="{{ $seccion }}">{{ $seccion }}</option>
                                    @endforeach
                                </select>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                            </div>
                        </div>

                        <!-- Legajo Filter -->
                        <div id="filterBlockLegajo" class="filter-block space-y-1">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="checkAllLegajos" class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                                <span class="font-bold text-[#585f69] text-[11px]">Todos los Legajos</span>
                            </label>
                            <div class="relative">
                                <input type="text" id="inputSearchLegajo" placeholder="Buscar por legajo o apellido..."
                                    class="w-full px-3 py-1.5 bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] text-xs">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none"></i>
                            </div>
                        </div>
                        <div id="filterBlockEmpresa" class="filter-block space-y-1">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="checkAllEmpresas" class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                                <span class="font-bold text-[#585f69] text-[11px]">Todas las empresas</span>
                            </label>
                            <div class="relative">
                                <select id="selectEmpresa" class="w-full px-3 py-1.5 bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] appearance-none pr-8 text-xs">
                                    <option value="">-- Seleccionar empresa --</option>
                                    @foreach($empresas as $empresa)
                                        <option value="{{ $empresa }}">{{ $empresa }}</option>
                                    @endforeach
                                </select>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-2.5 top-2 pointer-events-none"></i>
                            </div>
                        </div>
                        <div id="filterBlockLider" class="filter-block space-y-1.5">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" id="checkAllLideres" class="w-3.5 h-3.5 rounded border-[#ede7df] text-[#b3493b] focus:ring-0">
                                <span class="font-bold text-[#585f69] text-[11px]">Todos los Líderes de sucursal</span>
                            </label>
                            <div class="flex gap-2">
                                <select id="leaderListSelect" class="min-w-0 flex-1 px-3 py-1.5 bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b] text-xs">
                                    <option value="">-- Seleccionar lista de líderes --</option>
                                    @foreach($leaderLists as $leaderList)
                                        <option value="{{ $leaderList->id }}" data-user-ids="{{ json_encode($leaderList->user_ids) }}">{{ $leaderList->nombre }} ({{ count($leaderList->user_ids) }})</option>
                                    @endforeach
                                </select>
                                <button type="button" id="btnLoadLeaderList" class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">Cargar lista</button>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" id="leaderListName" maxlength="255" autocomplete="off" placeholder="Nombre para guardar la selección actual como lista"
                                    data-store-url="{{ route('cola-revision.leader-lists.store') }}"
                                    class="min-w-0 flex-1 px-3 py-1.5 bg-white border border-[#ede7df] rounded-xl text-xs focus:outline-none focus:border-[#b3493b]">
                                <button type="button" id="btnSaveLeaderList" class="rounded-xl border border-[#b3493b] px-3 py-1.5 text-[10px] font-bold text-[#b3493b] hover:bg-[#faebe8]">Guardar lista</button>
                            </div>
                        </div>
                    </div>

                    <!-- TABLA INFERIOR DE DESTINATARIOS -->
                    <div class="border border-[#ede7df] rounded-xl overflow-hidden mt-2">
                        <div class="bg-[#191f26] text-white px-3 py-2 flex items-center justify-between text-[10px] font-bold uppercase tracking-wider">
                            <div class="flex items-center gap-2">
                                <span>LEGAJO</span>
                            </div>
                            <div class="flex-1 px-3">APELLIDO Y NOMBRE</div>
                            <div class="flex items-center gap-2">
                                <span id="selectedCountBadge" class="bg-[#b3493b] text-white text-[9px] font-bold px-2 py-0.5 rounded-full">0 sel</span>
                                <i data-lucide="filter" class="w-3 h-3 opacity-80"></i>
                            </div>
                        </div>
                        <div class="max-h-44 overflow-y-auto divide-y divide-[#ede7df] bg-white text-xs" id="recipientsTableBody">
                            @php
                                $oldRecipients = array_map('intval', old('recipients', []));
                                $oldExternalRecipients = array_map('intval', old('external_recipients', []));
                            @endphp
                            @foreach($employees as $employee)
                                <label class="flex items-center justify-between px-3 py-2 hover:bg-[#fbf8f2] cursor-pointer employee-row"
                                       data-id="{{ $employee->id }}"
                                       data-legajo="{{ $employee->legajo ?? 'S/L' }}"
                                       data-name="{{ $employee->name }}"
                                       data-cargo="{{ $employee->cargo_sap ?? '' }}"
                                       data-seccion="{{ $employee->seccion ?? '' }}"
                                       data-empresa="{{ $employee->empresa ?? '' }}">
                                    <div class="flex items-center gap-2 w-20">
                                        <input type="checkbox" name="recipients[]" value="{{ $employee->id }}"
                                               {{ in_array((int) $employee->id, $oldRecipients, true) ? 'checked' : '' }}
                                               class="recipient-checkbox w-3.5 h-3.5 text-[#b3493b] rounded border-gray-300 focus:ring-0">
                                        <span class="font-mono font-bold text-[#b3493b] text-[10px]">{{ $employee->legajo ?? '-' }}</span>
                                    </div>
                                    <div class="flex-1 px-2 truncate text-[#191f26] font-medium text-[11px]">
                                        {{ $employee->name }}
                                        @if(empty($employee->fcm_token))
                                            <span class="ml-1 inline-block bg-[#fff8e6] text-[#b47a09] border border-[#fcefc2] text-[9px] font-bold px-1.5 rounded-full align-middle">Sin app</span>
                                        @endif
                                        <span class="block text-[9px] text-[#707680] font-normal truncate">
                                            {{ $employee->cargo_sap ?? 'Sin cargo' }} &bull; {{ $employee->seccion ?? 'General' }}
                                        </span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <details id="externalRecipientsDetails" class="rounded-xl border border-[#ede7df] bg-[#fbf8f2]">
                        <summary class="cursor-pointer px-3 py-2 text-[11px] font-bold text-[#585f69]">
                            Receptores externos (DNI o grupos)
                        </summary>
                        <div class="space-y-2 px-3 pb-3">
                            <p class="text-[10px] text-[#707680]">
                                Se asocian a la notificación; el envío push solo llega a usuarios con app y token FCM.
                            </p>
                            <div class="flex gap-2">
                                <input type="text" id="manualDniInput" inputmode="numeric" maxlength="12"
                                    placeholder="Ingresar DNI (solo números)"
                                    class="min-w-0 flex-1 px-3 py-1.5 bg-white border border-[#ede7df] rounded-xl text-xs focus:outline-none focus:border-[#b3493b]">
                                <button type="button" id="btnAddManualDni"
                                    class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">
                                    Agregar DNI
                                </button>
                            </div>
                            <div id="manualDniSelections" class="flex flex-wrap gap-1.5">
                                @foreach(old('manual_dnis', []) as $dni)
                                    <span class="manual-dni-chip inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] text-[#585f69]" data-dni="{{ $dni }}">
                                        <input type="hidden" name="manual_dnis[]" value="{{ $dni }}" data-dni="{{ $dni }}">
                                        DNI {{ $dni }}
                                        <button type="button" class="remove-manual-dni font-bold text-[#b3493b]" aria-label="Quitar DNI {{ $dni }}">×</button>
                                    </span>
                                @endforeach
                            </div>
                            <div class="flex gap-2">
                                <select id="externalGroupSelect"
                                    class="min-w-0 flex-1 rounded-xl border border-[#ede7df] bg-white px-3 py-1.5 text-xs focus:outline-none focus:border-[#b3493b]">
                                    <option value="">-- Seleccionar grupo --</option>
                                    @foreach($externalGroups as $group)
                                        <option value="{{ $group->id }}"
                                            data-recipient-ids="{{ json_encode($group->receptores->pluck('id')->all()) }}">
                                            {{ $group->nombre }} ({{ $group->receptores->count() }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" id="btnAddExternalGroups"
                                    class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">
                                    Añadir grupo
                                </button>
                                <button type="button" id="btnManageExternalGroups"
                                    class="rounded-xl border border-[#b3493b] px-3 py-1.5 text-[10px] font-bold text-[#b3493b] hover:bg-[#faebe8]">
                                    Administrar grupos
                                </button>
                            </div>
                            <div class="max-h-36 overflow-y-auto divide-y divide-[#ede7df] rounded-xl border border-[#ede7df] bg-white text-xs" id="externalRecipientsTableBody">
                                @foreach($externalRecipients as $externalRecipient)
                                    <label class="external-recipient-row flex items-center justify-between gap-2 px-3 py-2 hover:bg-[#fbf8f2] cursor-pointer"
                                        data-dni="{{ $externalRecipient->dni }}"
                                        data-name="{{ $externalRecipient->nombre }}">
                                        <input type="checkbox" name="external_recipients[]" value="{{ $externalRecipient->id }}"
                                            {{ in_array((int) $externalRecipient->id, $oldExternalRecipients, true) ? 'checked' : '' }}
                                            class="external-recipient-checkbox w-3.5 h-3.5 text-[#b3493b] rounded border-gray-300 focus:ring-0">
                                        <span class="min-w-0 flex-1 truncate text-[11px] text-[#191f26]">
                                            <span class="font-mono font-bold text-[#b3493b]">{{ $externalRecipient->dni }}</span>
                                            · {{ $externalRecipient->nombre }}
                                            <span class="block text-[9px] text-[#707680]">
                                                {{ $externalRecipient->grupo?->nombre ?? 'Sin grupo' }}
                                                @if($externalRecipient->contacto) &bull; {{ $externalRecipient->contacto }} @endif
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                                @if($externalRecipients->isEmpty())
                                    <p class="px-3 py-2 text-[10px] text-[#707680]">No hay receptores cargados; puedes agregar un DNI manualmente.</p>
                                @endif
                            </div>
                        </div>
                    </details>

                    <!-- Mensaje / Enlace / Flyer / Programación / Envío -->
                    <div class="pt-2.5 border-t border-[#ede7df] space-y-2.5">
                        <div>
                            <label class="block text-xs font-bold text-[#585f69] mb-1">Mensaje de la Notificación</label>
                            <textarea name="body" id="bodyInput" required rows="2" placeholder="Escribe el mensaje o cuerpo de la notificación..."
                                class="w-full px-3 py-1.5 text-xs bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">{{ old('body') }}</textarea>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-[#585f69]">Enlace opcional (URL)</label>
                            @php
                                $oldLinkUrl = old('url', old('link_url', ''));
                                $oldButtonText = old('button_text', old('action_text', ''));
                                if (trim((string) $oldButtonText) === trim((string) $oldLinkUrl)) {
                                    $oldButtonText = '';
                                }
                            @endphp
                            <input type="url" name="url" id="linkUrlInput" autocomplete="off" value="{{ $oldLinkUrl }}" placeholder="https://ejemplo.com/recurso"
                                class="w-full px-3 py-1.5 text-xs bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            <div id="actionTextWrapper" class="{{ $oldLinkUrl ? '' : 'hidden' }}">
                                <input type="text" name="button_text" id="actionTextInput" maxlength="255" autocomplete="off" value="{{ $oldButtonText }}"
                                    placeholder="Texto del botón (opcional, ej. Abrir enlace)"
                                    class="w-full px-3 py-1.5 text-xs bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-[#585f69] mb-1">Archivos adjuntos (Opcional)</label>
                            @php
                                $attachmentConfig = config('push_notifications.attachments');
                                $allowedExtensions = collect(array_keys($attachmentConfig['allowed']))
                                    ->map(fn ($extension) => '.' . $extension)
                                    ->implode(',');
                            @endphp
                            <input type="file" name="attachments[]" id="attachmentsInput" multiple
                                accept="{{ $allowedExtensions }}"
                                data-mime-map="{{ json_encode($attachmentConfig['allowed'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                data-max-files="{{ $attachmentConfig['max_files'] }}"
                                data-max-file-size-bytes="{{ $attachmentConfig['max_file_size_kb'] * 1024 }}"
                                data-max-total-size-bytes="{{ $attachmentConfig['max_total_size_kb'] * 1024 }}"
                                class="w-full text-xs text-[#585f69] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-[#faebe8] file:text-[#b3493b] hover:file:bg-[#f5dad4] cursor-pointer">
                            <p class="text-[10px] text-[#707680]">
                                Imágenes, PDF, Word, Excel y MP4. Máx. {{ $attachmentConfig['max_files'] }} archivos,
                                {{ number_format($attachmentConfig['max_file_size_kb'] / 1024, 1) }} MB por archivo y
                                {{ number_format($attachmentConfig['max_total_size_kb'] / 1024, 1) }} MB en total.
                            </p>
                            <div id="attachmentDraftList" class="space-y-1.5"></div>
                            <div id="reusedAttachmentInputs"></div>
                        </div>

                        @php
                            $oldSendMode = old('send_mode', 'now');
                        @endphp
                        <div class="p-2.5 bg-[#fbf8f2] rounded-xl border border-[#ede7df] space-y-2">
                            <span class="block text-xs font-bold text-[#585f69]">Momento de envío</span>
                            <div class="flex items-center gap-5 text-xs font-semibold text-[#585f69]">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="send_mode" value="now" {{ $oldSendMode === 'now' ? 'checked' : '' }} class="text-[#b3493b] focus:ring-0">
                                    <span>Enviar ahora</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="send_mode" value="schedule" {{ $oldSendMode === 'schedule' ? 'checked' : '' }} class="text-[#b3493b] focus:ring-0">
                                    <span class="text-[#3730a3] font-bold">Programar para más tarde</span>
                                </label>
                            </div>
                            <div id="scheduleFieldsWrapper" class="{{ $oldSendMode === 'schedule' ? '' : 'hidden' }} space-y-1.5">
                                <input type="hidden" name="scheduled_at" id="scheduledAtInput" value="{{ old('scheduled_at') }}">
                                <div class="grid grid-cols-12 gap-2">
                                    <div class="col-span-7">
                                        <label for="scheduledDateInput" class="block text-[10px] font-bold text-[#585f69] mb-0.5">Fecha</label>
                                        <input type="date" id="scheduledDateInput" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true"
                                            class="w-full px-2.5 py-1.5 text-xs font-semibold bg-white border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                                    </div>
                                    <div class="col-span-5">
                                        <label for="scheduledHourInput" class="block text-[10px] font-bold text-[#585f69] mb-0.5">Hora</label>
                                        <div class="flex items-center gap-1">
                                            <select id="scheduledHourInput" aria-label="Hora de envío" autocomplete="off" data-lpignore="true"
                                                class="w-full px-2 py-1.5 text-xs font-semibold bg-white border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                                                @for($h = 0; $h < 24; $h++)
                                                    <option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>
                                                @endfor
                                            </select>
                                            <span class="text-xs font-bold text-[#585f69]">:</span>
                                            <select id="scheduledMinuteInput" aria-label="Minutos de envío" autocomplete="off" data-lpignore="true"
                                                class="w-full px-2 py-1.5 text-xs font-semibold bg-white border border-[#ede7df] rounded-xl text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                                                @for($m = 0; $m < 60; $m++)
                                                    <option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <span class="block text-[10px] text-[#707680]">Hora Argentina (ART · UTC-3). Mínimo 1 minuto posterior a la hora actual.</span>
                            </div>
                        </div>

                        <button type="submit" id="btnSubmitNotification"
                            class="w-full bg-[#b3493b] hover:bg-[#9d3f32] disabled:opacity-70 disabled:cursor-not-allowed text-white py-2.5 px-4 rounded-xl text-xs font-bold shadow-sm transition flex items-center justify-center gap-2">
                            <span id="submitIconIdle" class="inline-flex items-center">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            </span>
                            <svg id="submitSpinner" class="hidden animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span id="submitBtnText"><span id="submitActionLabel">{{ $oldSendMode === 'schedule' ? 'Programar' : 'Enviar' }}</span> Notificación Push (<span id="submitCountLabel">0</span>)</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>


        <!-- ========================================== -->
        <!-- PANEL DERECHO: GRILLA DE NOTIFICACIONES Y DETALLE -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 flex flex-col gap-4">
            <section class="rounded-2xl border border-[#ede7df] bg-white p-3 shadow-sm" aria-labelledby="globalTrackingTitle">
                <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="globalTrackingTitle" class="text-[11px] font-extrabold uppercase tracking-wide text-[#191f26]">
                        Embudo global de notificaciones
                    </h2>
                    <span class="text-[10px] text-[#707680]">
                        Porcentaje sobre {{ $globalTrackingMetrics['recipients'] }} destinatarios internos de envíos procesados
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach([
                        'sent' => 'Enviada',
                        'received' => 'Recibida',
                        'opened' => 'Abierta',
                        'read' => 'Leída',
                    ] as $stage => $label)
                        <div class="rounded-xl bg-[#fbf8f2] px-3 py-2">
                            <span class="block text-[10px] font-semibold text-[#707680]">{{ $label }}</span>
                            <strong class="text-sm font-extrabold text-[#191f26]">{{ $globalTrackingMetrics['stages'][$stage]['count'] }}</strong>
                            <span class="ml-1 text-[10px] font-bold text-[#b3493b]">{{ number_format($globalTrackingMetrics['stages'][$stage]['percentage'], 1) }}% del total</span>
                            <span class="block text-[9px] text-[#707680]">{{ number_format($globalTrackingMetrics['stages'][$stage]['conversion_percentage'], 1) }}% del paso previo</span>
                        </div>
                    @endforeach
                </div>
            </section>
            
            <!-- GRILLA SUPERIOR DE NOTIFICACIONES -->
            <div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm overflow-hidden flex flex-col">
                <div class="p-3 bg-[#fbf8f2] border-b border-[#ede7df] flex flex-wrap items-center justify-between gap-2.5 text-xs">
                    <span class="font-extrabold text-[#191f26] uppercase tracking-wide flex items-center gap-1.5 text-[11px]">
                        <i data-lucide="list-ordered" class="w-3.5 h-3.5 text-[#b3493b]"></i>
                        Cola de Notificaciones
                    </span>
                    <form method="GET" action="{{ route('cola-revision.index') }}" class="flex flex-wrap items-center gap-2">
                        <select name="q_status" class="px-2.5 py-1 text-xs bg-white border border-[#ede7df] rounded-lg text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            <option value="" {{ request('q_status') ? '' : 'selected' }}>Todos los estados</option>
                            <option value="programadas" {{ request('q_status') === 'programadas' ? 'selected' : '' }}>Programadas</option>
                            <option value="enviadas" {{ request('q_status') === 'enviadas' ? 'selected' : '' }}>Enviadas</option>
                            <option value="no_enviadas" {{ request('q_status') === 'no_enviadas' ? 'selected' : '' }}>No enviadas</option>
                            <option value="canceladas" {{ request('q_status') === 'canceladas' ? 'selected' : '' }}>Canceladas</option>
                            <option value="anuladas" {{ request('q_status') === 'anuladas' ? 'selected' : '' }}>Anuladas</option>
                        </select>
                        <input type="text" name="q_reason" value="{{ request('q_reason') }}" placeholder="Filtrar por motivo..."
                            class="px-2.5 py-1 text-xs bg-white border border-[#ede7df] rounded-lg text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                        <button type="submit" class="bg-[#191f26] hover:bg-[#28323c] text-white px-3 py-1 rounded-lg text-xs font-bold transition">
                            Buscar
                        </button>
                        @if(request()->hasAny(['q_reason', 'q_id', 'q_date', 'q_status']))
                            <a href="{{ route('cola-revision.index') }}" class="text-xs text-[#b3493b] font-bold hover:underline">Limpiar</a>
                        @endif
                    </form>
                </div>

                <div class="overflow-x-auto max-h-[340px] overflow-y-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="sticky top-0 bg-[#191f26] text-white text-[10px] font-bold uppercase tracking-wider select-none z-10">
                            <tr>
                                <th class="w-8 py-2.5 px-2.5 text-center"></th>
                                <th class="py-2.5 px-3">
                                    <div class="flex items-center gap-1.5">
                                        <span>ID</span>
                                        <i data-lucide="search" class="w-3 h-3 opacity-60"></i>
                                    </div>
                                </th>
                                <th class="py-2.5 px-3">
                                    <div class="flex items-center gap-1.5">
                                        <span>FECHA</span>
                                        <i data-lucide="search" class="w-3 h-3 opacity-60"></i>
                                    </div>
                                </th>
                                <th class="py-2.5 px-3">MOTIVO</th>
                                <th class="py-2.5 px-3 text-right">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ede7df]" id="notificationsTableBody">
                            @forelse($notifications as $idx => $n)
                                @php
                                    $isSelected = $idx === 0;
                                    $dateFormatted = $n->notification_date ? $n->notification_date->format('d/m/Y') : ($n->created_at ? $n->created_at->format('d/m/Y') : '-');
                                    $scheduledFormatted = $n->scheduled_at ? $n->scheduled_at->format('d/m/Y H:i') . ' hs' : '';
                                    $scheduledInputVal = $n->scheduled_at ? $n->scheduled_at->format('Y-m-d\TH:i') : '';
                                    $sentFormatted = $n->sent_at ? $n->sent_at->format('d/m/Y H:i') . ' hs' : '';
                                    $isScheduled = $n->estaProgramada();
                                    $badgeClasses = match ($n->status) {
                                        \App\Models\PushNotification::STATUS_ENVIADO => 'bg-[#eaf5ef] text-[#2c7a51] border border-[#c1ebd4]',
                                        \App\Models\PushNotification::STATUS_ENVIADO_ERRORES => 'bg-[#fff8e6] text-[#b47a09] border border-[#fcefc2]',
                                        \App\Models\PushNotification::STATUS_PROGRAMADA => 'bg-[#eef2ff] text-[#3730a3] border border-[#c7d2fe]',
                                        \App\Models\PushNotification::STATUS_CANCELADA => 'bg-[#f3f4f6] text-[#6b7280] border border-[#e5e7eb]',
                                        \App\Models\PushNotification::STATUS_ANULADA => 'bg-[#f3f4f6] text-[#6b7280] border border-[#e5e7eb]',
                                        \App\Models\PushNotification::STATUS_NO_ENVIADA,
                                        \App\Models\PushNotification::STATUS_SIN_DISPOSITIVOS => 'bg-[#fff8e6] text-[#b47a09] border border-[#fcefc2]',
                                        default => 'bg-[#fff8e6] text-[#b47a09] border border-[#fcefc2]',
                                    };
                                    $errorDetails = [];
                                    if (is_array($n->firebase_responses)) {
                                        if (isset($n->firebase_responses['error']) && is_string($n->firebase_responses['error'])) {
                                            $errorDetails[] = $n->firebase_responses['error'];
                                        } else {
                                            foreach ($n->firebase_responses as $uid => $resp) {
                                                if (is_array($resp) && ! ($resp['success'] ?? false) && ! empty($resp['error'])) {
                                                    $errorDetails[] = 'Usuario #' . $uid . ': ' . (string) $resp['error'];
                                                }
                                            }
                                        }
                                    }
                                    $viewerAttachments = [];
                                    if (is_array($n->attachments)) {
                                        foreach ($n->attachments as $attachment) {
                                            if (! is_array($attachment)
                                                || ($attachment['type'] ?? null) !== 'file'
                                                || empty($attachment['path'])) {
                                                continue;
                                            }
                                            $viewerAttachments[] = [
                                                'url' => asset('storage/' . ltrim((string) $attachment['path'], '/')),
                                                'path' => (string) $attachment['path'], 'name' => (string) ($attachment['name'] ?? basename((string) $attachment['path'])),
                                                'mime_type' => (string) ($attachment['mime_type'] ?? 'application/octet-stream'),
                                            ];
                                        }
                                    }
                                    if ($viewerAttachments === [] && $n->image_path) {
                                        $imageExtension = strtolower(pathinfo($n->image_path, PATHINFO_EXTENSION));
                                        $imageMimeType = match ($imageExtension) {
                                            'png' => 'image/png',
                                            'gif' => 'image/gif',
                                            'webp' => 'image/webp',
                                            default => 'image/jpeg',
                                        };
                                        $viewerAttachments[] = [
                                            'url' => asset('storage/' . ltrim($n->image_path, '/')),
                                            'path' => $n->image_path, 'name' => basename($n->image_path),
                                            'mime_type' => $imageMimeType,
                                        ];
                                    }
                                @endphp
                                <tr class="notification-row cursor-pointer transition select-none {{ $isSelected ? 'bg-[#faebe8] font-bold text-[#b3493b]' : 'hover:bg-[#fbf8f2] text-[#2c333e]' }}"
                                    data-id="{{ $n->id }}"
                                    data-date="{{ $dateFormatted }}"
                                    data-title="{{ $n->title ?? '' }}"
                                    data-reason="{{ $n->reason ?? $n->title }}"
                                    data-motivo-id="{{ $n->motivo_id ?? '' }}"
                                    data-body="{{ $n->body }}"
                                    data-sender="{{ $n->sender ?? 'RRHH Gandia' }}"
                                    data-sender-show-section="{{ $n->sender_show_section ? '1' : '0' }}"
                                    data-priority="{{ ucfirst($n->priority ?? 'normal') }}"
                                    data-status="{{ $n->status }}"
                                    data-image="{{ $n->image_path ? asset('storage/' . $n->image_path) : '' }}"
                                    data-attachments="{{ json_encode($viewerAttachments, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                    data-link-url="{{ $n->link_url ?? '' }}"
                                    data-action-text="{{ $n->action_text === $n->link_url ? '' : ($n->action_text ?? '') }}"
                                    data-scheduled-at="{{ $scheduledFormatted }}"
                                    data-scheduled-at-input="{{ $scheduledInputVal }}"
                                    data-sent-at="{{ $sentFormatted }}"
                                    data-is-scheduled="{{ $isScheduled ? '1' : '0' }}"
                                    data-details-url="{{ route('cola-revision.details', $n) }}"
                                    data-cancel-url="{{ route('cola-revision.cancel', $n) }}"
                                    data-send-now-url="{{ route('cola-revision.send-now', $n) }}"
                                    data-reschedule-url="{{ route('cola-revision.reschedule', $n) }}"
                                    data-annul-url="{{ route('cola-revision.annul', $n) }}"
                                    data-delete-url="{{ route('cola-revision.destroy', $n) }}"
                                    data-errors="{{ json_encode($errorDetails, JSON_UNESCAPED_UNICODE) }}"
                                    data-recipients-count="{{ (is_array($n->recipients) ? count($n->recipients) : 0) + (is_array($n->external_recipients) ? count($n->external_recipients) : 0) }}">
                                    <td class="py-2.5 px-2.5 text-center text-xs indicator-cell font-bold text-[#b3493b]">
                                        {{ $isSelected ? '»' : '>' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-mono font-bold">{{ $n->id }}</td>
                                    <td class="py-2.5 px-3">{{ $dateFormatted }}</td>
                                    <td class="py-2.5 px-3 font-bold uppercase truncate max-w-md">{{ $n->reason ?? $n->title }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full {{ $badgeClasses }}">
                                            {{ $n->status }}
                                        </span>
                                        @if($isScheduled && $scheduledFormatted !== '')
                                            <span class="block text-[9px] text-[#3730a3] font-semibold mt-0.5">{{ $scheduledFormatted }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-400 font-semibold">
                                        No hay notificaciones registradas en la cola de revisión.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>


            <!-- PANEL INFERIOR: DETALLE Y VISOR DE ADJUNTOS -->
            <dialog id="notificationDetailDialog" aria-labelledby="detailDialogTitle"
                class="w-11/12 max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl border border-[#ede7df] bg-white p-4 shadow-2xl backdrop:bg-black/50"
                style="margin: auto;">
                <div class="flex items-center justify-between pb-2 mb-3 border-b border-[#ede7df]">
                    <h3 class="text-xs font-extrabold text-[#585f69] uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="eye" class="w-3.5 h-3.5 text-[#b3493b]"></i>
                        <span id="detailDialogTitle">Detalle de notificación</span>
                    </h3>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnReuseNotification" disabled
                            class="rounded-lg border border-[#b3493b] px-2.5 py-1 text-[10px] font-bold text-[#b3493b] disabled:opacity-40 hover:bg-[#faebe8]">
                            Reutilizar
                        </button>
                        <div id="detailMetaBadge" class="text-[10px] font-bold text-[#b3493b] bg-[#faebe8] px-2.5 py-0.5 rounded-full border border-[#f3d6d2]">
                            Cargando detalle...
                        </div>
                        <button type="button" id="btnCloseNotificationDetail" aria-label="Cerrar detalle"
                            class="rounded-lg px-2 py-1 text-lg leading-none text-[#585f69] hover:bg-[#f3f4f6]">
                            &times;
                        </button>
                    </div>
                </div>

                <div id="detailContainer" class="flex flex-col md:flex-row gap-4 items-start">
                    <!-- Visor de adjuntos -->
                    <div class="w-full md:w-5/12 flex items-center justify-center bg-[#191f26] rounded-xl overflow-hidden p-2 shadow-sm min-h-[170px] max-h-[280px]">
                        <div id="detailAttachments" class="w-full flex flex-col gap-2 max-h-[260px] overflow-y-auto"></div>
                        <div id="detailAttachmentsPlaceholder" class="flex flex-col items-center justify-center text-gray-400 p-4 text-center">
                            <i data-lucide="paperclip" class="w-8 h-8 mb-1.5 opacity-40"></i>
                            <span class="text-[11px] font-semibold text-gray-400">Sin archivos adjuntos</span>
                        </div>
                    </div>

                    <!-- Información de la notificación -->
                    <div id="detailInfoWrapper" class="w-full md:w-7/12 flex flex-col gap-3 text-xs">
                        <div class="space-y-2">
                            <span id="detailTitle" class="text-sm font-extrabold text-[#191f26] block"></span>
                            <span id="detailReason" class="text-xs font-extrabold text-[#191f26] block"></span>
                            <p id="detailBody" class="whitespace-pre-wrap break-words text-[#585f69] font-medium leading-relaxed bg-[#fbf8f2] p-2.5 rounded-xl border border-[#ede7df] max-h-64 overflow-y-auto text-[11px]"></p>
                            <div id="detailLinkWrapper" class="hidden bg-[#fbf8f2] px-2.5 py-1.5 rounded-xl border border-[#ede7df] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <i data-lucide="link-2" class="w-3.5 h-3.5 text-[#b3493b] shrink-0"></i>
                                    <a id="detailLinkAnchor" href="#" target="_blank" rel="noopener noreferrer"
                                        class="text-[11px] font-semibold text-[#b3493b] underline truncate"></a>
                                </div>
                                <span id="detailLinkActionText" class="hidden shrink-0 text-[10px] font-bold bg-[#faebe8] text-[#b3493b] px-2 py-0.5 rounded-md"></span>
                            </div>
                            <div id="detailErrorWrapper" class="hidden bg-[#faebe8] px-2.5 py-2 rounded-xl border border-[#f3d6d2] space-y-1">
                                <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#b3493b] uppercase tracking-wide">
                                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>Detalle del error de envío</span>
                                </div>
                                <ul id="detailErrorList" class="text-[11px] font-medium text-[#8f3428] space-y-0.5 list-disc list-inside max-h-24 overflow-y-auto break-words"></ul>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-[10px] pt-2.5 border-t border-[#ede7df]">
                            <div>
                                <span class="text-[#707680] block font-semibold">Emisor:</span>
                                <span id="detailSender" class="font-bold text-[#191f26]"></span>
                            </div>
                            <div>
                                <span class="text-[#707680] block font-semibold">Prioridad:</span>
                                <span id="detailPriority" class="font-bold text-[#b3493b]"></span>
                            </div>
                            <div>
                                <span class="text-[#707680] block font-semibold">Fecha:</span>
                                <span id="detailDate" class="font-bold text-[#191f26]"></span>
                            </div>
                            <div>
                                <span class="text-[#707680] block font-semibold">Destinatarios:</span>
                                <span id="detailRecipients" class="font-bold text-[#191f26]"></span>
                            </div>
                            <div id="detailScheduleWrapper" class="col-span-2 hidden">
                                <span id="detailScheduleLabel" class="text-[#707680] block font-semibold"></span>
                                <span id="detailScheduleValue" class="font-bold text-[#3730a3]"></span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-[#707680] block font-semibold">Lista de destinatarios:</span>
                                <ul id="detailRecipientList" class="mt-1 max-h-36 overflow-y-auto space-y-1 rounded-lg bg-[#fbf8f2] p-2 text-[#191f26]" aria-live="polite">
                                    <li>Cargando destinatarios...</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <section class="mt-3 border-t border-[#ede7df] pt-3" aria-labelledby="detailTrackingTitle">
                    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                        <h4 id="detailTrackingTitle" class="text-[10px] font-extrabold uppercase tracking-wide text-[#585f69]">
                            Embudo de este envío
                        </h4>
                        <span id="detailTrackingRecipientTotal" class="text-[10px] text-[#707680]">Cargando tracking...</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach([
                            'sent' => ['label' => 'Enviada', 'countId' => 'trackingSentCount', 'percentageId' => 'trackingSentPercentage', 'conversionId' => 'trackingSentConversion'],
                            'received' => ['label' => 'Recibida', 'countId' => 'trackingReceivedCount', 'percentageId' => 'trackingReceivedPercentage', 'conversionId' => 'trackingReceivedConversion'],
                            'opened' => ['label' => 'Abierta', 'countId' => 'trackingOpenedCount', 'percentageId' => 'trackingOpenedPercentage', 'conversionId' => 'trackingOpenedConversion'],
                            'read' => ['label' => 'Leída', 'countId' => 'trackingReadCount', 'percentageId' => 'trackingReadPercentage', 'conversionId' => 'trackingReadConversion'],
                        ] as $stage)
                            <div class="rounded-xl bg-[#fbf8f2] px-3 py-2">
                                <span class="block text-[10px] font-semibold text-[#707680]">{{ $stage['label'] }}</span>
                                <strong id="{{ $stage['countId'] }}" class="text-sm font-extrabold text-[#191f26]">—</strong>
                                <span id="{{ $stage['percentageId'] }}" class="ml-1 text-[10px] font-bold text-[#b3493b]">—% total</span>
                                <span id="{{ $stage['conversionId'] }}" class="block text-[9px] text-[#707680]">—% del paso previo</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- Acciones para notificaciones programadas -->
                <div id="detailScheduledActions" class="hidden mt-3 pt-3 border-t border-[#ede7df] space-y-2">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <form id="formSendNow" method="POST" action="" onsubmit="return confirm('¿Enviar esta notificación inmediatamente a todos sus destinatarios?');">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#2c7a51] hover:bg-[#236341] text-white text-[11px] font-bold transition inline-flex items-center gap-1.5">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span>Enviar ahora</span>
                            </button>
                        </form>
                        <button type="button" id="btnToggleReschedule"
                            class="px-3 py-1.5 rounded-xl bg-[#eef2ff] hover:bg-[#e0e7ff] text-[#3730a3] border border-[#c7d2fe] text-[11px] font-bold transition inline-flex items-center gap-1.5">
                            <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i>
                            <span>Reprogramar</span>
                        </button>
                        <form id="formCancelScheduled" method="POST" action="" onsubmit="return confirm('¿Cancelar el envío programado de esta notificación?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] text-[11px] font-bold transition inline-flex items-center gap-1.5">
                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                <span>Cancelar envío</span>
                            </button>
                        </form>
                    </div>
                    <div id="rescheduleFormWrapper" class="hidden p-2.5 bg-[#fbf8f2] rounded-xl border border-[#ede7df]">
                        <form id="formReschedule" method="POST" action="" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="scheduled_at" id="rescheduleInput">
                            <label for="rescheduleDateInput" class="text-[11px] font-bold text-[#585f69]">Nueva fecha y hora:</label>
                            <input type="date" id="rescheduleDateInput" required autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true"
                                class="px-2.5 py-1 text-xs font-semibold bg-white border border-[#ede7df] rounded-lg text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                            <div class="flex items-center gap-1">
                                <select id="rescheduleHourInput" aria-label="Nueva hora" autocomplete="off" data-lpignore="true"
                                    class="px-2 py-1 text-xs font-semibold bg-white border border-[#ede7df] rounded-lg text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                                    @for($h = 0; $h < 24; $h++)
                                        <option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>
                                    @endfor
                                </select>
                                <span class="text-xs font-bold text-[#585f69]">:</span>
                                <select id="rescheduleMinuteInput" aria-label="Nuevos minutos" autocomplete="off" data-lpignore="true"
                                    class="px-2 py-1 text-xs font-semibold bg-white border border-[#ede7df] rounded-lg text-[#191f26] focus:outline-none focus:border-[#b3493b]">
                                    @for($m = 0; $m < 60; $m++)
                                        <option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#3730a3] hover:bg-[#2c2585] text-white text-[11px] font-bold transition">
                                Guardar
                            </button>
                        </form>
                    </div>
                </div>
                <div id="detailStateActions" class="hidden mt-3 pt-3 border-t border-[#ede7df] flex flex-wrap justify-end gap-2">
                    <form id="formAnnulNotification" method="POST" action=""
                        onsubmit="return confirm('¿Anular esta notificación? El push ya recibido no se puede retirar.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#faebe8] hover:bg-[#f5dad4] text-[#b3493b] border border-[#f3d6d2] text-[11px] font-bold">
                            Anular notificación
                        </button>
                    </form>
                    <form id="formDeleteNotification" method="POST" action=""
                        onsubmit="return confirm('¿Eliminar lógicamente esta notificación? La acción quedará registrada en auditoría.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white text-[11px] font-bold">
                            Eliminar
                        </button>
                    </form>
                </div>
            </dialog>

        </div>

    </div>
</div>

<dialog id="externalGroupsDialog" class="m-auto w-full max-w-lg rounded-2xl border border-[#ede7df] bg-white p-0 shadow-xl backdrop:bg-black/40">
    <div class="space-y-3 p-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-[#191f26]">Administrar grupos de receptores externos</h3>
            <button type="button" id="btnCloseExternalGroups" class="text-lg font-bold leading-none text-[#585f69]" aria-label="Cerrar">&times;</button>
        </div>
        <div class="flex gap-2">
            <input type="text" id="newExternalGroupName" maxlength="255" autocomplete="off" placeholder="Nombre del nuevo grupo"
                data-store-url="{{ route('cola-revision.external-groups.store') }}"
                data-recipients-url="{{ route('cola-revision.external-groups.recipients', ['grupo' => '__GROUP__']) }}"
                class="min-w-0 flex-1 rounded-xl border border-[#ede7df] px-3 py-1.5 text-xs focus:outline-none focus:border-[#b3493b]">
            <button type="button" id="btnCreateExternalGroup" class="rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]">Crear grupo</button>
        </div>
        <div id="externalGroupsStatus" class="hidden text-[10px] text-[#585f69]" role="status" aria-live="polite"></div>
        <div id="externalGroupsList" class="max-h-80 space-y-2 overflow-y-auto"></div>
    </div>
</dialog>

@php
    $externalGroupsPayload = $externalGroups->map(fn ($group) => [
        'id' => $group->id,
        'nombre' => $group->nombre,
        'receptores' => $group->receptores->map(fn ($receptor) => ['id' => $receptor->id, 'dni' => $receptor->dni, 'nombre' => $receptor->nombre])->values(),
    ])->values();
@endphp
<script id="externalGroupsData" type="application/json">{!! json_encode($externalGroupsPayload, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pad = n => String(n).padStart(2, '0');
    const ARG_TIMEZONE = 'America/Argentina/Buenos_Aires';
    const argPartsFormatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: ARG_TIMEZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });

    function getMinScheduleParts() {
        const nextMinuteInstant = new Date(Math.floor(Date.now() / 60000) * 60000 + 60000);
        const parts = {};
        argPartsFormatter.formatToParts(nextMinuteInstant).forEach(p => {
            if (p.type !== 'literal') parts[p.type] = p.value;
        });
        const dateStr = `${parts.year}-${parts.month}-${parts.day}`;
        const hour = Number(parts.hour);
        const minute = Number(parts.minute);
        return {
            dateStr,
            hour,
            minute,
            isoStr: `${dateStr}T${pad(hour)}:${pad(minute)}`,
        };
    }

    function parseDateTimeParts(value) {
        const match = /^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})$/.exec((value || '').trim());
        if (!match) return null;
        return {
            dateStr: match[1],
            hour: match[2],
            minute: match[3],
        };
    }

    function createDateTimePicker({ hiddenInput, dateInput, hourSelect, minuteSelect }) {
        function sync(preferredValue = null) {
            const min = getMinScheduleParts();

            dateInput.min = min.dateStr;

            const parsed = preferredValue ? parseDateTimeParts(preferredValue) : null;
            if (parsed) {
                dateInput.value = parsed.dateStr;
                hourSelect.value = parsed.hour;
                minuteSelect.value = parsed.minute;
            } else if (!dateInput.value) {
                dateInput.value = min.dateStr;
                hourSelect.value = pad(min.hour);
                minuteSelect.value = pad(min.minute);
            }

            if (dateInput.value < min.dateStr) {
                dateInput.value = min.dateStr;
            }

            const isMinDay = dateInput.value === min.dateStr;
            Array.from(hourSelect.options).forEach(opt => {
                opt.disabled = isMinDay && Number(opt.value) < min.hour;
            });
            if (isMinDay && Number(hourSelect.value) < min.hour) {
                hourSelect.value = pad(min.hour);
            }

            const isMinHour = isMinDay && Number(hourSelect.value) === min.hour;
            Array.from(minuteSelect.options).forEach(opt => {
                opt.disabled = isMinHour && Number(opt.value) < min.minute;
            });
            if (isMinHour && Number(minuteSelect.value) < min.minute) {
                minuteSelect.value = pad(min.minute);
            }

            hiddenInput.value = `${dateInput.value}T${hourSelect.value}:${minuteSelect.value}`;
        }

        function isValid() {
            const val = (hiddenInput.value || '').trim();
            return parseDateTimeParts(val) !== null && val >= getMinScheduleParts().isoStr;
        }

        dateInput.addEventListener('change', () => sync());
        hourSelect.addEventListener('change', () => sync());
        minuteSelect.addEventListener('change', () => sync());

        return { sync, isValid };
    }

    // 1. Manejo de selección de filas en la grilla de notificaciones
    const rows = document.querySelectorAll('.notification-row');
    const btnReuseNotification = document.getElementById('btnReuseNotification');
    let selectedNotificationRow = null;
    const detailMetaBadge = document.getElementById('detailMetaBadge');
    const detailAttachments = document.getElementById('detailAttachments');
    const detailAttachmentsPlaceholder = document.getElementById('detailAttachmentsPlaceholder');
    const notificationDetailDialog = document.getElementById('notificationDetailDialog');
    const detailTitle = document.getElementById('detailTitle');
    const detailReason = document.getElementById('detailReason');
    const detailBody = document.getElementById('detailBody');
    const detailLinkWrapper = document.getElementById('detailLinkWrapper');
    const detailLinkAnchor = document.getElementById('detailLinkAnchor');
    const detailLinkActionText = document.getElementById('detailLinkActionText');
    const detailErrorWrapper = document.getElementById('detailErrorWrapper');
    const detailErrorList = document.getElementById('detailErrorList');
    const detailSender = document.getElementById('detailSender');
    const detailPriority = document.getElementById('detailPriority');
    const detailDate = document.getElementById('detailDate');
    const detailRecipients = document.getElementById('detailRecipients');
    const detailRecipientList = document.getElementById('detailRecipientList');
    const detailTrackingRecipientTotal = document.getElementById('detailTrackingRecipientTotal');
    const detailScheduleWrapper = document.getElementById('detailScheduleWrapper');
    const detailScheduleLabel = document.getElementById('detailScheduleLabel');
    const detailScheduleValue = document.getElementById('detailScheduleValue');
    const detailScheduledActions = document.getElementById('detailScheduledActions');
    const formSendNow = document.getElementById('formSendNow');
    const formCancelScheduled = document.getElementById('formCancelScheduled');
    const detailStateActions = document.getElementById('detailStateActions');
    const formAnnulNotification = document.getElementById('formAnnulNotification');
    const formDeleteNotification = document.getElementById('formDeleteNotification');
    const formReschedule = document.getElementById('formReschedule');
    const rescheduleInput = document.getElementById('rescheduleInput');
    const rescheduleFormWrapper = document.getElementById('rescheduleFormWrapper');
    const btnToggleReschedule = document.getElementById('btnToggleReschedule');
    let detailRequestId = 0;

    document.getElementById('btnCloseNotificationDetail').addEventListener('click', function() {
        notificationDetailDialog.close();
    });

    notificationDetailDialog.addEventListener('click', function(event) {
        if (event.target === notificationDetailDialog) notificationDetailDialog.close();
    });

    const reschedulePicker = createDateTimePicker({
        hiddenInput: rescheduleInput,
        dateInput: document.getElementById('rescheduleDateInput'),
        hourSelect: document.getElementById('rescheduleHourInput'),
        minuteSelect: document.getElementById('rescheduleMinuteInput'),
    });

    if (btnToggleReschedule) {
        btnToggleReschedule.addEventListener('click', function() {
            reschedulePicker.sync(rescheduleInput.value || null);
            rescheduleFormWrapper.classList.toggle('hidden');
        });
    }

    if (formReschedule) {
        formReschedule.addEventListener('submit', function(e) {
            if (!reschedulePicker.isValid()) {
                e.preventDefault();
                reschedulePicker.sync();
                alert('La fecha y hora debe ser al menos 1 minuto posterior a la hora actual.');
            }
        });
    }

    function safeHttpUrl(value) {
        try {
            const url = new URL(value, window.location.origin);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
        } catch (_) {
            return null;
        }
    }

    function renderAttachments(rawAttachments, legacyImage) {
        detailAttachments.replaceChildren();

        let attachments = [];
        try {
            const parsed = JSON.parse(rawAttachments || '[]');
            if (Array.isArray(parsed)) attachments = parsed;
        } catch (_) {
            attachments = [];
        }

        if (attachments.length === 0 && legacyImage) {
            attachments = [{
                type: 'file',
                url: legacyImage,
                name: 'Imagen adjunta',
                mime_type: 'image/jpeg',
            }];
        }

        let renderedCount = 0;
        attachments.forEach(attachment => {
            if (!attachment || attachment.type !== 'file') return;
            const url = safeHttpUrl(attachment.url);
            if (!url) return;

            const mimeType = String(attachment.mime_type || '').toLowerCase();
            const name = String(attachment.name || 'Archivo adjunto');
            const card = document.createElement('div');
            card.className = 'w-full rounded-lg bg-white p-2 text-[#191f26]';

            if (mimeType.startsWith('image/')) {
                const image = document.createElement('img');
                image.src = url;
                image.alt = name;
                image.loading = 'lazy';
                image.className = 'mx-auto max-h-[220px] w-auto rounded object-contain';
                card.appendChild(image);
            } else if (mimeType === 'video/mp4') {
                const video = document.createElement('video');
                video.controls = true;
                video.preload = 'metadata';
                video.className = 'w-full max-h-[220px] rounded';
                video.src = url;
                card.appendChild(video);
            } else if (mimeType === 'application/pdf') {
                const frame = document.createElement('iframe');
                frame.src = url;
                frame.title = name;
                frame.className = 'h-56 w-full rounded';
                card.appendChild(frame);
            } else {
                const link = document.createElement('a');
                link.href = url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.textContent = name;
                link.className = 'text-[11px] font-semibold text-[#b3493b] underline break-all';
                card.appendChild(link);
            }

            detailAttachments.appendChild(card);
            renderedCount++;
        });

        detailAttachmentsPlaceholder.classList.toggle('hidden', renderedCount > 0);
    }

    function loadRecipientDetails(row) {
        const requestId = ++detailRequestId;
        detailRecipientList.replaceChildren();
        detailTrackingRecipientTotal.textContent = 'Cargando métricas...';
        [
            'trackingSentCount',
            'trackingReceivedCount',
            'trackingOpenedCount',
            'trackingReadCount',
            'trackingSentPercentage',
            'trackingReceivedPercentage',
            'trackingOpenedPercentage',
            'trackingReadPercentage',
            'trackingSentConversion',
            'trackingReceivedConversion',
            'trackingOpenedConversion',
            'trackingReadConversion',
        ].forEach(id => {
            document.getElementById(id).textContent = '—';
        });
        const loadingItem = document.createElement('li');
        loadingItem.textContent = 'Cargando destinatarios...';
        detailRecipientList.appendChild(loadingItem);

        fetch(row.dataset.detailsUrl, { headers: { Accept: 'application/json' } })
            .then(response => {
                if (!response.ok) throw new Error(`Error HTTP ${response.status}`);
                return response.json();
            })
            .then(result => {
                if (requestId !== detailRequestId) return;
                const recipients = Array.isArray(result.recipients) ? result.recipients : [];
                renderTrackingMetrics(result.tracking);
                detailRecipientList.replaceChildren();
                if (recipients.length === 0) {
                    const emptyItem = document.createElement('li');
                    emptyItem.textContent = 'Sin destinatarios registrados.';
                    detailRecipientList.appendChild(emptyItem);
                    detailRecipients.textContent = '0 personas';
                    return;
                }

                recipients.forEach(recipient => {
                    const item = document.createElement('li');
                    const identifier = recipient.identifier ? ` · ${recipient.identifier}` : '';
                    item.textContent = `${recipient.name || 'Destinatario'}${identifier} (${recipient.type || 'interno'})`;
                    detailRecipientList.appendChild(item);
                });
                detailRecipients.textContent = `${recipients.length} personas`;
            })
            .catch(error => {
                if (requestId !== detailRequestId) return;
                detailRecipientList.replaceChildren();
                const errorItem = document.createElement('li');
                errorItem.textContent = 'No se pudo cargar la lista de destinatarios.';
                detailRecipientList.appendChild(errorItem);
                detailTrackingRecipientTotal.textContent = 'No se pudieron cargar las métricas.';
                console.error('Error al cargar los destinatarios de la notificación:', error);
            });
    }

    function renderTrackingMetrics(metrics) {
        const total = Number(metrics && metrics.recipients);
        detailTrackingRecipientTotal.textContent = `Sobre ${Number.isFinite(total) ? total : 0} destinatarios internos`;

        const stageElements = {
            sent: ['trackingSentCount', 'trackingSentPercentage', 'trackingSentConversion'],
            received: ['trackingReceivedCount', 'trackingReceivedPercentage', 'trackingReceivedConversion'],
            opened: ['trackingOpenedCount', 'trackingOpenedPercentage', 'trackingOpenedConversion'],
            read: ['trackingReadCount', 'trackingReadPercentage', 'trackingReadConversion'],
        };
        Object.entries(stageElements).forEach(([stageName, elementIds]) => {
            const stage = metrics && metrics.stages ? metrics.stages[stageName] : null;
            const count = Number(stage && stage.count);
            const percentage = Number(stage && stage.percentage);
            const conversion = Number(stage && stage.conversion_percentage);
            document.getElementById(elementIds[0]).textContent = Number.isFinite(count) ? String(count) : '0';
            document.getElementById(elementIds[1]).textContent = `${Number.isFinite(percentage) ? percentage.toFixed(1) : '0.0'}% total`;
            document.getElementById(elementIds[2]).textContent = `${Number.isFinite(conversion) ? conversion.toFixed(1) : '0.0'}% del paso previo`;
        });
    }

    function selectNotificationRow(row, openDialog = false) {
        selectedNotificationRow = row;
        btnReuseNotification.disabled = false;

        rows.forEach(r => {
            r.classList.remove('bg-[#faebe8]', 'font-bold', 'text-[#b3493b]');
            r.classList.add('hover:bg-[#fbf8f2]', 'text-[#2c333e]');
            const ind = r.querySelector('.indicator-cell');
            if (ind) ind.textContent = '>';
        });

        row.classList.remove('hover:bg-[#fbf8f2]', 'text-[#2c333e]');
        row.classList.add('bg-[#faebe8]', 'font-bold', 'text-[#b3493b]');
        const currentInd = row.querySelector('.indicator-cell');
        if (currentInd) currentInd.textContent = '»';

        const id = row.dataset.id;
        const date = row.dataset.date;
        const reason = row.dataset.reason;
        const body = row.dataset.body;
        const sender = row.dataset.sender;
        const priority = row.dataset.priority;
        const status = row.dataset.status;
        const image = row.dataset.image;
        const attachments = row.dataset.attachments || '[]';
        const recCount = row.dataset.recipientsCount;
        const linkUrl = row.dataset.linkUrl || '';
        const actionText = row.dataset.actionText || '';
        const scheduledAt = row.dataset.scheduledAt || '';
        const scheduledAtInput = row.dataset.scheduledAtInput || '';
        const sentAt = row.dataset.sentAt || '';
        const isScheduled = row.dataset.isScheduled === '1';

        detailTitle.textContent = row.dataset.title || reason || `Notificación #${id}`;
        detailMetaBadge.textContent = `#${id} - ${status}`;
        detailReason.textContent = reason;
        detailBody.textContent = body || 'Sin contenido de texto.';
        detailSender.textContent = sender;
        detailPriority.textContent = priority;
        detailDate.textContent = date;
        detailRecipients.textContent = `${recCount} personas`;
        loadRecipientDetails(row);
        if (openDialog && !notificationDetailDialog.open) notificationDetailDialog.showModal();

        if (linkUrl) {
            const safeLink = safeHttpUrl(linkUrl);
            if (safeLink) {
                detailLinkAnchor.href = safeLink;
                detailLinkAnchor.target = '_blank';
                detailLinkAnchor.rel = 'noopener noreferrer';
                detailLinkAnchor.textContent = linkUrl;
                detailLinkWrapper.classList.remove('hidden');
                if (actionText) {
                    detailLinkActionText.textContent = actionText;
                    detailLinkActionText.classList.remove('hidden');
                } else {
                    detailLinkActionText.classList.add('hidden');
                }
            } else {
                detailLinkAnchor.href = '#';
                detailLinkAnchor.textContent = '';
                detailLinkWrapper.classList.add('hidden');
                detailLinkActionText.classList.add('hidden');
            }
        } else {
            detailLinkAnchor.href = '#';
            detailLinkAnchor.textContent = '';
            detailLinkWrapper.classList.add('hidden');
            detailLinkActionText.classList.add('hidden');
        }

        let errorMessages = [];
        try {
            const parsedErrors = JSON.parse(row.dataset.errors || '[]');
            if (Array.isArray(parsedErrors)) {
                errorMessages = parsedErrors;
            }
        } catch (_) {
            errorMessages = [];
        }

        detailErrorList.innerHTML = '';
        if (errorMessages.length > 0) {
            errorMessages.forEach(msg => {
                const li = document.createElement('li');
                li.textContent = msg;
                detailErrorList.appendChild(li);
            });
            detailErrorWrapper.classList.remove('hidden');
        } else {
            detailErrorWrapper.classList.add('hidden');
        }

        if (isScheduled && scheduledAt) {
            detailScheduleLabel.textContent = 'Envío programado para:';
            detailScheduleValue.textContent = scheduledAt;
            detailScheduleWrapper.classList.remove('hidden');
        } else if (sentAt) {
            detailScheduleLabel.textContent = 'Enviada el:';
            detailScheduleValue.textContent = sentAt;
            detailScheduleWrapper.classList.remove('hidden');
        } else {
            detailScheduleWrapper.classList.add('hidden');
        }

        rescheduleFormWrapper.classList.add('hidden');
        if (isScheduled) {
            formSendNow.action = row.dataset.sendNowUrl || '';
            formCancelScheduled.action = row.dataset.cancelUrl || '';
            formReschedule.action = row.dataset.rescheduleUrl || '';
            reschedulePicker.sync(scheduledAtInput || null);
            detailScheduledActions.classList.remove('hidden');
        } else {
            detailScheduledActions.classList.add('hidden');
        }

        const canAnnul = [
            'Enviado correctamente',
            'Enviado con errores',
        ].includes(status);
        const canDelete = [
            'Cancelada',
            'No enviadas',
            'Sin dispositivos registrados',
            'Pendiente',
        ].includes(status);
        formAnnulNotification.action = row.dataset.annulUrl || '';
        formDeleteNotification.action = row.dataset.deleteUrl || '';
        formAnnulNotification.classList.toggle('hidden', !canAnnul);
        formDeleteNotification.classList.toggle('hidden', !canDelete);
        detailStateActions.classList.toggle('hidden', !canAnnul && !canDelete);

        renderAttachments(attachments, image);
    }

    rows.forEach(row => {
        row.addEventListener('click', function() {
            selectNotificationRow(this, true);
        });
    });

    if (rows.length > 0) {
        selectNotificationRow(rows[0]);
    }

    // 2. Lógica interactiva de enlace opcional y programación de envío
    const titleInput = document.getElementById('titleInput');
    const reasonInput = document.getElementById('reasonInput');
    const motivoIdInput = document.getElementById('motivoIdInput');
    const senderSelect = document.getElementById('senderSelect');
    const senderShowSectionInput = document.querySelector('input[name="sender_show_section"]');
    const notificationTemplateSelect = document.getElementById('notificationTemplateSelect');
    const formPrefillStatus = document.getElementById('formPrefillStatus');
    const linkUrlInput = document.getElementById('linkUrlInput');
    const actionTextInput = document.getElementById('actionTextInput');
    const actionTextWrapper = document.getElementById('actionTextWrapper');
    const attachmentsInput = document.getElementById('attachmentsInput');
    const attachmentDraftList = document.getElementById('attachmentDraftList');
    const selectedFiles = [];
    let preloadedAttachments = [];
    const reusedAttachmentInputs = document.getElementById('reusedAttachmentInputs');
    const allowedMimeMap = JSON.parse(attachmentsInput.dataset.mimeMap || '{}');
    const maxAttachmentFiles = Number(attachmentsInput.dataset.maxFiles);
    const maxFileSizeBytes = Number(attachmentsInput.dataset.maxFileSizeBytes);
    const maxTotalSizeBytes = Number(attachmentsInput.dataset.maxTotalSizeBytes);
    const sendModeRadios = document.querySelectorAll('input[name="send_mode"]');
    const scheduleFieldsWrapper = document.getElementById('scheduleFieldsWrapper');
    const scheduledAtInput = document.getElementById('scheduledAtInput');
    const submitActionLabel = document.getElementById('submitActionLabel');

    const scheduledDateInput = document.getElementById('scheduledDateInput');
    const schedulePicker = createDateTimePicker({
        hiddenInput: scheduledAtInput,
        dateInput: scheduledDateInput,
        hourSelect: document.getElementById('scheduledHourInput'),
        minuteSelect: document.getElementById('scheduledMinuteInput'),
    });

    function syncLinkFields() {
        const hasLink = (linkUrlInput.value || '').trim().length > 0;
        actionTextWrapper.classList.toggle('hidden', !hasLink);
    }

    function showPrefillStatus(message, isError = false) {
        formPrefillStatus.textContent = message;
        formPrefillStatus.classList.toggle('hidden', !message);
        formPrefillStatus.classList.toggle('text-[#b3493b]', isError);
        formPrefillStatus.classList.toggle('text-[#585f69]', !isError);
    }

    function applyFormContent(data) {
        titleInput.value = data.title || '';
        reasonInput.value = data.reason || '';
        motivoIdInput.value = data.motivo_id ? String(data.motivo_id) : '';
        senderSelect.value = data.sender || '';
        senderShowSectionInput.checked = Boolean(data.sender_show_section);
        document.querySelectorAll('input[name="priority"]').forEach(input => {
            input.checked = input.value === String(data.priority || 'normal').toLowerCase();
        });
        const linkUrl = data.url || data.link_url || '';
        const buttonText = data.button_text || data.action_text || '';
        linkUrlInput.value = linkUrl;
        actionTextInput.value = buttonText === linkUrl ? '' : buttonText;
        syncLinkFields();
        preloadedAttachments = (Array.isArray(data.attachments) ? data.attachments : [])
            .filter(attachment => attachment && attachment.path);
        renderDraftAttachments();
    }

    let prefillRequestId = 0;
    motivoIdInput.addEventListener('change', async function() {
        const motivoId = this.value;
        const requestId = ++prefillRequestId;
        notificationTemplateSelect.value = '';
        if (!motivoId) {
            showPrefillStatus('');
            return;
        }

        const selectedOption = this.selectedOptions[0];
        reasonInput.value = selectedOption.dataset.description || '';
        showPrefillStatus('Buscando la última notificación enviada para este motivo...');

        try {
            const url = motivoIdInput.dataset.latestUrl.replace('__MOTIVO__', encodeURIComponent(motivoId));
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Error HTTP ${response.status}`);
            const result = await response.json();
            if (requestId !== prefillRequestId) return;

            if (result.notification) {
                applyFormContent(result.notification);
                motivoIdInput.value = motivoId;
                showPrefillStatus('Se cargó la última versión enviada de este motivo.');
            } else {
                showPrefillStatus('No hay notificaciones enviadas asociadas a este motivo.');
            }
        } catch (error) {
            if (requestId !== prefillRequestId) return;
            showPrefillStatus('No se pudo consultar la última notificación. Intenta nuevamente.', true);
            console.error('Error al cargar la última notificación por motivo:', error);
        }
    });

    document.getElementById('btnApplyNotificationTemplate').addEventListener('click', async function() {
        const templateId = notificationTemplateSelect.value;
        if (!templateId) {
            showPrefillStatus('Selecciona una plantilla para cargar.', true);
            return;
        }

        const requestId = ++prefillRequestId;
        showPrefillStatus('Cargando plantilla...');
        try {
            const url = notificationTemplateSelect.dataset.templateUrl.replace('__TEMPLATE__', encodeURIComponent(templateId));
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Error HTTP ${response.status}`);
            const template = await response.json();
            if (requestId !== prefillRequestId) return;
            applyFormContent(template);
            showPrefillStatus('Plantilla cargada. Revisa y completa los destinatarios.');
        } catch (error) {
            if (requestId !== prefillRequestId) return;
            showPrefillStatus('No se pudo cargar la plantilla. Intenta nuevamente.', true);
            console.error('Error al cargar plantilla de notificación:', error);
        }
    });

    function syncAttachmentInput() {
        const transfer = new DataTransfer();
        selectedFiles.forEach(file => transfer.items.add(file));
        attachmentsInput.files = transfer.files;
    }

    function formatFileSize(bytes) {
        return bytes >= 1024 * 1024
            ? `${(bytes / (1024 * 1024)).toFixed(1)} MB`
            : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    function renderDraftAttachments() {
        attachmentDraftList.replaceChildren();
        reusedAttachmentInputs.replaceChildren();

        preloadedAttachments.forEach((attachment, index) => {
            ['path', 'name'].forEach(field => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = `reused_attachments[${index}][${field}]`;
                hidden.value = attachment[field] || '';
                reusedAttachmentInputs.appendChild(hidden);
            });
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-lg border border-[#ede7df] bg-white px-2.5 py-1.5 text-[10px]';
            const label = document.createElement('span');
            label.className = 'min-w-0 truncate text-[#585f69]';
            label.textContent = `${attachment.name || attachment.path} · adjunto original`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 font-bold text-[#b3493b] hover:underline';
            remove.textContent = 'Quitar';
            remove.setAttribute('aria-label', `Quitar ${attachment.name || attachment.path}`);
            remove.addEventListener('click', () => {
                preloadedAttachments.splice(index, 1);
                renderDraftAttachments();
            });
            row.append(label, remove);
            attachmentDraftList.appendChild(row);
        });

        selectedFiles.forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-lg border border-[#ede7df] bg-white px-2.5 py-1.5 text-[10px]';
            const label = document.createElement('span');
            label.className = 'min-w-0 truncate text-[#585f69]';
            label.textContent = `${file.name} · ${formatFileSize(file.size)}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 font-bold text-[#b3493b] hover:underline';
            remove.textContent = 'Quitar';
            remove.setAttribute('aria-label', `Quitar ${file.name}`);
            remove.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncAttachmentInput();
                renderDraftAttachments();
            });
            row.append(label, remove);
            attachmentDraftList.appendChild(row);
        });

        const linkUrl = (linkUrlInput.value || '').trim();
        if (linkUrl) {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-lg border border-[#ede7df] bg-white px-2.5 py-1.5 text-[10px]';
            const label = document.createElement('span');
            label.className = 'min-w-0 truncate text-[#585f69]';
            label.textContent = `Enlace: ${actionTextInput.value.trim() || linkUrl}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 font-bold text-[#b3493b] hover:underline';
            remove.textContent = 'Quitar';
            remove.setAttribute('aria-label', 'Quitar enlace adjunto');
            remove.addEventListener('click', () => {
                linkUrlInput.value = '';
                actionTextInput.value = '';
                syncLinkFields();
                renderDraftAttachments();
            });
            row.append(label, remove);
            attachmentDraftList.appendChild(row);
        }
    }

    attachmentsInput.addEventListener('change', function() {
        const rejected = [];
        Array.from(attachmentsInput.files || []).forEach(file => {
            const extension = file.name.split('.').pop().toLowerCase();
            const allowedMimes = allowedMimeMap[extension] || [];
            if (!file.type || !allowedMimes.includes(file.type.toLowerCase())) {
                rejected.push(`${file.name}: tipo de archivo no permitido.`);
                return;
            }
            if (file.size > maxFileSizeBytes) {
                rejected.push(`${file.name}: supera el máximo de ${formatFileSize(maxFileSizeBytes)}.`);
                return;
            }
            const duplicate = selectedFiles.some(existing =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
            );
            if (duplicate) return;
            if (selectedFiles.length + preloadedAttachments.length >= maxAttachmentFiles) {
                rejected.push(`Solo se permiten ${maxAttachmentFiles} archivos.`);
                return;
            }
            const currentTotalSize = selectedFiles.reduce((total, existing) => total + existing.size, 0);
            if (currentTotalSize + file.size > maxTotalSizeBytes) {
                rejected.push(`Los adjuntos superan el máximo total de ${formatFileSize(maxTotalSizeBytes)}.`);
                return;
            }
            selectedFiles.push(file);
        });

        syncAttachmentInput();
        renderDraftAttachments();
        if (rejected.length > 0) alert(rejected.join('\n'));
    });

    function syncSendMode() {
        const checkedRadio = document.querySelector('input[name="send_mode"]:checked');
        const isSchedule = checkedRadio && checkedRadio.value === 'schedule';
        scheduleFieldsWrapper.classList.toggle('hidden', !isSchedule);
        scheduledDateInput.required = isSchedule;
        if (isSchedule) {
            schedulePicker.sync(scheduledAtInput.value || null);
        }
        submitActionLabel.textContent = isSchedule ? 'Programar' : 'Enviar';
    }

    linkUrlInput.addEventListener('input', function() {
        syncLinkFields();
        renderDraftAttachments();
    });
    actionTextInput.addEventListener('input', renderDraftAttachments);
    sendModeRadios.forEach(r => r.addEventListener('change', syncSendMode));
    syncLinkFields();
    renderDraftAttachments();
    syncSendMode();

    // 3. Lógica interactiva de los Filtros de Destinatarios ("Para")
    const checkboxes = document.querySelectorAll('.recipient-checkbox');
    const employeeRows = document.querySelectorAll('.employee-row');
    let externalCheckboxes = document.querySelectorAll('.external-recipient-checkbox');
    let externalRows = document.querySelectorAll('.external-recipient-row');
    const externalRecipientsTableBody = document.getElementById('externalRecipientsTableBody');
    function refreshExternalNodes() {
        externalCheckboxes = document.querySelectorAll('.external-recipient-checkbox');
        externalRows = document.querySelectorAll('.external-recipient-row');
    }
    const externalRecipientsDetails = document.getElementById('externalRecipientsDetails');
    const manualDniInput = document.getElementById('manualDniInput');
    const manualDniSelections = document.getElementById('manualDniSelections');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const submitCountLabel = document.getElementById('submitCountLabel');

    function updateSelectedCount() {
        const externalDnis = new Set();
        document.querySelectorAll('.external-recipient-checkbox:checked').forEach(checkbox => {
            externalDnis.add(checkbox.closest('.external-recipient-row').dataset.dni);
        });
        manualDniSelections.querySelectorAll('input[name="manual_dnis[]"]').forEach(input => {
            externalDnis.add(input.dataset.dni);
        });
        const checkedCount = document.querySelectorAll('.recipient-checkbox:checked').length + externalDnis.size;
        selectedCountBadge.textContent = `${checkedCount} sel`;
        submitCountLabel.textContent = `${checkedCount}`;
        return checkedCount;
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });
    externalRecipientsTableBody.addEventListener('change', function(event) {
        if (event.target.classList.contains('external-recipient-checkbox')) updateSelectedCount();
    });

    document.getElementById('btnAddManualDni').addEventListener('click', function() {
        const dni = manualDniInput.value.trim();
        if (!/^[0-9]{6,12}$/.test(dni)) {
            alert('Ingresa un DNI válido, solo con números.');
            return;
        }

        const existingRecipient = Array.from(externalRows).find(row => row.dataset.dni === dni);
        if (existingRecipient) {
            existingRecipient.querySelector('.external-recipient-checkbox').checked = true;
        } else {
            const duplicate = Array.from(manualDniSelections.querySelectorAll('input[name="manual_dnis[]"]'))
                .some(input => input.dataset.dni === dni);
            if (!duplicate) {
                const chip = document.createElement('span');
                chip.className = 'manual-dni-chip inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] text-[#585f69]';
                chip.dataset.dni = dni;
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'manual_dnis[]';
                hiddenInput.value = dni;
                hiddenInput.dataset.dni = dni;
                const label = document.createTextNode(`DNI ${dni}`);
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'remove-manual-dni font-bold text-[#b3493b]';
                remove.textContent = '×';
                remove.setAttribute('aria-label', `Quitar DNI ${dni}`);
                chip.append(hiddenInput, label, remove);
                manualDniSelections.appendChild(chip);
            }
        }

        manualDniInput.value = '';
        updateSelectedCount();
    });

    manualDniInput.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            document.getElementById('btnAddManualDni').click();
        }
    });

    manualDniSelections.addEventListener('click', function(event) {
        const removeButton = event.target.closest('.remove-manual-dni');
        if (removeButton) {
            removeButton.closest('.manual-dni-chip').remove();
            updateSelectedCount();
        }
    });

    function csrfToken() {
        return document.querySelector('#notificationForm input[name="_token"]').value;
    }

    function firstErrorMessage(result) {
        const errors = result && result.errors ? Object.values(result.errors).flat() : [];
        return errors[0] || (result && result.message) || 'Ocurrió un error inesperado.';
    }

    document.getElementById('btnAddExternalGroups').addEventListener('click', function() {
        Array.from(document.getElementById('externalGroupSelect').selectedOptions).forEach(option => {
            if (!option.value) return;
            let recipientIds = [];
            try {
                recipientIds = JSON.parse(option.dataset.recipientIds || '[]');
            } catch (_) {
                recipientIds = [];
            }
            recipientIds.forEach(id => {
                const checkbox = Array.from(externalCheckboxes).find(candidate => candidate.value === String(id));
                if (checkbox) checkbox.checked = true;
            });
        });
        document.getElementById('externalGroupSelect').value = '';
        updateSelectedCount();
    });

    const externalGroupsDialog = document.getElementById('externalGroupsDialog');
    const externalGroupsList = document.getElementById('externalGroupsList');
    const externalGroupsStatus = document.getElementById('externalGroupsStatus');
    const newExternalGroupName = document.getElementById('newExternalGroupName');
    const externalGroupSelectEl = document.getElementById('externalGroupSelect');
    const externalGroups = JSON.parse(document.getElementById('externalGroupsData').textContent || '[]');

    function showGroupsStatus(message, isError = false) {
        externalGroupsStatus.textContent = message;
        externalGroupsStatus.classList.toggle('hidden', !message);
        externalGroupsStatus.classList.toggle('text-[#b3493b]', isError);
    }

    function syncGroupOption(group) {
        let option = Array.from(externalGroupSelectEl.options).find(candidate => candidate.value === String(group.id));
        if (!option) {
            option = document.createElement('option');
            option.value = String(group.id);
            externalGroupSelectEl.appendChild(option);
        }
        option.dataset.recipientIds = JSON.stringify(group.receptores.map(receptor => receptor.id));
        option.textContent = `${group.nombre} (${group.receptores.length})`;
    }

    function appendExternalRecipientRow(receptor, groupName) {
        const exists = Array.from(externalRows).some(row => row.dataset.dni === receptor.dni);
        if (exists) {
            const row = Array.from(externalRows).find(candidate => candidate.dataset.dni === receptor.dni);
            row.querySelector('.text-\\[9px\\]').textContent = groupName;
            return;
        }
        const row = document.createElement('label');
        row.className = 'external-recipient-row flex items-center justify-between gap-2 px-3 py-2 hover:bg-[#fbf8f2] cursor-pointer';
        row.dataset.dni = receptor.dni;
        row.dataset.name = receptor.nombre;
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'external_recipients[]';
        checkbox.value = String(receptor.id);
        checkbox.className = 'external-recipient-checkbox w-3.5 h-3.5 text-[#b3493b] rounded border-gray-300 focus:ring-0';
        const text = document.createElement('span');
        text.className = 'min-w-0 flex-1 truncate text-[11px] text-[#191f26]';
        const dni = document.createElement('span');
        dni.className = 'font-mono font-bold text-[#b3493b]';
        dni.textContent = receptor.dni;
        const groupLabel = document.createElement('span');
        groupLabel.className = 'block text-[9px] text-[#707680]';
        groupLabel.textContent = groupName;
        text.append(dni, ` · ${receptor.nombre}`, groupLabel);
        row.append(checkbox, text);
        const emptyNotice = externalRecipientsTableBody.querySelector('p');
        if (emptyNotice) emptyNotice.remove();
        externalRecipientsTableBody.appendChild(row);
        refreshExternalNodes();
    }

    function renderExternalGroups() {
        externalGroupsList.replaceChildren();
        if (externalGroups.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-[10px] text-[#707680]';
            empty.textContent = 'Todavía no hay grupos creados.';
            externalGroupsList.appendChild(empty);
            return;
        }
        externalGroups.forEach(group => {
            const details = document.createElement('details');
            details.className = 'rounded-xl border border-[#ede7df] bg-[#fbf8f2]';
            details.dataset.groupId = String(group.id);
            const summary = document.createElement('summary');
            summary.className = 'cursor-pointer px-3 py-2 text-[11px] font-bold text-[#585f69]';
            summary.textContent = `${group.nombre} (${group.receptores.length})`;
            const body = document.createElement('div');
            body.className = 'space-y-2 px-3 pb-3';
            const members = document.createElement('p');
            members.className = 'break-words text-[10px] text-[#585f69]';
            members.textContent = group.receptores.length
                ? group.receptores.map(receptor => receptor.dni).join(', ')
                : 'Sin integrantes.';
            const textarea = document.createElement('textarea');
            textarea.rows = 3;
            textarea.placeholder = 'DNIs separados por comas o saltos de línea';
            textarea.className = 'w-full rounded-xl border border-[#ede7df] bg-white px-3 py-1.5 text-xs focus:outline-none focus:border-[#b3493b]';
            const addButton = document.createElement('button');
            addButton.type = 'button';
            addButton.className = 'rounded-xl bg-[#faebe8] px-3 py-1.5 text-[10px] font-bold text-[#b3493b]';
            addButton.textContent = 'Cargar DNIs';
            addButton.addEventListener('click', () => addDnisToGroup(group, textarea, details));
            body.append(members, textarea, addButton);
            details.append(summary, body);
            externalGroupsList.appendChild(details);
        });
    }

    async function addDnisToGroup(group, textarea, details) {
        const dnis = textarea.value.trim();
        if (!dnis) {
            showGroupsStatus('Ingresa al menos un DNI.', true);
            return;
        }
        try {
            const url = newExternalGroupName.dataset.recipientsUrl.replace('__GROUP__', encodeURIComponent(group.id));
            const response = await fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ dnis }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(firstErrorMessage(result));
            group.receptores = result.group.receptores;
            syncGroupOption(group);
            result.added.forEach(receptor => appendExternalRecipientRow(receptor, group.nombre));
            renderExternalGroups();
            const reopened = externalGroupsList.querySelector(`details[data-group-id="${group.id}"]`);
            if (reopened) reopened.open = true;
            showGroupsStatus(result.invalid.length
                ? `Se cargaron ${result.added.length} DNIs. Ignorados por formato inválido: ${result.invalid.join(', ')}`
                : `Se cargaron ${result.added.length} DNIs.`);
        } catch (error) {
            showGroupsStatus(error.message, true);
        }
    }

    document.getElementById('btnManageExternalGroups').addEventListener('click', function() {
        showGroupsStatus('');
        renderExternalGroups();
        externalGroupsDialog.showModal();
    });
    document.getElementById('btnCloseExternalGroups').addEventListener('click', () => externalGroupsDialog.close());

    document.getElementById('btnCreateExternalGroup').addEventListener('click', async function() {
        const nombre = newExternalGroupName.value.trim();
        if (!nombre) {
            showGroupsStatus('Ingresa un nombre para el grupo.', true);
            return;
        }
        try {
            const response = await fetch(newExternalGroupName.dataset.storeUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ nombre }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(firstErrorMessage(result));
            externalGroups.push(result);
            syncGroupOption(result);
            newExternalGroupName.value = '';
            renderExternalGroups();
            showGroupsStatus('Grupo creado.');
        } catch (error) {
            showGroupsStatus(error.message, true);
        }
    });

    // Modos de filtro (Cargo Sap, Sección, Legajo)
    const filterRadios = document.querySelectorAll('input[name="filterMode"]');
    const blockCargo = document.getElementById('filterBlockCargo');
    const blockSeccion = document.getElementById('filterBlockSeccion');
    const blockLegajo = document.getElementById('filterBlockLegajo');
    const blockEmpresa = document.getElementById('filterBlockEmpresa');
    const blockLider = document.getElementById('filterBlockLider');

    function highlightActiveFilterMode() {
        const activeMode = document.querySelector('input[name="filterMode"]:checked').value;
        [blockCargo, blockSeccion, blockLegajo, blockEmpresa].forEach(block => {
            block.classList.toggle('hidden', activeMode === 'lider');
        });
        blockCargo.classList.toggle('opacity-40', activeMode !== 'cargo');
        blockSeccion.classList.toggle('opacity-40', activeMode !== 'seccion');
        blockLegajo.classList.toggle('opacity-40', activeMode !== 'legajo');
        blockEmpresa.classList.toggle('opacity-40', activeMode !== 'empresa');
        blockLider.classList.toggle('opacity-40', activeMode !== 'lider');
    }

    filterRadios.forEach(radio => {
        radio.addEventListener('change', highlightActiveFilterMode);
    });
    highlightActiveFilterMode();

    function isVisible(row) {
        return row.style.display !== 'none';
    }

    function checkRows(predicate, checked = true) {
        employeeRows.forEach(row => {
            if (predicate(row)) {
                const cb = row.querySelector('.recipient-checkbox');
                if (cb) cb.checked = checked;
            }
        });
        updateSelectedCount();
    }

    const bulkFilters = [];
    function toggleBulk(checkbox, predicate) {
        if (!bulkFilters.some(filter => filter.checkbox === checkbox)) {
            bulkFilters.push({ checkbox, predicate });
        }
        if (checkbox.checked) {
            checkRows(predicate, true);
            return;
        }
        const stillCovering = bulkFilters.filter(filter => filter.checkbox.checked);
        checkRows(row => predicate(row) && !stillCovering.some(filter => filter.predicate(row)), false);
    }

    function isLeaderRow(row) {
        const cargo = (row.dataset.cargo || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        return cargo.includes('lider de sucursal');
    }

    // Checkbox "Todos los Cargos Sap"
    const checkAllCargos = document.getElementById('checkAllCargos');
    const selectCargo = document.getElementById('selectCargo');
    checkAllCargos.addEventListener('change', function() {
        selectCargo.value = '';
        toggleBulk(checkAllCargos, row => (row.dataset.cargo || '') !== '');
    });

    selectCargo.addEventListener('change', function() {
        checkAllCargos.checked = false;
        const val = this.value;
        if (val) checkRows(row => row.dataset.cargo === val);
    });

    // Checkbox "Todas las Secciones"
    const checkAllSecciones = document.getElementById('checkAllSecciones');
    const selectSeccion = document.getElementById('selectSeccion');
    checkAllSecciones.addEventListener('change', function() {
        selectSeccion.value = '';
        toggleBulk(checkAllSecciones, row => (row.dataset.seccion || '') !== '');
    });

    selectSeccion.addEventListener('change', function() {
        checkAllSecciones.checked = false;
        const val = this.value;
        if (val) checkRows(row => row.dataset.seccion === val);
    });

    const checkAllEmpresas = document.getElementById('checkAllEmpresas');
    const selectEmpresa = document.getElementById('selectEmpresa');
    checkAllEmpresas.addEventListener('change', function() {
        selectEmpresa.value = '';
        toggleBulk(checkAllEmpresas, row => (row.dataset.empresa || '') !== '');
    });

    selectEmpresa.addEventListener('change', function() {
        checkAllEmpresas.checked = false;
        const val = this.value;
        if (val) checkRows(row => row.dataset.empresa === val);
    });

    const checkAllLideres = document.getElementById('checkAllLideres');
    checkAllLideres.addEventListener('change', function() {
        toggleBulk(checkAllLideres, isLeaderRow);
    });

    const leaderListSelect = document.getElementById('leaderListSelect');
    document.getElementById('btnLoadLeaderList').addEventListener('click', function() {
        const option = leaderListSelect.selectedOptions[0];
        if (!option || !option.value) {
            alert('Selecciona una lista de líderes para cargar.');
            return;
        }
        let userIds = [];
        try {
            userIds = JSON.parse(option.dataset.userIds || '[]').map(String);
        } catch (_) {
            userIds = [];
        }
        checkRows(row => userIds.includes(row.dataset.id));
    });

    document.getElementById('btnSaveLeaderList').addEventListener('click', async function() {
        const nameInput = document.getElementById('leaderListName');
        const nombre = nameInput.value.trim();
        const userIds = Array.from(document.querySelectorAll('.recipient-checkbox:checked')).map(cb => Number(cb.value));
        if (!nombre) {
            alert('Ingresa un nombre para la lista.');
            return;
        }
        if (userIds.length === 0) {
            alert('Selecciona al menos un destinatario interno para guardar la lista.');
            return;
        }
        try {
            const response = await fetch(nameInput.dataset.storeUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ nombre, user_ids: userIds }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(firstErrorMessage(result));
            const option = document.createElement('option');
            option.value = String(result.id);
            option.dataset.userIds = JSON.stringify(result.user_ids);
            option.textContent = `${result.nombre} (${result.user_ids.length})`;
            leaderListSelect.appendChild(option);
            leaderListSelect.value = option.value;
            nameInput.value = '';
        } catch (error) {
            alert(error.message || 'No se pudo guardar la lista.');
        }
    });

    // Checkbox "Todos los Legajos" y búsqueda rápida
    const checkAllLegajos = document.getElementById('checkAllLegajos');
    const inputSearchLegajo = document.getElementById('inputSearchLegajo');
    checkAllLegajos.addEventListener('change', function() {
        checkRows(isVisible, this.checked);
    });

    inputSearchLegajo.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        checkAllLegajos.checked = false;
        employeeRows.forEach(row => {
            const legajo = (row.dataset.legajo || '').toLowerCase();
            const name = (row.dataset.name || '').toLowerCase();
            const cargo = (row.dataset.cargo || '').toLowerCase();
            const match = legajo.includes(q) || name.includes(q) || cargo.includes(q);
            row.style.display = match ? 'flex' : 'none';
        });
    });

    document.getElementById('btnFilterLink').addEventListener('click', function() {
        const activeMode = document.querySelector('input[name="filterMode"]:checked').value;
        if (activeMode === 'cargo' && selectCargo.value) {
            checkRows(row => row.dataset.cargo === selectCargo.value);
        } else if (activeMode === 'seccion' && selectSeccion.value) {
            checkRows(row => row.dataset.seccion === selectSeccion.value);
        } else if (activeMode === 'empresa' && selectEmpresa.value) {
            checkRows(row => row.dataset.empresa === selectEmpresa.value);
        } else if (activeMode === 'lider') {
            checkRows(isLeaderRow);
        } else if (activeMode === 'legajo') {
            checkRows(isVisible);
        }
    });

    // Botones de acción rápida: Limpiar y Seleccionar todos visibles
    document.getElementById('btnClearSelection').addEventListener('click', function() {
        checkboxes.forEach(cb => cb.checked = false);
        externalCheckboxes.forEach(cb => cb.checked = false);
        manualDniSelections.replaceChildren();
        checkAllCargos.checked = false;
        checkAllSecciones.checked = false;
        checkAllLegajos.checked = false;
        checkAllEmpresas.checked = false;
        checkAllLideres.checked = false;
        selectCargo.value = '';
        selectSeccion.value = '';
        selectEmpresa.value = '';
        inputSearchLegajo.value = '';
        employeeRows.forEach(row => row.style.display = 'flex');
        updateSelectedCount();
    });

    document.getElementById('btnSelectAllVisible').addEventListener('click', function() {
        checkRows(isVisible);
        if (externalRecipientsDetails.open) {
            externalRows.forEach(row => {
                if (isVisible(row)) row.querySelector('.external-recipient-checkbox').checked = true;
            });
        }
        updateSelectedCount();
    });

    btnReuseNotification.addEventListener('click', function() {
        if (!selectedNotificationRow) return;

        prefillRequestId++;
        applyFormContent({
            title: selectedNotificationRow.dataset.title || '',
            motivo_id: selectedNotificationRow.dataset.motivoId || '',
            reason: selectedNotificationRow.dataset.reason || '',
            body: selectedNotificationRow.dataset.body || '',
            sender: selectedNotificationRow.dataset.sender || '',
            sender_show_section: selectedNotificationRow.dataset.senderShowSection === '1',
            priority: (selectedNotificationRow.dataset.priority || 'normal').toLowerCase(),
            link_url: selectedNotificationRow.dataset.linkUrl || '',
            action_text: selectedNotificationRow.dataset.actionText || '',
            attachments: JSON.parse(selectedNotificationRow.dataset.attachments || '[]'),
        });
        document.getElementById('btnClearSelection').click();
        notificationTemplateSelect.value = '';
        selectedFiles.splice(0, selectedFiles.length);
        syncAttachmentInput();
        renderDraftAttachments();

        const sendNow = Array.from(sendModeRadios).find(radio => radio.value === 'now');
        if (sendNow) sendNow.checked = true;
        document.getElementById('scheduledAtInput').value = '';
        syncSendMode();

        const dateInput = document.getElementById('notification_date');
        const localDate = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        dateInput.value = localDate;

        if (notificationDetailDialog.open) notificationDetailDialog.close();
        showPrefillStatus('Contenido y adjuntos reutilizados. Confirma los datos y selecciona nuevamente los destinatarios.');
        document.getElementById('notificationForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
        titleInput.focus();
    });

    // Validación antes del envío y estado de carga
    document.getElementById('notificationForm').addEventListener('submit', function(e) {
        const isTemplateSubmit = e.submitter && e.submitter.hasAttribute('data-template-submit');
        if (isTemplateSubmit) {
            if (!document.getElementById('templateNameInput').value.trim()) {
                e.preventDefault();
                alert('Ingresa un nombre para guardar la plantilla.');
                document.getElementById('templateNameInput').focus();
            }
            return;
        }

        const checkedCount = updateSelectedCount();
        if (checkedCount === 0) {
            e.preventDefault();
            alert('Debes seleccionar al menos un destinatario interno o externo antes de enviar la notificación.');
            return;
        }

        const checkedMode = document.querySelector('input[name="send_mode"]:checked');
        const isSchedule = checkedMode && checkedMode.value === 'schedule';

        if (isSchedule) {
            if (!schedulePicker.isValid()) {
                e.preventDefault();
                schedulePicker.sync();
                alert('Seleccioná una fecha y hora al menos 1 minuto posterior a la hora actual.');
                return;
            }
        }

        const btnSubmit = document.getElementById('btnSubmitNotification');
        const iconIdle = document.getElementById('submitIconIdle');
        const spinner = document.getElementById('submitSpinner');
        const btnText = document.getElementById('submitBtnText');

        btnSubmit.disabled = true;
        iconIdle.classList.add('hidden');
        spinner.classList.remove('hidden');
        btnText.textContent = isSchedule ? 'Programando notificación...' : 'Enviando notificación...';
    });

    updateSelectedCount();
    const preselectedTemplate = new URLSearchParams(window.location.search).get('plantilla');
    if (preselectedTemplate) {
        notificationTemplateSelect.value = preselectedTemplate;
        document.getElementById('btnApplyNotificationTemplate').click();
    }
    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>
@endsection
