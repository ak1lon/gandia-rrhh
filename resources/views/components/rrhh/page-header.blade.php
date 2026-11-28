@props([
    'titulo',
    'subtitulo' => null,
    'migas' => [],
    'empleadosSelector' => [],
    'rutaSalida' => null,
    'etiquetaSalida' => 'Salir',
])

<div class="bg-white rounded-2xl border border-[#ede7df] shadow-sm px-5 py-4 mb-5">
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="min-w-0">
            @if(count($migas) > 0)
                <nav class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-[#707680] mb-1">
                    @foreach($migas as $indice => $miga)
                        @if($indice > 0)
                            <i data-lucide="chevron-right" class="w-3 h-3 text-gray-400"></i>
                        @endif
                        @if(!empty($miga['url']))
                            <a href="{{ $miga['url'] }}" class="hover:text-[#b3493b] transition">{{ $miga['label'] }}</a>
                        @else
                            <span class="text-[#191f26] font-bold">{{ $miga['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif

            <div class="flex items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191f26] tracking-tight truncate">{{ $titulo }}</h1>
                <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#fbf8f2] text-[#707680] border border-[#ede7df]">
                    RRHHGandia
                </span>
            </div>

            @if($subtitulo)
                <p class="text-xs text-[#707680] font-medium mt-0.5">{{ $subtitulo }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if(count($empleadosSelector) > 0)
                <div class="relative w-full sm:w-80">
                    <i data-lucide="user-search" class="w-3.5 h-3.5 text-[#b3493b] absolute left-3 top-2.5 pointer-events-none"></i>
                    <select
                        aria-label="Selecciona el empleado y mira su historial"
                        onchange="if (this.value) { window.location.href = this.value; }"
                        class="w-full pl-8 pr-8 py-2 text-xs font-semibold bg-[#faf7f2] border border-[#ede7df] rounded-xl text-[#191f26] hover:border-[#c5c0b8] focus:outline-none focus:border-[#b3493b] appearance-none cursor-pointer transition">
                        <option value="">Selecciona el empleado y mira su historial...</option>
                        @foreach($empleadosSelector as $emp)
                            <option value="{{ route('rrhh.legajo.consulta', ['legajo' => $emp['legajo'], 'origen' => 'gerencia']) }}">
                                #{{ $emp['legajo'] }} — {{ $emp['nombre_completo'] }} ({{ $emp['cargo'] }})
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-500 absolute right-3 top-2.5 pointer-events-none"></i>
                </div>
            @endif

            {{ $acciones ?? '' }}

            @if($rutaSalida)
                <a href="{{ $rutaSalida }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#191f26] hover:bg-[#28323c] text-white text-xs font-bold shadow-sm transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>{{ $etiquetaSalida }}</span>
                </a>
            @endif
        </div>
    </div>
</div>
