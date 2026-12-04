<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grupos', function (Blueprint $table) {
            $table->year('anio')->nullable()->after('identificador_grupo');
        });

        // a los grupos que ya existen se les pone el anio de sus beneficiarios
        foreach (DB::table('grupos')->pluck('id') as $id) {
            $anio = DB::table('beneficiarios')->where('grupo_id', $id)->whereNotNull('anio_padron')
                ->select('anio_padron', DB::raw('count(*) as total'))->groupBy('anio_padron')
                ->orderByDesc('total')->value('anio_padron');
            DB::table('grupos')->where('id', $id)->update(['anio' => $anio]);
        }

        Schema::table('grupos', function (Blueprint $table) {
            $table->dropUnique(['identificador_grupo']);
            $table->unique(['identificador_grupo', 'anio']);
            $table->index('anio');
        });
    }

    public function down(): void
    {
        Schema::table('grupos', function (Blueprint $table) {
            $table->dropUnique(['identificador_grupo', 'anio']);
            $table->dropIndex(['anio']);
            $table->dropColumn('anio');
            $table->unique('identificador_grupo');
        });
    }
};
