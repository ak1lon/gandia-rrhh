@extends('layouts.app')

@section('content')
    <x-rrhh.page-header
        titulo="Publicar recibos de sueldo"
        subtitulo="Subí una publicación global de recibo ficticio para empleados actuales y futuros."
        :rutaSalida="route('rrhh.escritorio')"
        etiquetaSalida="Volver a RR.HH" />

    <div class="max-w-3xl bg-white rounded-2xl border border-[#ede7df] shadow-sm p-5 sm:p-7">
        <div class="mb-5 rounded-xl bg-[#fbf8f2] border border-[#ede7df] p-4 text-sm text-[#585f69]">
            El PDF se almacenará de forma privada. Se asignará a las {{ number_format($cantidadUsuarios) }} cuentas actuales
            y automáticamente a quienes completen el registro más adelante. Cada empleado verá y podrá firmar solo su recibo.
        </div>

        @if(session('status'))
            <div role="status" class="mb-5 rounded-xl bg-[#eaf5ef] border border-[#c1ebd4] p-4 text-sm font-semibold text-[#2c7a51]">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('rrhh.recibos.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="periodo" class="block text-sm font-bold text-[#191f26] mb-1.5">Período del recibo</label>
                <input
                    id="periodo"
                    name="periodo"
                    type="text"
                    value="{{ old('periodo', '11/2026') }}"
                    placeholder="11/2026"
                    pattern="(0[1-9]|1[0-2])/[0-9]{4}"
                    required
                    class="w-full sm:max-w-xs px-3 py-2.5 rounded-xl border border-[#d9d4cc] text-sm focus:outline-none focus:border-[#b3493b]">
                @error('periodo')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="archivo" class="block text-sm font-bold text-[#191f26] mb-1.5">PDF ficticio</label>
                <input
                    id="archivo"
                    name="archivo"
                    type="file"
                    accept="application/pdf,.pdf"
                    required
                    class="block w-full text-sm text-[#585f69] file:mr-3 file:rounded-lg file:border-0 file:bg-[#191f26] file:px-4 file:py-2 file:text-sm file:font-bold file:text-white hover:file:bg-[#28323c]">
                <p class="mt-1.5 text-xs text-[#707680]">Solo PDF, máximo 20 MB. Usá información ficticia, no datos salariales reales.</p>
                @error('archivo')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-[#b3493b] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#993b30]">
                Publicar recibo para empleados
            </button>
        </form>
    </div>
@endsection
