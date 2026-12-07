@extends('layouts.app')
@section('titulo', 'Importación de Padrón')
@section('contenido')

    <div class="mb-6 bg-white p-6 rounded-lg shadow-sm border-l-4 border-[#0072CE]">
        <h1 class="text-2xl font-bold text-gray-900 uppercase tracking-wide">Carga y Migración del Padrón</h1>
        <p class="text-gray-600 mt-1">Módulo de transferencia masiva de registros hacia la base de datos relacional MySQL.</p>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-800 p-4 rounded mb-6 text-sm shadow-sm flex items-center">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('warning'))
        <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mb-6 text-sm shadow-sm">
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-600 text-red-800 p-4 rounded mb-6 text-sm shadow-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8 max-w-2xl">
        <h2 class="text-base font-semibold text-[#002F6C] mb-4">Seleccionar archivo de datos</h2>
        
        <form action="{{ route('importaciones.store') }}" method="POST" enctype="multipart/form-data"
              x-data="importador()" @submit.prevent="enviar($el)">
            @csrf
            <div class="mb-5">
                <label for="archivo" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                    Archivo del padrón: Excel (.xlsx) o CSV
                </label>
                <input type="file" name="archivo" id="archivo" accept=".xlsx,.csv" required
                       class="block w-full text-sm text-gray-700 border border-gray-300 rounded-md p-2 bg-gray-50
                              file:mr-4 file:py-2 file:px-4 file:rounded file:border-0
                              file:bg-[#004F9F] file:text-white file:text-xs file:font-semibold file:uppercase hover:file:bg-[#003B77] file:cursor-pointer">
            </div>

            <button type="submit" :disabled="procesando"
                    class="px-5 py-2.5 bg-[#004F9F] hover:bg-[#003B77] text-white text-xs font-bold uppercase rounded shadow transition disabled:opacity-60 disabled:cursor-wait">
                <span x-show="!procesando">Procesar e Insertar en Base de Datos</span>
                <span x-show="procesando" x-cloak>Procesando…</span>
            </button>

            <div x-show="procesando" x-cloak class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-xl shadow-xl p-8 w-full max-w-md text-center">
                    <p class="font-bold text-gray-900">Importando padrón…</p>
                    <p class="text-sm text-gray-600 mt-1" x-text="fase"></p>

                    <div class="mt-5 h-4 w-full rounded-full bg-blue-100 overflow-hidden">
                        <div class="h-full bg-[#004F9F] transition-all duration-300" :style="'width: ' + porcentaje + '%'"></div>
                    </div>
                    <div class="mt-2 flex justify-between text-sm">
                        <span class="font-bold text-[#002F6C]" x-text="porcentaje + '%'"></span>
                        <span class="text-gray-500" x-text="'Tiempo: ' + tiempo"></span>
                    </div>

                    <p x-show="error" class="mt-4 text-sm text-red-700 bg-red-50 border-l-4 border-red-500 p-3 text-left" x-text="error"></p>
                    <button type="button" x-show="error" @click="procesando = false; error = ''" class="mt-3 px-4 py-2 rounded border border-gray-300 text-sm font-semibold">Cerrar</button>
                    <p x-show="!error" class="text-xs text-gray-500 mt-4">No cierres ni recargues esta página.</p>
                </div>
            </div>
        </form>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('importador', () => ({
                    procesando: false, porcentaje: 0, fase: '', error: '', tiempo: '0:00', inicio: 0, reloj: null,

                    enviar(form) {
                        this.procesando = true; this.porcentaje = 0; this.error = ''; this.fase = 'Subiendo archivo';
                        this.inicio = Date.now();
                        this.reloj = setInterval(() => {
                            const s = Math.floor((Date.now() - this.inicio) / 1000);
                            this.tiempo = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
                        }, 1000);

                        const xhr = new XMLHttpRequest();
                        let leido = 0;
                        xhr.open('POST', form.action);
                        xhr.setRequestHeader('X-Progreso', '1');
                        xhr.setRequestHeader('Accept', 'application/x-ndjson');

                        // la subida del archivo cuenta como el primer 2%
                        xhr.upload.onprogress = e => {
                            if (e.lengthComputable) this.porcentaje = Math.floor(2 * e.loaded / e.total);
                        };
                        xhr.upload.onload = () => { this.fase = 'Procesando archivo'; };

                        // el servidor manda una linea por cada avance
                        const leer = () => {
                            const nuevo = xhr.responseText.substring(leido);
                            const fin = nuevo.lastIndexOf('\n');
                            if (fin < 0) return;
                            leido += fin + 1;
                            nuevo.substring(0, fin).split('\n').forEach(linea => {
                                if (!linea.trim()) return;
                                try {
                                    const d = JSON.parse(linea);
                                    if (d.fase) { this.fase = d.fase; this.porcentaje = d.porcentaje; }
                                    if (d.error) this.terminar(d.error);
                                    if (d.fin) { this.porcentaje = 100; this.fase = 'Listo'; window.location = d.redirect; }
                                } catch (e) {}
                            });
                        };
                        xhr.onprogress = leer;
                        xhr.onload = () => {
                            leer();
                            if (xhr.status === 422) {
                                try { this.terminar(JSON.parse(xhr.responseText).error); } catch (e) { this.terminar('El archivo no es válido.'); }
                            } else if (xhr.status !== 200 && !this.error) {
                                this.terminar('El servidor respondió con un error (' + xhr.status + '). Si el archivo es muy grande, revisa los límites de PHP (upload_max_filesize y post_max_size).');
                            }
                        };
                        xhr.onerror = () => this.terminar('Se perdió la conexión con el servidor.');
                        xhr.send(new FormData(form));
                    },

                    terminar(mensaje) {
                        clearInterval(this.reloj);
                        this.error = mensaje;
                    },
                }));
            });
        </script>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h2 class="text-sm font-bold text-[#002F6C] uppercase tracking-wide">Archivos procesados en almacenamiento</h2>
        </div>
        <table class="w-full text-left text-sm text-gray-700">
            <thead class="bg-gray-100 text-xs font-semibold uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3">Nombre del Archivo</th>
                    <th class="px-6 py-3">Tamaño</th>
                    <th class="px-6 py-3">Fecha de Carga</th>
                    <th class="px-6 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($archivos as $a)
                    <tr class="hover:bg-blue-50/50 transition">
                        <td class="px-6 py-3.5 font-medium text-gray-900">{{ $a['nombre'] }}</td>
                        <td class="px-6 py-3.5">{{ number_format($a['tamano'] / 1024, 1) }} KB</td>
                        <td class="px-6 py-3.5">{{ \Carbon\Carbon::createFromTimestamp($a['fecha'])->format('d/m/Y H:i') }}</td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ route('importaciones.show', $a['nombre']) }}" class="text-[#004F9F] hover:text-[#002F6C] font-semibold text-xs uppercase underline">
                                Descargar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-6 text-center text-gray-400 text-sm">No hay registros procesados actualmente.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

@endsection