@extends('layouts.app')

@section('titulo', 'Estadísticas')

@section('contenido')
@php
    $pct = fn ($n) => $datos['total'] ? number_format($n * 100 / $datos['total'], 1) : '0.0';
@endphp
<div class="w-full">
    <div class="mb-6 bg-white p-6 rounded-lg shadow-sm border-l-4 border-[#0072CE]">
        <h1 class="text-2xl font-bold text-gray-900 uppercase tracking-wide">Estadísticas del padrón</h1>
        <p class="text-gray-600 mt-1">Beneficiarios por sexo, edad actual, municipio donde viven y localidad.</p>
    </div>

    <form method="GET" class="bg-white rounded-xl shadow-md p-5 mb-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Año</label>
            <select name="anio" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 outline-none">
                <option value="">Todos los años</option>
                @foreach($anios as $a)
                    <option value="{{ $a }}" @selected(request('anio') == $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Región</label>
            <select name="region_id" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 outline-none">
                <option value="">Todas las regiones</option>
                @foreach($regiones as $region)
                    <option value="{{ $region->id }}" @selected(request('region_id') == $region->id)>{{ $region->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Estatus</label>
            <select name="estatus" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 outline-none">
                <option value="">Todos los estatus</option>
                @foreach($estatus as $e)
                    <option value="{{ $e }}" @selected(request('estatus') === $e)>{{ $e }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <a href="{{ route('estadisticas.excel', request()->only('anio', 'region_id', 'estatus')) }}"
               class="block w-full text-center bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-4 rounded-lg shadow-md transition">
                Descargar Excel
            </a>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-md p-5">
            <p class="text-sm text-gray-500">Beneficiarios</p>
            <p class="text-3xl font-black text-[#002F6C]">{{ number_format($datos['total']) }}</p>
        </div>
        @foreach($datos['sexo'] as $s)
            @continue($s['etiqueta'] === 'Sin dato')
            <div class="bg-white rounded-xl shadow-md p-5">
                <p class="text-sm text-gray-500">{{ $s['etiqueta'] }}</p>
                <p class="text-3xl font-black text-[#002F6C]">{{ number_format($s['total']) }} <span class="text-base font-semibold text-gray-500">{{ $pct($s['total']) }}%</span></p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach([['Edad (años)', $datos['edad']], ['Municipio donde vive', $datos['municipio']]] as [$titulo, $filas])
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-[#002F6C] text-white px-4 py-3 text-xs font-bold uppercase tracking-wider">{{ $titulo }}</div>
                <div class="max-h-[28rem] overflow-y-auto">
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @forelse($filas as $f)
                                <tr class="hover:bg-blue-50">
                                    <td class="px-4 py-2">{{ $f['etiqueta'] }}</td>
                                    <td class="px-4 py-2 text-right font-semibold">{{ number_format($f['total']) }}</td>
                                    <td class="px-4 py-2 text-right text-gray-500 w-16">{{ $pct($f['total']) }}%</td>
                                </tr>
                            @empty
                                <tr><td class="px-4 py-6 text-center text-gray-500">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="bg-[#002F6C] text-white px-4 py-3 text-xs font-bold uppercase tracking-wider">Localidad (por municipio del grupo)</div>
            <div class="max-h-[28rem] overflow-y-auto">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @forelse($datos['localidad'] as $f)
                            <tr class="hover:bg-blue-50">
                                <td class="px-4 py-2"><span class="block text-xs text-gray-500">{{ $f['municipio'] }}</span>{{ $f['etiqueta'] }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ number_format($f['total']) }}</td>
                                <td class="px-4 py-2 text-right text-gray-500 w-16">{{ $pct($f['total']) }}%</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-center text-gray-500">Sin datos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
