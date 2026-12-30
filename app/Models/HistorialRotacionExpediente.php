<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_prestamo',
    'departamento_destino',
    'nombre_receptor',
    'id_usuario_registra',
    'fecha_movimiento',
])]
final class HistorialRotacionExpediente extends Model
{
    protected $table = 'historial_rotacion_expedientes';
    protected $primaryKey = 'id_rotacion';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha_movimiento' => 'datetime',
        ];
    }

    public function prestamo(): BelongsTo
    {
        return $this->belongsTo(PrestamoExpediente::class, 'id_prestamo', 'id_prestamo');
    }

    public function usuarioRegistra(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_registra', 'id_usuario');
    }
}
