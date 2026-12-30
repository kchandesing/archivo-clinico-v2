@extends('tablar::page')

@section('content')
    <!-- Page header -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Logística de Archivo Clínico</div>
                    <h2 class="page-title">Préstamos y Rotación de Expedientes</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-prestamo-nuevo">
                        <i class="ti ti-folder-share icon"></i> Registrar Salida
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
                            <h4 class="alert-title">No se pudo completar la operación:</h4>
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

            <!-- Filtros de Búsqueda -->
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('prestamos.index') }}" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label">Buscar por Expediente, CURP, Paciente, Solicitante o Área</label>
                            <input type="text" name="buscar" class="form-control text-uppercase"
                                value="{{ request('buscar') }}" placeholder="Ej. 00001, URGENCIAS, DR. PEREZ...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Estado del Préstamo</label>
                            <select name="estado" class="form-select">
                                <option value="activos" {{ request('estado', 'activos') === 'activos' ? 'selected' : '' }}>
                                    En Préstamo (Activos)
                                </option>
                                <option value="devueltos" {{ request('estado') === 'devueltos' ? 'selected' : '' }}>
                                    Devueltos al Archivo
                                </option>
                                <option value="todos" {{ request('estado') === 'todos' ? 'selected' : '' }}>
                                    Todos los Registros
                                </option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ti ti-search icon"></i> Filtrar
                            </button>
                            @if (request()->hasAny(['buscar', 'estado']))
                                <a href="{{ route('prestamos.index') }}" class="btn btn-outline-secondary" title="Limpiar">
                                    <i class="ti ti-x"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla de Préstamos -->
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter table-hover card-table">
                        <thead>
                            <tr>
                                <th>Expediente / Paciente</th>
                                <th>Ubicación Actual (Área)</th>
                                <th>Solicitante / Responsable</th>
                                <th>Fecha Salida</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($prestamos as $prestamo)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-primary">{{ $prestamo->paciente->num_expediente }}</div>
                                        <div class="small fw-bold">
                                            {{ $prestamo->paciente->apellido_paterno }} {{ $prestamo->paciente->apellido_materno }} {{ $prestamo->paciente->nombres }}
                                        </div>
                                        <div class="text-muted small">
                                            Anaquel:
                                            @if ($prestamo->paciente->localizacion?->pasillo)
                                                P:{{ $prestamo->paciente->localizacion->pasillo }} / E:{{ $prestamo->paciente->localizacion->estante }} / C:{{ $prestamo->paciente->localizacion->caja_nivel }}
                                            @else
                                                Sin asignar
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-azure-lt fs-5">{{ $prestamo->departamento_actual }}</span>
                                        @if ($prestamo->rotaciones->count() > 0)
                                            <div class="small text-muted mt-1">
                                                <i class="ti ti-arrows-exchange icon"></i> {{ $prestamo->rotaciones->count() }} rotación(es)
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $prestamo->nombre_solicitante }}</div>
                                        <div class="text-muted small">Entregó: {{ $prestamo->usuarioEntrega?->nombres }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $prestamo->fecha_salida->format('d/m/Y H:i') }}</div>
                                        <div class="text-muted small">{{ $prestamo->fecha_salida->diffForHumans() }}</div>
                                    </td>
                                    <td>
                                        @if ($prestamo->fecha_devolucion_real === null)
                                            <span class="badge bg-warning text-dark">Prestado</span>
                                        @else
                                            <span class="badge bg-success-lt">Devuelto</span>
                                            <div class="text-muted small">{{ $prestamo->fecha_devolucion_real->format('d/m/Y H:i') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-list justify-content-end">
                                            <!-- Botón Ver Bitácora / Rotaciones -->
                                            <button type="button" class="btn btn-sm btn-outline-info" title="Ver historial de movimientos"
                                                data-bs-toggle="modal" data-bs-target="#modal-historial-{{ $prestamo->id_prestamo }}">
                                                <i class="ti ti-history icon"></i> Bitácora
                                            </button>

                                            @if ($prestamo->fecha_devolucion_real === null)
                                                <!-- Botón Rotar Área -->
                                                <button type="button" class="btn btn-sm btn-outline-warning" title="Rotar a otro servicio"
                                                    data-bs-toggle="modal" data-bs-target="#modal-rotar-{{ $prestamo->id_prestamo }}">
                                                    <i class="ti ti-transfer icon"></i> Rotar
                                                </button>

                                                <!-- Botón Recibir Devolución -->
                                                <button type="button" class="btn btn-sm btn-success" title="Registrar devolución al archivo"
                                                    data-bs-toggle="modal" data-bs-target="#modal-devolver-{{ $prestamo->id_prestamo }}">
                                                    <i class="ti ti-folder-check icon"></i> Devolver
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No hay registros de préstamos con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    {{ $prestamos->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- =====================================================================
         MODAL 1: REGISTRAR NUEVA SALIDA DE EXPEDIENTE
         ===================================================================== -->
    <div class="modal modal-blur fade" id="modal-prestamo-nuevo" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('prestamos.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="ti ti-folder-share icon me-1"></i> Registrar Salida de Expediente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">No. de Expediente o CURP del Paciente</label>
                        <input type="text" name="expediente_o_curp" class="form-control text-uppercase"
                            value="{{ old('expediente_o_curp') }}" placeholder="Ej. 00001 o CURP de 18 caracteres" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Departamento / Servicio Destino</label>
                        <input type="text" name="departamento_actual" list="lista-areas" class="form-control text-uppercase"
                            value="{{ old('departamento_actual') }}" placeholder="Ej. URGENCIAS, CONSULTA EXTERNA..." required>
                        <datalist id="lista-areas">
                            <option value="URGENCIAS">
                            <option value="INFORMATICA">
                            <option value="CONSULTA EXTERNA">
                            <option value="GINECOLOGÍA Y OBSTETRICIA">
                            <option value="PEDIATRÍA">
                            <option value="CIRUGÍA GENERAL">
                            <option value="MEDICINA INTERNA">
                            <option value="HOSPITALIZACIÓN">
                            <option value="TRABAJO SOCIAL">
                            <option value="DIRECCIÓN MÉDICA">
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nombre del Solicitante (Médico / Enfermería / Personal)</label>
                        <input type="text" name="nombre_solicitante" class="form-control text-uppercase"
                            value="{{ old('nombre_solicitante') }}" placeholder="Nombre completo de quien recibe la carpeta" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" rows="2" class="form-control text-uppercase"
                            placeholder="Opcional (ej. Ingreso a piso, interconsulta...)">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Registrar Salida</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =====================================================================
         MODALES POR FILA: ROTAR, DEVOLVER Y BITÁCORA
         ===================================================================== -->
    @foreach ($prestamos as $prestamo)
        @if ($prestamo->fecha_devolucion_real === null)
            <!-- Modal Rotar Área -->
            <div class="modal modal-blur fade" id="modal-rotar-{{ $prestamo->id_prestamo }}" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('prestamos.rotar', $prestamo->id_prestamo) }}" method="POST" class="modal-content">
                        @csrf
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title"><i class="ti ti-transfer icon me-1"></i> Rotar Expediente {{ $prestamo->paciente->num_expediente }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                Ubicación actual: <strong>{{ $prestamo->departamento_actual }}</strong> ({{ $prestamo->nombre_solicitante }})
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Nuevo Departamento / Servicio Destino</label>
                                <input type="text" name="departamento_destino" list="lista-areas" class="form-control text-uppercase" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label required">Nombre del Nuevo Receptor</label>
                                <input type="text" name="nombre_receptor" class="form-control text-uppercase" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-warning">Guardar Rotación</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Devolver al Archivo -->
            <div class="modal modal-blur fade" id="modal-devolver-{{ $prestamo->id_prestamo }}" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('prestamos.devolver', $prestamo->id_prestamo) }}" method="POST" class="modal-content">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title"><i class="ti ti-folder-check icon me-1"></i> Recibir Expediente {{ $prestamo->paciente->num_expediente }}</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Confirmas que la carpeta física de <strong>{{ $prestamo->paciente->nombre_completo }}</strong> regresa al archivo clínico desde <strong>{{ $prestamo->departamento_actual }}</strong>.</p>
                            @if ($prestamo->paciente->localizacion?->pasillo)
                                <div class="alert alert-success py-2">
                                    <i class="ti ti-archive icon me-1"></i> Guardar en:
                                    <strong>Pasillo {{ $prestamo->paciente->localizacion->pasillo }} · Estante {{ $prestamo->paciente->localizacion->estante }} · Caja {{ $prestamo->paciente->localizacion->caja_nivel }}</strong>
                                </div>
                            @endif
                            <div class="mb-0">
                                <label class="form-label">Notas de Recepción (Opcional)</label>
                                <input type="text" name="observaciones" class="form-control text-uppercase" placeholder="Ej. Completo, sin novedades">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-success">Confirmar Devolución</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal Bitácora / Historial -->
        <div class="modal modal-blur fade" id="modal-historial-{{ $prestamo->id_prestamo }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Bitácora del Préstamo — Exp. {{ $prestamo->paciente->num_expediente }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="steps steps-vertical">
                            <li class="step-item">
                                <div class="h4 m-0">Salida inicial desde Archivo Clínico</div>
                                <div class="text-muted">
                                    {{ $prestamo->fecha_salida->format('d/m/Y H:i') }} · Entregó: <strong>{{ $prestamo->usuarioEntrega?->nombres }}</strong>
                                </div>
                            </li>
                            @foreach ($prestamo->rotaciones->reverse() as $rot)
                                <li class="step-item">
                                    <div class="h4 m-0">Rotación hacia {{ $rot->departamento_destino }}</div>
                                    <div class="text-muted">
                                        {{ $rot->fecha_movimiento->format('d/m/Y H:i') }} · Recibió: <strong>{{ $rot->nombre_receptor }}</strong> (Registró: {{ $rot->usuarioRegistra?->nombres }})
                                    </div>
                                </li>
                            @endforeach
                            @if ($prestamo->fecha_devolucion_real)
                                <li class="step-item active">
                                    <div class="h4 m-0 text-success">Devuelto a Archivo Clínico</div>
                                    <div class="text-muted">
                                        {{ $prestamo->fecha_devolucion_real->format('d/m/Y H:i') }} · Recibió en archivo: <strong>{{ $prestamo->usuarioRecibe?->nombres }}</strong>
                                    </div>
                                </li>
                            @endif
                        </ul>
                        @if ($prestamo->observaciones)
                            <div class="alert alert-secondary mt-3 mb-0">
                                <strong>Observaciones:</strong> {{ $prestamo->observaciones }}
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @if (session('swal'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: '{{ session('swal.icon') }}',
                    title: '{{ session('swal.title') }}',
                    text: '{{ session('swal.text') }}',
                    timer: 3000,
                    showConfirmButton: false
                });
            });
        </script>
    @endif
@endsection
