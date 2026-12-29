<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePacienteRequest;
use App\Http\Requests\UpdatePacienteRequest;
use App\Models\Pacientes;
use App\Services\PacienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class PacienteController extends Controller
{
    public function __construct(
        private readonly PacienteService $pacienteService
    ) {}

    public function index(Request $request): View
    {
        $catalogos = $this->pacienteService->obtenerCatalogos();
        $pacientes = $this->pacienteService->paginarConFiltros($request->only([
            'num_expediente',
            'curp',
            'nombres',
            'apellido_paterno',
            'apellido_materno',
        ]));

        return view('pacientes.index', compact('pacientes', 'catalogos'));
    }

    public function store(StorePacienteRequest $request): RedirectResponse
    {
        $paciente = $this->pacienteService->crearExpediente(
            $request->validated(),
            (int) Auth::id()
        );

        return redirect()
            ->route('pacientes.index')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Expediente Registrado!',
                'text'  => "El expediente {$paciente->num_expediente} se guardó correctamente.",
            ]);
    }

    public function update(UpdatePacienteRequest $request, string $id): RedirectResponse
    {
        $paciente = Pacientes::findOrFail($id);
        $this->pacienteService->actualizarExpediente($paciente, $request->validated());

        return redirect()
            ->route('pacientes.index')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Expediente Actualizado!',
                'text'  => "Los datos de {$paciente->nombre_completo} se actualizaron correctamente.",
            ]);
    }

    public function municipiosAjax(string $nombreEstado): JsonResponse
    {
        return response()->json(
            $this->pacienteService->obtenerMunicipiosPorEstado($nombreEstado)
        );
    }
    public function generarPdf(string $id, string $formato): Response
    {
        $paciente = Pacientes::with(['direccion', 'localizacion'])->findOrFail($id);

        $vistas = [
            'caratula' => 'pacientes.pdf.caratula',
            'ingreso'  => 'pacientes.pdf.ingreso',
            'consulta' => 'pacientes.pdf.consulta',
        ];

        abort_unless(array_key_exists($formato, $vistas), 404, 'Formato PDF no válido.');

        $pdf = Pdf::loadView($vistas[$formato], compact('paciente'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream("{$formato}_{$paciente->num_expediente}.pdf");
    }

}
