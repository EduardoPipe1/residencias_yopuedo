{{-- barra de avance con porcentaje; el formulario usa x-data="importador()" y @submit.prevent="enviar($el)" --}}
<div x-show="procesando" x-cloak class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl p-8 w-full max-w-md text-center">
        <p class="font-bold text-gray-900">{{ $titulo }}</p>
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

<script>
    if (!window.__importadorRegistrado) {
    window.__importadorRegistrado = true;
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
}
</script>
