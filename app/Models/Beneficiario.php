<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Beneficiario extends Model
{
    protected $fillable = [
        'grupo_id',
        'folio',
        'curp',
        'nombre',
        'primer_apellido',
        'segundo_apellido',
        'sexo',
        'edad',
        'municipio_residencia',
        'localidad',
        'estatus',
        'anio_padron',
        'fecha_termino',
        'fecha_asignacion',
        'tot_asistencias',
        'porc_avance',
        'respuesta_aprendizajes_cambio',
        'observaciones',
    ];

    // estatus del padron y su color en pantalla
    public const ESTATUS = [
        'GRADUADO'   => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        'EN PROCESO' => 'bg-blue-100 text-[#004F9F] border-blue-200',
        'BAJA'       => 'bg-amber-100 text-amber-800 border-amber-300',
        'CANCELADO'  => 'bg-red-100 text-red-800 border-red-300',
    ];

    // reconocimiento: los graduados siempre, los demas desde 75 de avance
    public const AVANCE_MINIMO = 75;

    public function puedeRecibirReconocimiento(): bool
    {
        return $this->estatus === 'GRADUADO' || (float) $this->porc_avance >= self::AVANCE_MINIMO;
    }

    public function scopeConReconocimiento($query)
    {
        return $query->where(fn ($q) => $q->where('estatus', 'GRADUADO')->orWhere('porc_avance', '>=', self::AVANCE_MINIMO));
    }

    public static function normalizarEstatus(?string $texto): string
    {
        $estatus = preg_replace('/\s+/', ' ', mb_strtoupper(trim((string) $texto), 'UTF-8'));
        return $estatus === '' ? 'SIN ESTATUS' : $estatus;
    }

    public function grupo() { return $this->belongsTo(Grupo::class); }
}
