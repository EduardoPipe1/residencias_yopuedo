<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiarios', function (Blueprint $table) {
            $table->string('estatus', 50)->default('EN PROCESO')->change();
            $table->index('estatus');
        });

        // los acreditados eran los graduados, el resto se corrige al volver a subir el excel
        DB::table('beneficiarios')->where('estatus', 'Acreditado')->update(['estatus' => 'GRADUADO']);
    }

    public function down(): void
    {
        DB::table('beneficiarios')->where('estatus', 'GRADUADO')->update(['estatus' => 'Acreditado']);
        DB::table('beneficiarios')->where('estatus', '!=', 'Acreditado')->update(['estatus' => 'No Acreditado']);

        Schema::table('beneficiarios', function (Blueprint $table) {
            $table->dropIndex(['estatus']);
            $table->string('estatus', 50)->default('No Acreditado')->change();
        });
    }
};
