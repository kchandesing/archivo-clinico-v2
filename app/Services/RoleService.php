<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function paginarConFiltros(?string $buscar = null, int $porPagina = 10): LengthAwarePaginator
    {
        return Role::query()
            ->withCount('permissions')
            ->when($buscar, function ($query, $buscar) {
                $query->where('name', 'like', '%' . trim($buscar) . '%');
            })
            ->orderBy('name')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function crear(string $nombre): Role
    {
        return Role::create([
            'name' => trim($nombre),
        ]);
    }
    public function BuscarPorId(int|string $id): ?Role
    {
        return Role::findOrFail($id);
    }

    public function actualizar(Role $role, string $nombre): Role
    {
        $role->name = trim($nombre);
        $role->save();

        return $role;
    }

    public function eliminar(Role $role): void
    {
        $role->delete();
    }
}