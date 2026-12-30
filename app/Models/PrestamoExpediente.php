<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'id_paciente',
    'id_usuario_entrega',
    'nombre_solicitante',
    'departamento_actual',
    'fecha_salida',
    'fecha_devolucion_real',
    'id_usuario_recibe',
    'observaciones',
])]
final class PrestamoExpediente extends Model
{
    protected $table = 'prestamos_expedientes';
    protected $primaryKey = 'id_prestamo';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha_salida'          => 'datetime',
            'fecha_devolucion_real' => 'datetime',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Pacientes::class, 'id_paciente', 'id_paciente');
    }

    public function usuarioEntrega(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_entrega', 'id_usuario');
    }

    public function usuarioRecibe(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_recibe', 'id_usuario');
    }

    public function rotaciones(): HasMany
    {
        return $this->hasMany(HistorialRotacionExpediente::class, 'id_prestamo', 'id_prestamo')
            ->orderByDesc('fecha_movimiento');
    }
}
