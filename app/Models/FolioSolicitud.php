<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FolioSolicitud extends Model
{
    protected $table = 'folios_solicitud';

    protected $fillable = ['folio', 'promotor', 'programa', 'estatus', 'fecha_asignacion', 'beneficiario', 'observaciones'];

    protected $casts = ['fecha_asignacion' => 'date'];
}
