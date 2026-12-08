<?php

namespace App\Http\Controllers;


use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function __construct(private RoleService $roleService) {}

    public function index(Request $request): view
    {
        $roles = $this->roleService->paginarConFiltros($request->input('buscar'));

        return view('rol.index', compact('roles'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('rol.index')
                ->withErrors($validator)
                ->withInput()
                ->with('open_modal', 'modal-rol');
        }

        $this->roleService->crear($validator->validated()['name']);

        return redirect()
            ->route('rol.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => '¡Guardado!',
                'text' => 'Rol guardado correctamente.',
            ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
     public function update(Request $request, string $id)
    {
         $role = $this->roleService->BuscarPorId($id);

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
        ]);
        if ($validator->fails()) {
            return redirect()
                ->route('rol.index')
                ->withErrors($validator)
                ->withInput()
                ->with('open_modal', $modalId);
        }

        $this->roleService->actualizar($role, $validator->validated()['name']);

        return redirect()
            ->route('rol.index')
            ->with('swal', [
                'icon' => 'info',
                'title' => '¡actualizado!',
                'text' => 'Rol Actualizado correctamente.',
            ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $role = $this->roleService->BuscarPorId($id);
        $this->roleService->eliminar($role);

        return redirect()
            ->route('rol.index')
            ->with('swal', [
                'icon' => 'warning',
                'title' => '¡Eliminado!',
                'text' => 'Rol eliminado correctamente.',
            ]);;
    }
}
