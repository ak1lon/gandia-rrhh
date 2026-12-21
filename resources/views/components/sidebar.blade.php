<aside class="w-full lg:w-72 bg-[#1b2229] text-[#9ca3af] flex flex-col justify-between p-6 shrink-0 border-r border-[#262f38] h-auto lg:h-screen overflow-y-auto">
    <div>

        <div class="mb-8 pl-2">
            <div class="flex items-center gap-2 text-white font-extrabold text-2xl tracking-wider">
                <svg class="w-6 h-6 fill-current text-white" viewBox="0 0 24 24">
                    <polygon points="12 2 2 22 22 22" />
                </svg>
                <span>CYRE<span class="text-xs align-super ml-0.5 font-normal text-gray-400">SA</span></span>
            </div>
            <p class="text-[10px] tracking-widest text-[#717a86] font-semibold mt-1 uppercase">Consola · App de Acceso</p>
        </div>


        <nav class="space-y-1 text-sm font-medium">

            <a href="{{ route('dashboard') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                <span>Tablero</span>
            </a>

            <a href="{{ route('rrhh.escritorio') }}" class="flex items-center justify-between px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.escritorio') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="monitor" class="w-4 h-4"></i>
                    <span>Escritorio RR.HH</span>
                </div>
                <span class="bg-[#b3493b] text-white text-[10px] font-bold px-2 py-0.5 rounded-full">17</span>
            </a>

            <a href="{{ route('rrhh.gerencia') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.gerencia') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="award" class="w-4 h-4"></i>
                <span>Gerencia</span>
            </a>

            <a href="{{ route('rrhh.legajo.menu') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.legajo.*', 'rrhh.observaciones') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="id-card" class="w-4 h-4"></i>
                <span>Legajo Digital</span>
            </a>

            <a href="{{ route('rrhh.situacion-familiar', ['origen' => 'escritorio']) }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.situacion-familiar') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="users-2" class="w-4 h-4"></i>
                <span>Situación Familiar</span>
            </a>

            <a href="{{ route('rrhh.postulaciones.tablero', ['origen' => 'escritorio']) }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.postulaciones.*') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Postulaciones</span>
            </a>

            <a href="{{ route('cola-revision.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('cola-revision.*') && ! request()->routeIs('cola-revision.templates.index') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="bell" class="w-4 h-4"></i>
                <span>Notificaciones</span>
            </a>
            <a href="{{ route('cola-revision.templates.index') }}"
                class="flex items-center gap-3.5 px-4 py-2 rounded-xl text-xs {{ request()->routeIs('cola-revision.templates.index') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Notificaciones Preestablecidas</span>
            </a>
            @if(auth()->user()?->role === 'admin')
                <a href="{{ route('rrhh.signature-resets.index') }}"
                    class="flex items-center gap-3.5 px-4 py-2.5 rounded-xl {{ request()->routeIs('rrhh.signature-resets.*') ? 'bg-[#28323c] text-white font-semibold' : 'hover:text-white hover:bg-[#222b34]' }} transition">
                    <i data-lucide="lock-keyhole" class="w-4 h-4"></i>
                    <span>Reseteos de clave de firma</span>
                </a>
            @endif

            <div class="pt-3 pb-1 px-4 text-[10px] font-bold uppercase tracking-widest text-[#5d6671]">
                Consola Acceso
            </div>

            <a href="{{ route('rrhh.legajo.consulta') }}" class="flex items-center gap-3.5 px-4 py-2 rounded-xl hover:text-white hover:bg-[#222b34] transition">
                <i data-lucide="user" class="w-4 h-4"></i>
                <span>Padrón / Personas</span>
            </a>

            <a href="{{ route('rrhh.observaciones', ['modo' => 'abm']) }}" class="flex items-center justify-between px-4 py-2 rounded-xl hover:text-white hover:bg-[#222b34] transition">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                    <span>Observaciones</span>
                </div>
            </a>
        </nav>
    </div>


    <div class="pt-6 border-t border-[#262f38] mt-6 flex flex-col gap-4">
        <div class="pl-2">
            <p class="font-semibold text-white leading-snug text-xs">{{ auth()->user()->name ?? 'Administrador' }}</p>
            <p class="text-[#717a86] mt-0.5 text-[11px]">Ámbito: las 3 provincias</p>
        </div>
        
        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3.5 px-4 py-2.5 rounded-xl hover:text-white hover:bg-[#b3493b] transition text-sm font-medium">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Cerrar sesión</span>
            </button>
        </form>
    </div>
</aside>
