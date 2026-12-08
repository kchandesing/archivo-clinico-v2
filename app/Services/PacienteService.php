<?php
namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use controllers\PacienteController;

class PacienteService
{
    public function paginarConFiltros(?string $buscar = null, int $porPagina = 10): LengthAwarePaginator
    {
        return PacienteController::query()
            ->when($buscar, function ($query) use ($buscar) {
                $query->where('nombre', 'like', "%{$buscar}%")
                      ->orWhere('apellido', 'like', "%{$buscar}%");
            })
            ->paginate($porPagina);
    }

    public function crear(string $numeroExpediente, string $nombres, string $apellidoPaterno, string $apellidoMaterno, string $curp,): PacienteController
    {
        return PacienteController::create([
            'numero_expediente' => $numeroExpediente,
            'nombres' => $nombres,
            'apellido_paterno' => $apellidoPaterno,
            'apellido_materno' => $apellidoMaterno,
            'curp' => $curp,
        ]);
    }
}