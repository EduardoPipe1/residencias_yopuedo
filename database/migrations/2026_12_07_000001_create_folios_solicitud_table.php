<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// folios que la encargada asigna a los promotores, separados de la matriz
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folios_solicitud', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 50)->unique();
            $table->string('promotor', 200)->nullable()->index();
            $table->string('programa', 50)->nullable();
            $table->string('estatus', 50)->nullable();
            $table->date('fecha_asignacion')->nullable()->index();
            $table->string('beneficiario', 200)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folios_solicitud');
    }
};
