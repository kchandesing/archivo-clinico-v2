<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PrestamoExpediente;
use App\Services\PrestamoService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class PrestamoController extends Controller
{
    public function __construct(
        private readonly PrestamoService $prestamoService
    ) {}

    public function index(Request $request): View
    {
        $prestamos = $this->prestamoService->paginarPrestamos(
            $request->only(['buscar', 'estado'])
        );

        return view('prestamos.index', compact('prestamos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'expediente_o_curp'   => ['required', 'string', 'max:25'],
            'nombre_solicitante'  => ['required', 'string', 'max:150'],
            'departamento_actual' => ['required', 'string', 'max:100'],
            'observaciones'       => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $prestamo = $this->prestamoService->registrarSalida($datos, (int) Auth::id());

            return redirect()
                ->route('prestamos.index')
                ->with('swal', [
                    'icon'  => 'success',
                    'title' => '¡Préstamo Registrado!',
                    'text'  => "Salida del expediente {$prestamo->paciente->num_expediente} hacia {$prestamo->departamento_actual}.",
                ]);
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['expediente_o_curp' => $e->getMessage()]);
        }
    }

    public function rotar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'departamento_destino' => ['required', 'string', 'max:100'],
            'nombre_receptor'      => ['required', 'string', 'max:150'],
        ]);

        $prestamo = PrestamoExpediente::findOrFail($id);

        try {
            $this->prestamoService->registrarRotacion($prestamo, $datos, (int) Auth::id());

            return redirect()
                ->route('prestamos.index')
                ->with('swal', [
                    'icon'  => 'info',
                    'title' => '¡Rotación Registrada!',
                    'text'  => "El expediente ahora se encuentra en {$prestamo->departamento_actual}.",
                ]);
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function devolver(Request $request, int $id): RedirectResponse
    {
        $request->validate(['observaciones' => ['nullable', 'string', 'max:300']]);
        $prestamo = PrestamoExpediente::findOrFail($id);

        try {
            $this->prestamoService->registrarDevolucion(
                $prestamo,
                (int) Auth::id(),
                $request->input('observaciones')
            );

            return redirect()
                ->route('prestamos.index')
                ->with('swal', [
                    'icon'  => 'success',
                    'title' => '¡Expediente Devuelto!',
                    'text'  => 'El expediente regresó a En Archivo.',
                ]);
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
