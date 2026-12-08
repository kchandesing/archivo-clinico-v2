<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[fillable([
    'num_expediente',
        'id_paciente_madre',
        'tipo_provisional_id',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'curp',
        'fecha_nacimiento',
        'edad',
        'clave_edad_id',
        'sexo_id',
        'sexo_nombre',
        'entidad_nacimiento_id',
        'entidad_nacimiento',
        'nacio_extranjero',
        'es_migrante_retornado_id',
        'afiliacion_id',
        'afiliacion_nombre',
        'num_afiliacion',
        'grupo_sanguineo',
        'alergias',
        'es_provisional',
        'esta_depurado',
        'fecha_depuracion',
        'id_usuario_registro',
        'fecha_registro'
])]
class Pacientes extends Model
{
    protected $table = 'pacientes';
    protected $primaryKey = 'id_paciente';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'nacio_extranjero' => 'boolean',
            'es_provisional' => 'boolean',
            'esta_depurado' => 'boolean',
            'fecha_depuracion' => 'datetime',   
            'fecha_registro' => 'datetime'
        ];
    }

    public function direccion(): HasOne
    {
        return $this->hasOne(DireccionPaciente::class, 'id_paciente', 'id_paciente');
    }

    public function localizacion(): HasOne
    {
        return $this->hasOne(LocalizacionFisica::class, 'id_paciente', 'id_paciente');
    }

    public function madre(): BelongsTo
    {
        return $this->belongsTo(Pacientes::class, 'id_paciente_madre', 'id_paciente');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(Pacientes::class, 'id_paciente_madre', 'id_paciente');
    }

    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_registro', 'id_usuario');
    }    

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}");
    }
}
