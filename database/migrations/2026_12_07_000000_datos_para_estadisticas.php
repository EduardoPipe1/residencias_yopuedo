<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiarios', function (Blueprint $table) {
            $table->string('sexo', 1)->nullable()->after('segundo_apellido');
            $table->unsignedSmallInteger('edad')->nullable()->after('sexo');
            $table->string('municipio_residencia', 100)->nullable()->after('edad');
            $table->string('localidad', 150)->nullable()->after('municipio_residencia');
            $table->index('sexo');
            $table->index('edad');
            $table->index('municipio_residencia');
        });
    }

    public function down(): void
    {
        Schema::table('beneficiarios', function (Blueprint $table) {
            $table->dropIndex(['sexo']);
            $table->dropIndex(['edad']);
            $table->dropIndex(['municipio_residencia']);
            $table->dropColumn(['sexo', 'edad', 'municipio_residencia', 'localidad']);
        });
    }
};
