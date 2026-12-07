@extends('layouts.app')

@section('titulo', 'Solicitudes')

@section('contenido')
<div class="w-full">
    <div class="mb-6 bg-white p-6 rounded-lg shadow-sm border-l-4 border-[#0072CE]">
        <h1 class="text-2xl font-bold text-gray-900 uppercase tracking-wide">Solicitudes de registro</h1>
        <p class="text-gray-600 mt-1">Folios asignados a los promotores (Excel de control de folios). Este módulo es independiente del padrón IDSE.</p>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-800 p-4 rounded mb-6 text-sm shadow-sm">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mb-6 text-sm shadow-sm">{{ session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-6 text-sm shadow-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <form action="{{ route('solicitudes.importar') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-md p-6"
              x-data="{ enviando: false }" @submit="enviando = true">
            @csrf
            <h2 class="font-bold text-[#002F6C] mb-1">1. Cargar folios</h2>
            <p class="text-xs text-gray-500 mb-4">Sube el Excel de control de folios. Los folios que ya existían se actualizan.</p>
            <input type="file" name="archivo" accept=".xlsx,.csv" required class="block w-full text-sm border border-gray-300 rounded-md p-2 bg-gray-50 mb-4">
            <button :disabled="enviando" class="w-full bg-[#004F9F] hover:bg-[#003B77] text-white font-bold py-2.5 rounded-lg shadow transition disabled:opacity-60">
                <span x-show="!enviando">Cargar Excel</span><span x-show="enviando" x-cloak>Cargando…</span>
            </button>
            <p class="text-xs text-gray-500 mt-3">Folios cargados: <span class="font-semibold">{{ number_format($total) }}</span></p>
        </form>

        <form action="{{ route('solicitudes.imprimir') }}" method="GET" class="bg-white rounded-xl shadow-md p-6">
            <h2 class="font-bold text-[#002F6C] mb-1">2. Imprimir solicitudes</h2>
            <p class="text-xs text-gray-500 mb-4">Un folio, o un rango de folios. Se genera un Word con una solicitud por hoja.</p>
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Desde el folio</label>
                    <input type="text" name="desde" required placeholder="IDSE202600001" class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Hasta el folio</label>
                    <input type="text" name="hasta" placeholder="(opcional)" class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 uppercase">
                </div>
            </div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Promotor (opcional)</label>
            <select name="promotor" class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 mb-4">
                <option value="">Todos</option>
                @foreach($promotores as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                @endforeach
            </select>
            <button class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 rounded-lg shadow transition">Generar solicitudes</button>
        </form>

        <form action="{{ route('solicitudes.formato') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-md p-6">
            @csrf
            <h2 class="font-bold text-[#002F6C] mb-1">3. Formato de la solicitud</h2>
            <p class="text-xs text-gray-500 mb-4">
                Formato en uso: <span class="font-semibold">{{ $formatoPropio ? 'el último que se subió' : 'solicitud 2026' }}</span>.
                Cuando cambie el formato (cada año), sube el nuevo Word con el campo de combinación del folio.
            </p>
            <input type="file" name="formato" accept=".docx" required class="block w-full text-sm border border-gray-300 rounded-md p-2 bg-gray-50 mb-4">
            <button class="w-full border border-[#004F9F] text-[#004F9F] hover:bg-blue-50 font-bold py-2.5 rounded-lg transition">Cambiar formato</button>
        </form>
    </div>

    <form method="GET" class="bg-white rounded-xl shadow-md p-4 mb-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Buscar folio</label>
            <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="IDSE2026..." class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 uppercase">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Promotor</label>
            <select name="promotor" class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50">
                <option value="">Todos</option>
                @foreach($promotores as $p)
                    <option value="{{ $p }}" @selected(request('promotor') === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button class="px-5 py-2 rounded-lg bg-[#004F9F] text-white text-sm font-bold">Buscar</button>
            <a href="{{ route('solicitudes.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-600">Limpiar</a>
        </div>
    </form>

    <div class="bg-white rounded-xl shadow-md overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[#002F6C] text-white uppercase text-xs tracking-wider">
                <tr>
                    <th class="px-4 py-3 text-left">Folio</th>
                    <th class="px-4 py-3 text-left">Promotor</th>
                    <th class="px-4 py-3 text-left">Estatus</th>
                    <th class="px-4 py-3 text-left">Fecha de asignación</th>
                    <th class="px-4 py-3 text-left">Beneficiario</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($folios as $f)
                    <tr class="hover:bg-blue-50">
                        <td class="px-4 py-2.5 font-mono font-bold text-[#004F9F]">IDSE{{ $f->folio }}</td>
                        <td class="px-4 py-2.5">{{ $f->promotor }}</td>
                        <td class="px-4 py-2.5">{{ $f->estatus }}</td>
                        <td class="px-4 py-2.5">{{ $f->fecha_asignacion?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">{{ $f->beneficiario }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <a href="{{ route('solicitudes.imprimir', ['desde' => $f->folio]) }}" class="px-3 py-1.5 rounded bg-green-600 hover:bg-green-700 text-white text-xs font-semibold">Imprimir</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Todavía no hay folios cargados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $folios->links() }}</div>
</div>
@endsection
