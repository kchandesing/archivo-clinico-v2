@extends('tablar::page')

@section('content')
    <!-- Page header -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Archivo Clínico</div>
                    <h2 class="page-title">Gestión de Pacientes y Expedientes</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-primary" onclick="abrirModalNuevoBloqueado()">
                        <i class="ti ti-user-plus icon"></i> Agregar paciente
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible" role="alert">
                    <div class="d-flex">
                        <div><i class="ti ti-alert-circle icon alert-icon"></i></div>
                        <div>
                            <h4 class="alert-title">Verifica los datos del expediente:</h4>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div>
            @endif

            <!-- Bandeja de búsqueda por filtrado -->
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title"><i class="ti ti-filter icon me-1"></i> Búsqueda Directa en Archivo</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('pacientes.index') }}" method="GET" class="row g-2">
                        <div class="col-md-2">
                            <label class="form-label">No. Expediente</label>
                            <input type="text" name="num_expediente" class="form-control text-uppercase"
                                value="{{ request('num_expediente') }}" placeholder="Ej. 2026-001">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">CURP</label>
                            <input type="text" name="curp" class="form-control text-uppercase" maxlength="18"
                                value="{{ request('curp') }}" placeholder="18 caracteres">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Nombre(s)</label>
                            <input type="text" name="nombres" class="form-control text-uppercase"
                                value="{{ request('nombres') }}" placeholder="Nombre">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Primer Apellido</label>
                            <input type="text" name="apellido_paterno" class="form-control text-uppercase"
                                value="{{ request('apellido_paterno') }}" placeholder="Paterno">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Segundo Apellido</label>
                            <input type="text" name="apellido_materno" class="form-control text-uppercase"
                                value="{{ request('apellido_materno') }}" placeholder="Materno">
                        </div>
                        <div class="col-md-1 d-flex align-items-end gap-1">
                            <button type="submit" class="btn btn-primary w-100" title="Filtrar">
                                <i class="ti ti-search"></i>
                            </button>
                            @if (request()->hasAny(['num_expediente', 'curp', 'nombres', 'apellido_paterno', 'apellido_materno']))
                                <a href="{{ route('pacientes.index') }}" class="btn btn-outline-secondary" title="Limpiar">
                                    <i class="ti ti-x"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla de Resultados -->
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter table-hover card-table">
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>CURP</th>
                                <th>Paciente</th>
                                <th>Sexo / Edad</th>
                                <th>Afiliación</th>
                                <th>Ubicación Física</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pacientes as $paciente)
                                <tr style="cursor: pointer;" onclick='cargarPacienteEnModal(@json($paciente))'>
                                    <td class="fw-bold text-primary">
                                        {{ $paciente->num_expediente }}
                                        @if ($paciente->es_provisional)
                                            <span class="badge bg-warning-lt ms-1">Provisional</span>
                                        @endif
                                    </td>
                                    <td>{{ $paciente->curp ?? 'SIN CURP' }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $paciente->nombres }} {{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }}</div>
                                        <div class="text-muted small">{{ $paciente->direccion?->municipio }}, {{ $paciente->direccion?->estado }}</div>
                                    </td>
                                    <td>
                                        {{ $paciente->sexo_nombre }} · {{ $paciente->edad }}
                                        {{ $paciente->clave_edad_id == 1 ? 'Hrs' : ($paciente->clave_edad_id == 2 ? 'Meses' : 'Años') }}
                                    </td>
                                    <td>
                                        <span class="badge bg-azure-lt">{{ $paciente->afiliacion_nombre }}</span>
                                    </td>
                                    <td>
                                        @if ($paciente->localizacion?->pasillo)
                                            P:{{ $paciente->localizacion->pasillo }} / E:{{ $paciente->localizacion->estante }} / C:{{ $paciente->localizacion->caja_nivel }}
                                        @else
                                            <span class="text-muted small">Sin asignar</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-edit icon"></i> Abrir / Editar
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No se encontraron pacientes con los criterios actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    {{ $pacientes->links() }}
                </div>
            </div>
        </div>
    </div>
<!-- MODAL 1: EXPEDIENTE DEL PACIENTE -->
    <div class="modal modal-blur fade" id="modal-paciente" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <form id="form-paciente" action="{{ route('pacientes.store') }}" method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="modal-paciente-titulo">Registro de Expediente Clínico</h5>
                    <div class="ms-auto d-flex gap-2 align-items-center">
                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#modal-buscar-paciente">
                            <i class="ti ti-search icon"></i> Buscar Paciente
                        </button>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body">
                    <!-- Barra de Formatos PDF -->
                    <div id="barra-formatos-pdf" class="alert alert-info d-none mb-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-bold"><i class="ti ti-printer icon me-1"></i> Formatos del Expediente:</span>
                            <div class="btn-group">
                                <a href="#" id="btn-pdf-caratula" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-file-text icon"></i> Carátula
                                </a>
                                <a href="#" id="btn-pdf-ingreso" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-file-plus icon"></i> Hoja Ingreso
                                </a>
                                <a href="#" id="btn-pdf-consulta" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-stethoscope icon"></i> Hoja Consulta
                                </a>
                            </div>
                        </div>
                    </div>

                    <fieldset id="fieldset-paciente" disabled>
                        <!-- Sección 1: Identificación -->
                        <h4 class="text-primary border-bottom pb-1 mb-3">1. Identificación y Tipo de Expediente</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3 d-flex align-items-end">
                                <label class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="es_provisional" id="es_provisional" value="1">
                                    <span class="form-check-label fw-bold">Expediente Provisional</span>
                                </label>
                            </div>
                            <div class="col-md-3" id="div-tipo-provisional" style="display: none;">
                                <label class="form-label required">Tipo Provisional</label>
                                <select name="tipo_provisional_id" id="tipo_provisional_id" class="form-select">
                                    <option value="">Seleccione...</option>
                                    <option value="1">1 - Recién Nacido (Hijo de madre)</option>
                                    <option value="2">2 - Transitorio / Desconocido</option>
                                </select>
                            </div>
                            <div class="col-md-2" id="div-id-madre" style="display: none;">
                                <label class="form-label required">ID Paciente Madre</label>
                                <input type="number" name="id_paciente_madre" id="id_paciente_madre" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">No. Expediente</label>
                                <input type="text" name="num_expediente" id="num_expediente" class="form-control text-uppercase" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">CURP</label>
                                <input type="text" name="curp" id="curp" class="form-control text-uppercase" maxlength="18">
                            </div>
                        </div>

                        <!-- Sección 2: Datos Personales -->
                        <h4 class="text-primary border-bottom pb-1 mb-3">2. Datos Personales y Afiliación</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label required">Nombre(s)</label>
                                <input type="text" name="nombres" id="nombres" class="form-control text-uppercase" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">Primer Apellido</label>
                                <input type="text" name="apellido_paterno" id="apellido_paterno" class="form-control text-uppercase" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Segundo Apellido</label>
                                <input type="text" name="apellido_materno" id="apellido_materno" class="form-control text-uppercase">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">Fecha Nacimiento</label>
                                <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control" onchange="calcularEdad()" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Edad</label>
                                <input type="number" name="edad" id="edad" class="form-control" min="0" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Unidad Edad</label>
                                <select name="clave_edad_id" id="clave_edad_id" class="form-select" required>
                                    <option value="3">Años</option>
                                    <option value="2">Meses</option>
                                    <option value="1">Horas / Días</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Sexo</label>
                                <input type="hidden" name="sexo_nombre" id="sexo_nombre">
                                <select name="sexo_id" id="sexo_id" class="form-select" onchange="syncSelectText(this, 'sexo_nombre')" required>
                                    <option value="">Seleccione...</option>
                                    @foreach ($catalogos['sexos'] as $sexo)
                                        <option value="{{ $sexo['id'] ?? $sexo['clave'] ?? '' }}">{{ $sexo['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">Entidad Nacimiento</label>
                                <input type="hidden" name="entidad_nacimiento" id="entidad_nacimiento" value="Yucatán">
                                <select name="entidad_nacimiento_id" id="entidad_nacimiento_id" class="form-select" onchange="syncSelectText(this, 'entidad_nacimiento')" required>
                                    <option value="">Seleccione...</option>
                                    @foreach ($catalogos['estados'] as $index => $edo)
                                        @php $idEdo = $index + 1; @endphp
                                        <option value="{{ $idEdo }}" {{ $edo === 'Yucatán' ? 'selected' : '' }}>
                                            {{ $edo }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Migrante</label>
                                <select name="es_migrante_retornado_id" id="es_migrante_retornado_id" class="form-select" required>
                                    <option value="2">No</option>
                                    <option value="1">Sí</option>
                                    <option value="9">Se ignora</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">Afiliación</label>
                                <input type="hidden" name="afiliacion_nombre" id="afiliacion_nombre">
                                <select name="afiliacion_id" id="afiliacion_id" class="form-select" onchange="syncSelectText(this, 'afiliacion_nombre')" required>
                                    <option value="">Seleccione...</option>
                                    @foreach ($catalogos['afiliaciones'] as $af)
                                        <option value="{{ $af['id'] ?? $af['clave'] ?? '' }}">{{ $af['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">No. Afiliación / Póliza</label>
                                <input type="text" name="num_afiliacion" id="num_afiliacion" class="form-control text-uppercase">
                            </div>
                                <div class="col-md-2">
                                    <label class="form-label">Grupo Sanguíneo</label>
                                    <select name="grupo_sanguineo" id="grupo_sanguineo" class="form-select">
                                        <option value="NO ESPECIFICADO">NO ESPECIFICADO</option>
                                        <option value="O+">O+</option>
                                        <option value="O-">O-</option>
                                        <option value="A+">A+</option>
                                        <option value="A-">A-</option>
                                        <option value="B+">B+</option>
                                        <option value="B-">B-</option>
                                        <option value="AB+">AB+</option>
                                        <option value="AB-">AB-</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Alergias</label>
                                    <input type="text" name="alergias" id="alergias" class="form-control text-uppercase" placeholder="NEGADAS">
                                </div>
                            </div>

                            <!-- Sección 3: Domicilio -->
                            <h4 class="text-primary border-bottom pb-1 mb-3">3. Domicilio de Residencia</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label required">Estado</label>
                                    <select name="estado" id="estado" class="form-select" onchange="cargarMunicipios(this.value)" required>
                                        <option value="">Seleccione estado...</option>
                                        @foreach ($catalogos['estados'] as $edo)
                                            <option value="{{ $edo }}">{{ $edo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Municipio</label>
                                    <select name="municipio" id="municipio" class="form-select" required>
                                        <option value="">Seleccione estado primero...</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Localidad</label>
                                    <input type="text" name="localidad" id="localidad" class="form-control text-uppercase" placeholder="Ej. PETO" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Localidad (INEGI)</label>
                                    <input type="hidden" name="localidad" id="localidad">
                                    <select id="select_localidad" class="form-select" onchange="syncSelectText(this, 'localidad')" required>
                                        <option value="">Seleccione municipio...</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label required">Tipo Vialidad</label>
                                    <input type="hidden" name="tipo_vialidad_nombre" id="tipo_vialidad_nombre" value="CALLE">
                                    <select name="tipo_vialidad_id" id="tipo_vialidad_id" class="form-select" onchange="syncSelectText(this, 'tipo_vialidad_nombre')" required>
                                        @foreach ($catalogos['tipos_vialidad'] as $tv)
                                            <option value="{{ $tv['id'] ?? $tv['clave'] ?? 5 }}">{{ $tv['nombre'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label required">Nombre de Vialidad (Calle)</label>
                                    <input type="text" name="nombre_vialidad" id="nombre_vialidad" class="form-control text-uppercase" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">No. Exterior</label>
                                    <input type="text" name="numero_exterior" id="numero_exterior" class="form-control text-uppercase" placeholder="S/N">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">C.P.</label>
                                    <input type="text" name="codigo_postal" id="codigo_postal" class="form-control" maxlength="5">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required">Colonia / Asentamiento</label>
                                    <input type="text" name="nombre_asentamiento" id="nombre_asentamiento" class="form-control text-uppercase" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono de Contacto</label>
                                    <input type="text" name="telefono" id="telefono" class="form-control" maxlength="15">
                                </div>
                            </div>

                            <!-- Sección 4: Localización Física en Archivo -->
                            <h4 class="text-primary border-bottom pb-1 mb-3">4. Ubicación Física en Archivo</h4>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Pasillo / Anaquel</label>
                                    <input type="text" name="pasillo" id="pasillo" class="form-control text-uppercase" placeholder="Ej. A-1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Estante / Entrepaño</label>
                                    <input type="text" name="estante" id="estante" class="form-control text-uppercase" placeholder="Ej. E-04">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Caja / Nivel</label>
                                    <input type="text" name="caja_nivel" id="caja_nivel" class="form-control text-uppercase" placeholder="Ej. C-12">
                                </div>
                            </div>
                        </fieldset>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btn-guardar-paciente" class="btn btn-primary" disabled>
                            <i class="ti ti-device-floppy icon"></i> Guardar Expediente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
         <!-- MODAL 2: BUSCADOR DE PACIENTES -->
    <div class="modal modal-blur fade" id="modal-buscar-paciente" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="ti ti-search icon me-1"></i> Verificar Existencia de Paciente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Buscar por:</label>
                            <select id="busqueda-tipo" class="form-select">
                                <option value="curp">CURP</option>
                                <option value="nombre">Nombre / Apellidos</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dato a consultar:</label>
                            <input type="text" id="busqueda-termino" class="form-control text-uppercase"
                                placeholder="Escribe CURP o nombre..." onkeydown="if(event.key==='Enter'){event.preventDefault(); ejecutarBusquedaModal();}">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-info w-100" onclick="ejecutarBusquedaModal()">
                                Buscar
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-vcenter table-hover card-table border">
                            <thead>
                                <tr>
                                    <th>Expediente</th>
                                    <th>CURP</th>
                                    <th>Nombre Completo</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-resultados-busqueda">
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        Ingresa un dato y presiona "Buscar" para verificar si el paciente ya tiene expediente.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <span id="mensaje-busqueda" class="text-muted small me-auto">Si no existe coincidencia, se habilitará el botón de registro.</span>
                    <button type="button" id="btn-habilitar-registro" class="btn btn-success" disabled onclick="habilitarRegistroNuevo()">
                        <i class="ti ti-user-plus icon"></i> No existe, Registrar Nuevo
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.PacienteConfig = {
            baseUrl: "{{ url('/pacientes') }}",
            storeUrl: "{{ route('pacientes.store') }}",
            buscarAjaxUrl: "{{ route('pacientes.buscarAjax') }}"
        };
    </script>
    <script src="{{ asset('js/logica.js') }}"></script>
@endsection
          