<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Pacientes;
use App\Models\PrestamoExpediente;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class PrestamoService
{
    public function paginarPrestamos(array $filtros = [], int $porPagina = 15): LengthAwarePaginator
    {
        $estado = $filtros['estado'] ?? 'activos'; // 'activos', 'devueltos', 'todos'

        return PrestamoExpediente::with(['paciente.localizacion', 'usuarioEntrega', 'usuarioRecibe', 'rotaciones.usuarioRegistra'])
            ->when($estado === 'activos', fn ($q) => $q->whereNull('fecha_devolucion_real'))
            ->when($estado === 'devueltos', fn ($q) => $q->whereNotNull('fecha_devolucion_real'))
            ->when(!empty($filtros['buscar']), function ($q) use ($filtros) {
                $termino = '%' . trim($filtros['buscar']) . '%';
                $q->where(function ($sub) use ($termino) {
                    $sub->where('nombre_solicitante', 'ILIKE', $termino)
                        ->orWhere('departamento_actual', 'ILIKE', $termino)
                        ->orWhereHas('paciente', function ($p) use ($termino) {
                            $p->where('num_expediente', 'ILIKE', $termino)
                              ->orWhere('nombres', 'ILIKE', $termino)
                              ->orWhere('apellido_paterno', 'ILIKE', $termino)
                              ->orWhere('curp', 'ILIKE', $termino);
                        });
                });
            })
            ->orderByDesc('fecha_salida')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function registrarSalida(array $datos, int $usuarioEntregaId): PrestamoExpediente
    {
        return DB::transaction(function () use ($datos, $usuarioEntregaId): PrestamoExpediente {
            $termino = mb_strtoupper(trim($datos['expediente_o_curp']), 'UTF-8');

            $paciente = Pacientes::where('num_expediente', $termino)
                ->orWhere('curp', $termino)
                ->lockForUpdate()
                ->first();

            if (!$paciente) {
                throw new Exception('No se encontró ningún paciente con ese número de expediente o CURP.');
            }

            $yaPrestado = PrestamoExpediente::where('id_paciente', $paciente->id_paciente)
                ->whereNull('fecha_devolucion_real')
                ->exists();

            if ($yaPrestado) {
                throw new Exception("El expediente {$paciente->num_expediente} ya se encuentra prestado actualmente.");
            }

            return PrestamoExpediente::create([
                'id_paciente'         => $paciente->id_paciente,
                'id_usuario_entrega'  => $usuarioEntregaId,
                'nombre_solicitante'  => mb_strtoupper(trim($datos['nombre_solicitante']), 'UTF-8'),
                'departamento_actual' => mb_strtoupper(trim($datos['departamento_actual']), 'UTF-8'),
                'fecha_salida'        => now(),
                'observaciones'       => !empty($datos['observaciones']) ? mb_strtoupper(trim($datos['observaciones']), 'UTF-8') : null,
            ]);
        });
    }

    public function registrarRotacion(PrestamoExpediente $prestamo, array $datos, int $usuarioRegistraId): void
    {
        if ($prestamo->fecha_devolucion_real !== null) {
            throw new Exception('No se puede rotar un expediente que ya fue devuelto al archivo.');
        }

        DB::transaction(function () use ($prestamo, $datos, $usuarioRegistraId): void {
            $nuevoDepto = mb_strtoupper(trim($datos['departamento_destino']), 'UTF-8');
            $receptor = mb_strtoupper(trim($datos['nombre_receptor']), 'UTF-8');

            $prestamo->rotaciones()->create([
                'departamento_destino' => $nuevoDepto,
                'nombre_receptor'      => $receptor,
                'id_usuario_registra'  => $usuarioRegistraId,
                'fecha_movimiento'     => now(),
            ]);

            $prestamo->update([
                'departamento_actual' => $nuevoDepto,
                'nombre_solicitante'  => $receptor,
            ]);
        });
    }

    public function registrarDevolucion(PrestamoExpediente $prestamo, int $usuarioRecibeId, ?string $observaciones = null): void
    {
        if ($prestamo->fecha_devolucion_real !== null) {
            throw new Exception('Este préstamo ya fue cerrado anteriormente.');
        }

        $obsFinal = $prestamo->observaciones;
        if (!empty($observaciones)) {
            $nota = 'DEVOLUCIÓN: ' . mb_strtoupper(trim($observaciones), 'UTF-8');
            $obsFinal = $obsFinal ? "{$obsFinal} | {$nota}" : $nota;
        }

        $prestamo->update([
            'fecha_devolucion_real' => now(),
            'id_usuario_recibe'     => $usuarioRecibeId,
            'observaciones'         => $obsFinal,
        ]);
    }
}
