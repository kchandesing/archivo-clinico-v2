<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SyslogAuditoria extends Model
{
    protected $table = 'syslog_auditoria';
    protected $primaryKey = 'id_log';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'datos_anteriores' => 'array',
            'datos_nuevos'     => 'array',
            'fecha_evento'     => 'datetime',
        ];
    }

    public function usuarioEjecutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_ejecutor', 'id_usuario');
    }

    /**
     * Calcula únicamente los campos que cambiaron en una operación UPDATE.
     */
    public function obtenerDiferencias(): array
    {
        $antes = $this->datos_anteriores ?? [];
        $despues = $this->datos_nuevos ?? [];
        $diferencias = [];

        foreach ($despues as $campo => $valorNuevo) {
            $valorAnterior = $antes[$campo] ?? null;
            if ($valorAnterior !== $valorNuevo) {
                $diferencias[$campo] = [
                    'antes'   => $valorAnterior,
                    'despues' => $valorNuevo,
                ];
            }
        }

        return $diferencias;
    }
}
