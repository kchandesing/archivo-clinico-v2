<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[fillable([
    'id_paciente',
    'pasillo',
    'estante',
    'caja_nivel',
    'estado_expediente',
    'ultima_modificacion'
])]
class LocalizacionFisica extends Model
{
    protected $table = 'localizacion_fisica';
    protected $primaryKey = 'id_localizacion';
    public $timestamps = false;

    public function casts(): array
    {
        return [
            'ultima_modificacion' => 'datetime'
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Pacientes::class, 'id_paciente', 'id_paciente');
    }
}
