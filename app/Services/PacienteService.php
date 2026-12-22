<?php

namespace App\Services;

use App\Models\Pacientes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PacienteService
{
    /**
     * Filtra y pagina los pacientes para la tabla principal (index).
     */
    public function paginarConFiltros(array $filtros = [], int $porPagina = 15): LengthAwarePaginator
    {
        return Pacientes::with(['direccion', 'localizacion', 'madre'])
            ->when(!empty($filtros['num_expediente']), function ($query) use ($filtros) {
                $query->where('num_expediente', 'ILIKE', '%' . trim($filtros['num_expediente']) . '%');
            })
            ->when(!empty($filtros['curp']), function ($query) use ($filtros) {
                $query->where('curp', 'ILIKE', '%' . trim($filtros['curp']) . '%');
            })
            ->when(!empty($filtros['nombres']), function ($query) use ($filtros) {
                $query->where('nombres', 'ILIKE', '%' . trim($filtros['nombres']) . '%');
            })
            ->when(!empty($filtros['apellido_paterno']), function ($query) use ($filtros) {
                $query->where('apellido_paterno', 'ILIKE', '%' . trim($filtros['apellido_paterno']) . '%');
            })
            ->when(!empty($filtros['apellido_materno']), function ($query) use ($filtros) {
                $query->where('apellido_materno', 'ILIKE', '%' . trim($filtros['apellido_materno']) . '%');
            })
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres') 
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Búsqueda rápida para el Modal Buscador (por CURP o Nombre completo).
     */
    public function buscarParaModal(string $tipo, string $termino): Collection
    {
        $termino = trim($termino);

        return Pacientes::with(['direccion', 'localizacion', 'madre'])
            ->when($tipo === 'curp', function ($query) use ($termino) {
                $query->where('curp', 'ILIKE', "%{$termino}%");
            })
            ->when($tipo === 'nombre', function ($query) use ($termino) {
                $query->where(function ($q) use ($termino) {
                    $q->where('nombres', 'ILIKE', "%{$termino}%")
                      ->orWhere('apellido_paterno', 'ILIKE', "%{$termino}%")
                      ->orWhere('apellido_materno', 'ILIKE', "%{$termino}%");
                });
            })
            ->limit(15)
            ->get();
    }
}
