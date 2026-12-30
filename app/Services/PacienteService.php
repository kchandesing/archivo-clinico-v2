<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Pacientes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PacienteService
{
    private const CATALOGOS_CACHE_KEY = 'pacientes.catalogos.v1';

    /**
     * Obtiene y cachea los catálogos estáticos desde storage/app/private/catalogos.
     */
    public function obtenerCatalogos(): array
    {
        return Cache::rememberForever(self::CATALOGOS_CACHE_KEY, function (): array {
            $estadosMunicipios = Storage::json('catalogos/estados-municipios.json') ?? [];

            return [
                'afiliaciones'       => $this->leerCatalogo('catalogos/afiliacion.json'),
                'sexos'              => $this->leerCatalogo('catalogos/sexo.json'),
                'tipos_vialidad'     => $this->leerCatalogo('catalogos/tipo_vialidad.json'),
                'tipos_asentamiento' => $this->leerCatalogo('catalogos/tipo_asentamiento.json'),
                'estados'            => array_keys($estadosMunicipios),
            ];
        });
    }

    /**
     * Devuelve los municipios correspondientes a un estado dado.
     */
    public function obtenerMunicipiosPorEstado(string $nombreEstado): array
    {
        $estadosMunicipios = Storage::json('catalogos/estados-municipios.json') ?? [];

        return $estadosMunicipios[urldecode($nombreEstado)] ?? [];
    }

    /**
     * Filtra y pagina los pacientes para la bandeja principal.
     */
    public function paginarConFiltros(array $filtros = [], int $porPagina = 15): LengthAwarePaginator
    {
        return Pacientes::with(['direccion', 'localizacion', 'madre'])
            ->when(!empty($filtros['num_expediente']), fn ($q) => $q->where('num_expediente', 'ILIKE', '%' . trim($filtros['num_expediente']) . '%'))
            ->when(!empty($filtros['curp']), fn ($q) => $q->where('curp', 'ILIKE', '%' . trim($filtros['curp']) . '%'))
            ->when(!empty($filtros['nombres']), fn ($q) => $q->where('nombres', 'ILIKE', '%' . trim($filtros['nombres']) . '%'))
            ->when(!empty($filtros['apellido_paterno']), fn ($q) => $q->where('apellido_paterno', 'ILIKE', '%' . trim($filtros['apellido_paterno']) . '%'))
            ->when(!empty($filtros['apellido_materno']), fn ($q) => $q->where('apellido_materno', 'ILIKE', '%' . trim($filtros['apellido_materno']) . '%'))
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Crea un expediente completo (Paciente + Dirección + Localización Física) en una transacción atómica.
     */
    public function crearExpediente(array $datos, int $usuarioId): Pacientes
    {
        return DB::transaction(function () use ($datos, $usuarioId): Pacientes {
            $esProvisional = (bool) ($datos['es_provisional'] ?? false);
            $idMadre = $this->resolverIdMadre($datos, $esProvisional);

            $payloadPaciente = $this->formatearDatosPaciente($datos, $esProvisional, $idMadre);
            $payloadPaciente['num_expediente'] = $this->resolverFolioInicial($datos, $esProvisional);
            $payloadPaciente['id_usuario_registro'] = $usuarioId;
            $payloadPaciente['fecha_registro'] = now();

            $paciente = Pacientes::create($payloadPaciente);
            $paciente->direccion()->create($this->formatearDatosDireccion($datos));

            $payloadLocalizacion = $this->formatearDatosLocalizacion($datos);
            $payloadLocalizacion['estado_expediente'] = 'En Archivo';
            $paciente->localizacion()->create($payloadLocalizacion);

            return $paciente;
        });
    }

    /**
     * Actualiza un expediente completo (Paciente + Dirección + Localización Física).
     */
    public function actualizarExpediente(Pacientes $paciente, array $datos): Pacientes
    {
        return DB::transaction(function () use ($paciente, $datos): Pacientes {
            $esProvisional = (bool) ($datos['es_provisional'] ?? false);
            $idMadre = $this->resolverIdMadre($datos, $esProvisional);

            $payloadPaciente = $this->formatearDatosPaciente($datos, $esProvisional, $idMadre);
            $payloadPaciente['num_expediente'] = $this->normalizarMayusculas($datos['num_expediente']);

            $paciente->update($payloadPaciente);

            $paciente->direccion()->updateOrCreate(
                ['id_paciente' => $paciente->id_paciente],
                $this->formatearDatosDireccion($datos)
            );

            $paciente->localizacion()->updateOrCreate(
                ['id_paciente' => $paciente->id_paciente],
                $this->formatearDatosLocalizacion($datos)
            );

            return $paciente;
        });
    }

    private function leerCatalogo(string $ruta): array
    {
        $contenido = Storage::json($ruta);

        return $contenido['datos'] ?? $contenido ?? [];
    }

    private function resolverFolioInicial(array $datos, bool $esProvisional): string
    {
        if (!$esProvisional) {
            return $this->normalizarMayusculas($datos['num_expediente']);
        }

        return match ((int) ($datos['tipo_provisional_id'] ?? 0)) {
            1       => 'RN-TEMP',     // El trigger de PostgreSQL lo convierte a FOLIO_MADRE-H#
            2       => 'PROVISIONAL', // El trigger de PostgreSQL lo convierte a PROV-YYYY-#####
            default => $this->normalizarMayusculas($datos['num_expediente'] ?? 'PROVISIONAL'),
        };
    }

    private function resolverIdMadre(array $datos, bool $esProvisional): ?int
    {
        if (!$esProvisional || (int) ($datos['tipo_provisional_id'] ?? 0) !== 1 || empty($datos['expediente_o_curp_madre'])) {
            return null;
        }

        $termino = $this->normalizarMayusculas($datos['expediente_o_curp_madre']);

        return Pacientes::where('num_expediente', $termino)
            ->orWhere('curp', $termino)
            ->value('id_paciente');
    }

    private function formatearDatosPaciente(array $datos, bool $esProvisional, ?int $idMadre): array
    {
        return [
            'id_paciente_madre'        => $idMadre,
            'tipo_provisional_id'      => $esProvisional ? $datos['tipo_provisional_id'] : null,
            'nombres'                  => $this->normalizarMayusculas($datos['nombres']),
            'apellido_paterno'         => $this->normalizarMayusculas($datos['apellido_paterno']),
            'apellido_materno'         => $this->normalizarNullable($datos['apellido_materno'] ?? null),
            'curp'                     => $esProvisional ? null : $this->normalizarMayusculas($datos['curp']),
            'fecha_nacimiento'         => $datos['fecha_nacimiento'],
            'edad'                     => (int) $datos['edad'],
            'clave_edad_id'            => (int) $datos['clave_edad_id'],
            'sexo_id'                  => (int) $datos['sexo_id'],
            'sexo_nombre'              => $this->normalizarMayusculas($datos['sexo_nombre']),
            'entidad_nacimiento_id'    => (int) $datos['entidad_nacimiento_id'],
            'entidad_nacimiento'       => $this->normalizarMayusculas($datos['entidad_nacimiento']),
            'nacio_extranjero'         => (bool) ($datos['nacio_extranjero'] ?? false),
            'es_migrante_retornado_id' => (int) $datos['es_migrante_retornado_id'],
            'afiliacion_id'            => (int) $datos['afiliacion_id'],
            'afiliacion_nombre'        => $this->normalizarMayusculas($datos['afiliacion_nombre']),
            'num_afiliacion'           => $this->normalizarNullable($datos['num_afiliacion'] ?? null),
            'grupo_sanguineo'          => $this->normalizarNullable($datos['grupo_sanguineo'] ?? null) ?? 'SE IGNORA',
            'alergias'                 => $this->normalizarNullable($datos['alergias'] ?? null) ?? 'NEGADAS',
            'es_provisional'           => $esProvisional,
        ];
    }

    private function formatearDatosDireccion(array $datos): array
    {
        $seIgnoraCp = (bool) ($datos['se_ignora_cp'] ?? false);

        return [
            'reside_extranjero'        => (bool) ($datos['reside_extranjero'] ?? false),
            'pais_nombre'              => $this->normalizarMayusculas($datos['pais_nombre'] ?? 'MÉXICO'),
            'cve_estado'               => $datos['cve_estado'] ?? null,
            'estado'                   => $this->normalizarMayusculas($datos['estado']),
            'cve_municipio'            => $datos['cve_municipio'] ?? null,
            'municipio'                => $this->normalizarMayusculas($datos['municipio']),
            'localidad'                => $this->normalizarMayusculas($datos['localidad']),
            'localidad_especifica'     => $this->normalizarNullable($datos['localidad_especifica'] ?? null),
            'tipo_vialidad_id'         => (int) ($datos['tipo_vialidad_id'] ?? 5),
            'tipo_vialidad_nombre'     => $this->normalizarMayusculas($datos['tipo_vialidad_nombre'] ?? 'CALLE'),
            'nombre_vialidad'          => $this->normalizarMayusculas($datos['nombre_vialidad']),
            'numero_exterior'          => $this->normalizarNullable($datos['numero_exterior'] ?? null) ?? 'S/N',
            'numero_interior'          => $this->normalizarNullable($datos['numero_interior'] ?? null),
            'tipo_asentamiento_id'     => (int) ($datos['tipo_asentamiento_id'] ?? 9),
            'tipo_asentamiento_nombre' => $this->normalizarMayusculas($datos['tipo_asentamiento_nombre'] ?? 'COLONIA'),
            'nombre_asentamiento'      => $this->normalizarMayusculas($datos['nombre_asentamiento']),
            'codigo_postal'            => $seIgnoraCp ? null : ($datos['codigo_postal'] ?? null),
            'se_ignora_cp'             => $seIgnoraCp,
            'telefono'                 => $datos['telefono'] ?? null,
        ];
    }

    private function formatearDatosLocalizacion(array $datos): array
    {
        return [
            'pasillo'             => $this->normalizarNullable($datos['pasillo'] ?? null),
            'estante'             => $this->normalizarNullable($datos['estante'] ?? null),
            'caja_nivel'          => $this->normalizarNullable($datos['caja_nivel'] ?? null),
            'ultima_modificacion' => now(),
        ];
    }

    private function normalizarMayusculas(string $valor): string
    {
        return mb_strtoupper(trim($valor), 'UTF-8');
    }

    private function normalizarNullable(?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '') {
            return null;
        }

        return $this->normalizarMayusculas($valor);
    }
}
