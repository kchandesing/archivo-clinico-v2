<?php

namespace App\Http\Controllers;

use App\Models\Pacientes;
use App\Services\PacienteService;
use App\Http\Requests\StorePacienteRequest;
use App\Http\Requests\UpdatePacienteRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PacienteController extends Controller
{
    public function __construct(
        protected PacienteService $pacienteService
    ) {}

    public function index(Request $request): View
    {
        $estadosMunicipios = Storage::json('catalogos/estados-municipios.json') ?? [];
        
        // Extraemos la lista de nombres de estados (Aguascalientes, ..., Yucatán, Zacatecas)
        $estados = array_keys($estadosMunicipios);

        $catalogos = [
            'afiliaciones'   => Storage::json('catalogos/afiliacion.json')['datos'] ?? Storage::json('catalogos/afiliacion.json') ?? [],
            'sexos'          => Storage::json('catalogos/sexo.json')['datos'] ?? Storage::json('catalogos/sexo.json') ?? [],
            'tipos_vialidad' => Storage::json('catalogos/tipo_vialidad.json')['datos'] ?? Storage::json('catalogos/tipo_vialidad.json') ?? [],
            'estados'        => $estados,
            'tipos_asentamiento' => Storage::json('catalogos/tipo_asentamiento.json')['datos'] ?? Storage::json('catalogos/tipo_asentamiento.json') ?? [],
        ];

        $pacientes = $this->pacienteService->paginarConFiltros($request->only([
            'num_expediente', 'curp', 'nombres', 'apellido_paterno', 'apellido_materno',
        ]));

        return view('pacientes.index', compact('pacientes', 'catalogos'));
    }


    public function store(StorePacienteRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {

            $esProvisional = $request->boolean('es_provisional');

            // Buscar el ID interno de la madre si es Recién Nacido (tipo 1)
                $idMadre = null;
                if ($esProvisional && (int) $request->tipo_provisional_id === 1 && $request->filled('expediente_o_curp_madre')) {
                    $terminoMadre = mb_strtoupper(trim($request->expediente_o_curp_madre), 'UTF-8');
                    $madre = Pacientes::where('num_expediente', $terminoMadre)
                        ->orWhere('curp', $terminoMadre)
                        ->first();
                    $idMadre = $madre?->id_paciente;
                }

            // Si es transitorio (tipo 2), el trigger de PostgreSQL espera la palabra 'PROVISIONAL'
            $numExpediente = $request->num_expediente;
            if ($esProvisional && (int) $request->tipo_provisional_id === 2) {
                $numExpediente = 'PROVISIONAL';
            } elseif ($esProvisional && (int) $request->tipo_provisional_id === 1) {
                $numExpediente = 'RN-TEMP'; // El trigger lo reemplaza por FOLIO_MADRE-H1
            }

            $paciente = Pacientes::create([
                'num_expediente'           => mb_strtoupper(trim($numExpediente), 'UTF-8'),
                'id_paciente_madre'        => $idMadre,
                'tipo_provisional_id'      => $esProvisional ? $request->tipo_provisional_id : null,
                'nombres'                  => mb_strtoupper(trim($request->nombres), 'UTF-8'),
                'apellido_paterno'         => mb_strtoupper(trim($request->apellido_paterno), 'UTF-8'),
                'apellido_materno'         => $request->apellido_materno ? mb_strtoupper(trim($request->apellido_materno), 'UTF-8') : null,
                'curp'                     => $esProvisional ? null : mb_strtoupper(trim($request->curp), 'UTF-8'),
                'fecha_nacimiento'         => $request->fecha_nacimiento,
                'edad'                     => $request->edad,
                'clave_edad_id'            => $request->clave_edad_id,
                'sexo_id'                  => $request->sexo_id,
                'sexo_nombre'              => mb_strtoupper($request->sexo_nombre, 'UTF-8'),
                'entidad_nacimiento_id'    => $request->entidad_nacimiento_id,
                'entidad_nacimiento'       => mb_strtoupper($request->entidad_nacimiento, 'UTF-8'),
                'nacio_extranjero'         => $request->boolean('nacio_extranjero'),
                'es_migrante_retornado_id' => $request->es_migrante_retornado_id,
                'afiliacion_id'            => $request->afiliacion_id,
                'afiliacion_nombre'        => mb_strtoupper($request->afiliacion_nombre, 'UTF-8'),
                'num_afiliacion'           => $request->num_afiliacion ? mb_strtoupper(trim($request->num_afiliacion), 'UTF-8') : null,
                'grupo_sanguineo'          => $request->grupo_sanguineo ?: 'NO ESPECIFICADO',
                'alergias'                 => $request->alergias ? mb_strtoupper(trim($request->alergias), 'UTF-8') : 'NEGADAS',
                'es_provisional'           => $esProvisional,
                'id_usuario_registro'      => Auth::id(),
                'fecha_registro'           => now(),
            ]);

            $paciente->direccion()->create([
                'reside_extranjero'        => $request->boolean('reside_extranjero'),
                'pais_nombre'              => mb_strtoupper($request->pais_nombre ?: 'MÉXICO', 'UTF-8'),
                'cve_estado'               => $request->cve_estado,
                'estado'                   => mb_strtoupper(trim($request->estado), 'UTF-8'),
                'cve_municipio'            => $request->cve_municipio,
                'municipio'                => mb_strtoupper(trim($request->municipio), 'UTF-8'),
                'localidad'                => mb_strtoupper(trim($request->localidad), 'UTF-8'),
                'localidad_especifica'     => $request->localidad_especifica ? mb_strtoupper(trim($request->localidad_especifica), 'UTF-8') : null,
                'tipo_vialidad_id'         => $request->tipo_vialidad_id ?? 5,
                'tipo_vialidad_nombre'     => mb_strtoupper($request->tipo_vialidad_nombre ?: 'CALLE', 'UTF-8'),
                'nombre_vialidad'          => mb_strtoupper(trim($request->nombre_vialidad), 'UTF-8'),
                'numero_exterior'          => $request->numero_exterior ?: 'S/N',
                'numero_interior'          => $request->numero_interior,
                'tipo_asentamiento_id'     => $request->tipo_asentamiento_id ?? 9,
                'tipo_asentamiento_nombre' => mb_strtoupper($request->tipo_asentamiento_nombre ?: 'COLONIA', 'UTF-8'),
                'nombre_asentamiento'      => mb_strtoupper(trim($request->nombre_asentamiento), 'UTF-8'),
                'codigo_postal'            => $request->boolean('se_ignora_cp') ? null : $request->codigo_postal,
                'se_ignora_cp'             => $request->boolean('se_ignora_cp'),
                'telefono'                 => $request->telefono,
            ]);

            $paciente->localizacion()->create([
                'pasillo'             => $request->pasillo ? mb_strtoupper(trim($request->pasillo), 'UTF-8') : null,
                'estante'             => $request->estante ? mb_strtoupper(trim($request->estante), 'UTF-8') : null,
                'caja_nivel'          => $request->caja_nivel ? mb_strtoupper(trim($request->caja_nivel), 'UTF-8') : null,
                'estado_expediente'   => 'En Archivo',
                'ultima_modificacion' => now(),
            ]);
        });

        return redirect()
            ->route('pacientes.index')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Expediente Registrado!',
                'text'  => 'El paciente y su ubicación física se guardaron correctamente.',
            ]);
    }

    public function update(UpdatePacienteRequest $request, string $id): RedirectResponse
    {

        

        $paciente = Pacientes::findOrFail($id);

        DB::transaction(function () use ($request, $paciente) {
            $esProvisional = $request->boolean('es_provisional');

            // Buscar el ID interno de la madre si es Recién Nacido (tipo 1)
                $idMadre = null;
                if ($esProvisional && (int) $request->tipo_provisional_id === 1 && $request->filled('expediente_o_curp_madre')) {
                    $terminoMadre = mb_strtoupper(trim($request->expediente_o_curp_madre), 'UTF-8');
                    $madre = Pacientes::where('num_expediente', $terminoMadre)
                        ->orWhere('curp', $terminoMadre)
                        ->first();
                    $idMadre = $madre?->id_paciente;
                }

            $paciente->update([
                'num_expediente'           => mb_strtoupper(trim($request->num_expediente), 'UTF-8'),
                'id_paciente_madre'        => $idMadre,
                'tipo_provisional_id'      => $esProvisional ? $request->tipo_provisional_id : null,
                'nombres'                  => mb_strtoupper(trim($request->nombres), 'UTF-8'),
                'apellido_paterno'         => mb_strtoupper(trim($request->apellido_paterno), 'UTF-8'),
                'apellido_materno'         => $request->apellido_materno ? mb_strtoupper(trim($request->apellido_materno), 'UTF-8') : null,
                'curp'                     => $esProvisional ? null : mb_strtoupper(trim($request->curp), 'UTF-8'),
                'fecha_nacimiento'         => $request->fecha_nacimiento,
                'edad'                     => $request->edad,
                'clave_edad_id'            => $request->clave_edad_id,
                'sexo_id'                  => $request->sexo_id,
                'sexo_nombre'              => mb_strtoupper($request->sexo_nombre, 'UTF-8'),
                'entidad_nacimiento_id'    => $request->entidad_nacimiento_id,
                'entidad_nacimiento'       => mb_strtoupper($request->entidad_nacimiento, 'UTF-8'),
                'nacio_extranjero'         => $request->boolean('nacio_extranjero'),
                'es_migrante_retornado_id' => $request->es_migrante_retornado_id,
                'afiliacion_id'            => $request->afiliacion_id,
                'afiliacion_nombre'        => mb_strtoupper($request->afiliacion_nombre, 'UTF-8'),
                'num_afiliacion'           => $request->num_afiliacion ? mb_strtoupper(trim($request->num_afiliacion), 'UTF-8') : null,
                'grupo_sanguineo'          => $request->grupo_sanguineo ?: 'NO ESPECIFICADO',
                'alergias'                 => $request->alergias ? mb_strtoupper(trim($request->alergias), 'UTF-8') : 'NEGADAS',
                'es_provisional'           => $esProvisional,
            ]);

            // updateOrCreate garantiza que si un registro viejo no tenía fila en direcciones/localización, la crea
            $paciente->direccion()->updateOrCreate(
                ['id_paciente' => $paciente->id_paciente],
                [
                    'reside_extranjero'        => $request->boolean('reside_extranjero'),
                    'pais_nombre'              => mb_strtoupper($request->pais_nombre ?: 'MÉXICO', 'UTF-8'),
                    'cve_estado'               => $request->cve_estado,
                    'estado'                   => mb_strtoupper(trim($request->estado), 'UTF-8'),
                    'cve_municipio'            => $request->cve_municipio,
                    'municipio'                => mb_strtoupper(trim($request->municipio), 'UTF-8'),
                    'localidad'                => mb_strtoupper(trim($request->localidad), 'UTF-8'),
                    'localidad_especifica'     => $request->localidad_especifica ? mb_strtoupper(trim($request->localidad_especifica), 'UTF-8') : null,
                    'tipo_vialidad_id'         => $request->tipo_vialidad_id ?? 5,
                    'tipo_vialidad_nombre'     => mb_strtoupper($request->tipo_vialidad_nombre ?: 'CALLE', 'UTF-8'),
                    'nombre_vialidad'          => mb_strtoupper(trim($request->nombre_vialidad), 'UTF-8'),
                    'numero_exterior'          => $request->numero_exterior ?: 'S/N',
                    'numero_interior'          => $request->numero_interior,
                    'tipo_asentamiento_id'     => $request->tipo_asentamiento_id ?? 9,
                    'tipo_asentamiento_nombre' => mb_strtoupper($request->tipo_asentamiento_nombre ?: 'COLONIA', 'UTF-8'),
                    'nombre_asentamiento'      => mb_strtoupper(trim($request->nombre_asentamiento), 'UTF-8'),
                    'codigo_postal'            => $request->boolean('se_ignora_cp') ? null : $request->codigo_postal,
                    'se_ignora_cp'             => $request->boolean('se_ignora_cp'),
                    'telefono'                 => $request->telefono,
                ]
            );

            $paciente->localizacion()->updateOrCreate(
                ['id_paciente' => $paciente->id_paciente],
                [
                    'pasillo'             => $request->pasillo ? mb_strtoupper(trim($request->pasillo), 'UTF-8') : null,
                    'estante'             => $request->estante ? mb_strtoupper(trim($request->estante), 'UTF-8') : null,
                    'caja_nivel'          => $request->caja_nivel ? mb_strtoupper(trim($request->caja_nivel), 'UTF-8') : null,
                    'ultima_modificacion' => now(),
                ]
            );
        });

        return redirect()
            ->route('pacientes.index')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Expediente Actualizado!',
                'text'  => "Los datos de {$paciente->nombre_completo} se actualizaron correctamente.",
            ]);
    }


    /**
     * Endpoint para el Modal Buscador (devuelve pacientes con su dirección y localización)
     */
    
    /**
     * Filtra municipios por clave de estado (cve_ent)
     */
    public function municipiosAjax(string $nombreEstado): JsonResponse
    {
        $estadosMunicipios = Storage::json('catalogos/estados-municipios.json') ?? [];
        $municipios = $estadosMunicipios[urldecode($nombreEstado)] ?? [];

        return response()->json($municipios);
    }

}
