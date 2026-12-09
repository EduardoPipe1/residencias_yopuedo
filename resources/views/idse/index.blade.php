@extends('layouts.app')
@section('titulo', 'Padrón de Beneficiarios')
@section('contenido')

    <div class="mb-6 bg-white p-6 rounded-lg shadow-sm border-l-4 border-[#0072CE] flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 uppercase tracking-wide">Buscador de Beneficiarios</h1>
            <p class="text-gray-600 mt-1">Padrón consolidado del programa "Yo Puedo, Guanajuato Puede".</p>
        </div>
        <div>
            <a href="{{ url('/importaciones') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-[#004F9F] hover:bg-[#002F6C] text-white text-xs font-black uppercase tracking-wider rounded-md shadow-sm transition">
                Importar Más Folios
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 mb-6">
        <form method="GET" action="{{ url('/idse') }}" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
            
            <div>
                <label for="buscar" class="block text-xs font-bold text-gray-700 uppercase mb-1">Folio o CURP</label>
                <input type="text" name="buscar" id="buscar" value="{{ request('buscar') }}" 
                       placeholder="Ej. 202610001 o CURP" 
                       class="w-full text-sm border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-[#004F9F] focus:ring-1 focus:ring-[#004F9F]">
            </div>

            <div>
                <label for="nombre" class="block text-xs font-bold text-gray-700 uppercase mb-1">Nombre o Apellidos</label>
                <input type="text" name="nombre" id="nombre" value="{{ request('nombre') }}" 
                       placeholder="Nombre del participante" 
                       class="w-full text-sm border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-[#004F9F] focus:ring-1 focus:ring-[#004F9F]">
            </div>

            <div>
                <label for="grupo" class="block text-xs font-bold text-gray-700 uppercase mb-1">Grupo</label>
                <input type="text" name="grupo" id="grupo" value="{{ request('grupo') }}"
                       placeholder="Ej. 7171"
                       class="w-full text-sm border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-[#004F9F] focus:ring-1 focus:ring-[#004F9F]">
            </div>

            <div>
                <label for="anio" class="block text-xs font-bold text-gray-700 uppercase mb-1">Año</label>
                <select name="anio" id="anio"
                        class="w-full text-sm border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-[#004F9F] focus:ring-1 focus:ring-[#004F9F] bg-white">
                    <option value="">Todos los años</option>
                    @foreach($anios as $a)
                        <option value="{{ $a }}" {{ (string) request('anio') === (string) $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="estatus" class="block text-xs font-bold text-gray-700 uppercase mb-1">Estatus</label>
                <select name="estatus" id="estatus" 
                        class="w-full text-sm border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-[#004F9F] focus:ring-1 focus:ring-[#004F9F] bg-white">
                    <option value="">Todos los estatus</option>
                    @foreach(array_keys(\App\Models\Beneficiario::ESTATUS) as $e)
                        <option value="{{ $e }}" {{ request('estatus') === $e ? 'selected' : '' }}>{{ $e }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end space-x-2">
                <button type="submit" 
                        class="w-full py-2 bg-[#002F6C] hover:bg-[#004F9F] text-white text-xs font-bold uppercase tracking-wider rounded shadow transition">
                    Filtrar
                </button>
                <a href="{{ url('/idse') }}" 
                   class="py-2 px-3 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold uppercase tracking-wider rounded transition text-center">
                    Limpiar
                </a>
            </div>

        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="bg-[#002F6C] text-xs font-semibold uppercase text-white tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Folio IDSE</th>
                        <th class="px-5 py-3.5">CURP</th>
                        <th class="px-5 py-3.5">Beneficiario</th>
                        <th class="px-5 py-3.5 text-center">Grupo</th>
                        <th class="px-5 py-3.5 text-center">Avance</th>
                        <th class="px-5 py-3.5 text-center">Estatus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($beneficiarios as $b)
                        <tr class="hover:bg-blue-50/50 transition">
                            <td class="px-5 py-3.5 font-mono font-bold text-[#004F9F]">
                                IDSE{{ $b->folio }}
                            </td>
                            <td class="px-5 py-3.5 text-xs font-mono text-gray-600">
                                {{ $b->curp }}
                            </td>
                            <td class="px-5 py-3.5 font-bold text-gray-900 uppercase">
                                {{ $b->nombre }} {{ $b->primer_apellido }} {{ $b->segundo_apellido }}
                            </td>
                            <td class="px-5 py-3.5 text-center font-semibold text-xs text-gray-600">
                                {{ $b->grupo->identificador_grupo ?? 'G1001' }}
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold text-xs">
                                {{ number_format($b->porc_avance, 2) }}%
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-block px-3 py-0.5 text-[11px] font-black uppercase tracking-wider rounded border {{ \App\Models\Beneficiario::ESTATUS[$b->estatus] ?? 'bg-gray-100 text-gray-700 border-gray-300' }}">
                                    {{ $b->estatus }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-400">
                                No se encontraron registros de beneficiarios en el padrón.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($beneficiarios, 'links'))
            <div class="p-4 border-t border-gray-200 bg-gray-50">
                {{ $beneficiarios->links() }}
            </div>
        @endif
    </div>

@endsection