@props(['paciente'])

<!-- 1. Encabezado Tipo Ficha Clínica + Formatos PDF -->
<div class="card card-body  mb-3">
    <div class="row align-items-center g-3">
        <div class="col-auto">
            <span class="avatar avatar-lg rounded bg-primary-lt fw-bold fs-2">
                {{ mb_substr($paciente->nombres, 0, 1) }}{{ mb_substr($paciente->apellido_paterno, 0, 1) }}
            </span>
        </div>
        <div class="col">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3 class="mb-0 text-uppercase">{{ $paciente->nombres }} {{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }}</h3>
                @if ($paciente->es_provisional)
                    <span class="badge bg-warning text-dark">
                        Provisional ({{ $paciente->tipo_provisional_id == 1 ? 'Recién Nacido' : 'Transitorio' }})
                    </span>
                @else
                    <span class="badge bg-success-lt">Expediente Definitivo</span>
                @endif
            </div>
            <div class="text-muted mt-1 small">
                <span class="me-3"><i class="ti ti-folder icon"></i> Exp: <strong class="text-primary">{{ $paciente->num_expediente }}</strong></span>
                <span class="me-3"><i class="ti ti-id icon"></i> CURP: <strong>{{ $paciente->curp ?? 'NO APLICA' }}</strong></span>
                <span><i class="ti ti-cake icon"></i> {{ $paciente->edad }} {{ $paciente->clave_edad_id == 1 ? 'Hrs/Días' : ($paciente->clave_edad_id == 2 ? 'Meses' : 'Años') }} ({{ $paciente->sexo_nombre }})</span>
            </div>
        </div>
        <div class="col-12 col-md-auto">
            <div class="btn-list">
                <a href="{{ route('pacientes.pdf', ['id' => $paciente->id_paciente, 'formato' => 'caratula']) }}"
                    target="_blank" class="btn btn-primary btn-sm">
                    <i class="ti ti-file-text icon"></i> Carátula
                </a>
                <a href="{{ route('pacientes.pdf', ['id' => $paciente->id_paciente, 'formato' => 'ingreso']) }}"
                    target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="ti ti-file-plus icon"></i> Hoja Ingreso
                </a>
                <a href="{{ route('pacientes.pdf', ['id' => $paciente->id_paciente, 'formato' => 'consulta']) }}"
                    target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="ti ti-stethoscope icon"></i> Hoja Consulta
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Alerta destacada si es Recién Nacido o tiene Alergias -->
@if ($paciente->es_provisional && $paciente->tipo_provisional_id == 1)
    <div class="alert alert-warning mb-3">
        <i class="ti ti-baby-carriage icon me-1"></i>
        <strong>Vinculado a Madre:</strong> Expediente <strong>{{ $paciente->madre?->num_expediente ?? 'N/A' }}</strong> — {{ $paciente->madre?->nombre_completo ?? 'Sin datos' }}
    </div>
@endif

@if ($paciente->alergias && !in_array(mb_strtoupper($paciente->alergias), ['NEGADAS', 'NINGUNA', 'NO']))
    <div class="alert alert-danger mb-3">
        <i class="ti ti-alert-triangle icon me-1"></i>
        <strong>ALERGIAS REGISTRADAS:</strong> {{ $paciente->alergias }}
    </div>
@endif

<!-- 2. Cuadrícula de Datos (Datagrid nativo de Tabler) -->
<div class="row g-3">
    <!-- Tarjeta: Datos Demográficos y Médicos -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header">
                <h4 class="card-title"><i class="ti ti-user-scan icon me-1 text-primary"></i> Datos Demográficos y Afiliación</h4>
            </div>
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item">
                        <div class="datagrid-title">Fecha de Nacimiento</div>
                        <div class="datagrid-content">
                            {{ $paciente->fecha_nacimiento ? \Carbon\Carbon::parse($paciente->fecha_nacimiento)->format('d/m/Y') : '—' }}
                        </div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Entidad de Nacimiento</div>
                        <div class="datagrid-content">{{ $paciente->entidad_nacimiento }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Migrante / Retornado</div>
                        <div class="datagrid-content">
                            {{ $paciente->es_migrante_retornado_id == 1 ? 'SÍ' : ($paciente->es_migrante_retornado_id == 2 ? 'NO' : 'SE IGNORA') }}
                        </div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Afiliación / Derechohabiencia</div>
                        <div class="datagrid-content"><span class="badge bg-azure-lt">{{ $paciente->afiliacion_nombre }}</span></div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">No. Afiliación / Póliza</div>
                        <div class="datagrid-content">{{ $paciente->num_afiliacion ?? '—' }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Grupo Sanguíneo</div>
                        <div class="datagrid-content"><strong>{{ $paciente->grupo_sanguineo ?? 'SE IGNORA' }}</strong></div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Alergias</div>
                        <div class="datagrid-content">{{ $paciente->alergias ?? 'NEGADAS' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjeta: Ubicación Física y Domicilio -->
    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="ti ti-archive icon me-1 text-warning"></i> Ubicación Física en Archivo</h4>
            </div>
            <div class="card-body">
                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="text-muted small">Pasillo</div>
                            <div class="fw-bold fs-3">{{ $paciente->localizacion?->pasillo ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="text-muted small">Estante</div>
                            <div class="fw-bold fs-3">{{ $paciente->localizacion?->estante ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="text-muted small">Caja / Nivel</div>
                            <div class="fw-bold fs-3">{{ $paciente->localizacion?->caja_nivel ?? '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="ti ti-map-pin icon me-1 text-success"></i> Domicilio y Contacto</h4>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <strong>Dirección:</strong><br>
                    {{ $paciente->direccion?->tipo_vialidad_nombre }} {{ $paciente->direccion?->nombre_vialidad }} #{{ $paciente->direccion?->numero_exterior ?? 'S/N' }},
                    {{ $paciente->direccion?->tipo_asentamiento_nombre }} {{ $paciente->direccion?->nombre_asentamiento }}
                    @if ($paciente->direccion?->codigo_postal)
                        , C.P. {{ $paciente->direccion->codigo_postal }}
                    @endif
                </p>
                <p class="mb-2">
                    <strong>Localidad / Municipio:</strong><br>
                    {{ $paciente->direccion?->localidad ?? '—' }}, {{ $paciente->direccion?->municipio ?? '—' }}, {{ $paciente->direccion?->estado ?? '—' }}
                </p>
                <p class="mb-0">
                    <strong>Teléfono:</strong> {{ $paciente->direccion?->telefono ?? 'Sin teléfono registrado' }}
                </p>
            </div>
        </div>
    </div>
</div>
