@extends('tablar::page')

@section('content')
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Seguridad y Trazabilidad</div>
                    <h2 class="page-title">Bitácora de Auditoría del Sistema</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('auditoria.index') }}" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">Módulo / Tabla</label>
                            <select name="tabla" class="form-select">
                                <option value="">Todas</option>
                                <option value="pacientes" {{ request('tabla') === 'pacientes' ? 'selected' : '' }}>Pacientes</option>
                                <option value="direcciones_pacientes" {{ request('tabla') === 'direcciones_pacientes' ? 'selected' : '' }}>Direcciones</option>
                                <option value="localizacion_fisica" {{ request('tabla') === 'localizacion_fisica' ? 'selected' : '' }}>Ubicación Física</option>
                                <option value="prestamos_expedientes" {{ request('tabla') === 'prestamos_expedientes' ? 'selected' : '' }}>Préstamos</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Operación</label>
                            <select name="operacion" class="form-select">
                                <option value="">Todas</option>
                                <option value="INSERT" {{ request('operacion') === 'INSERT' ? 'selected' : '' }}>INSERT (Alta)</option>
                                <option value="UPDATE" {{ request('operacion') === 'UPDATE' ? 'selected' : '' }}>UPDATE (Edición)</option>
                                <option value="DELETE" {{ request('operacion') === 'DELETE' ? 'selected' : '' }}>DELETE (Baja)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Usuario Ejecutor</label>
                            <select name="usuario_id" class="form-select">
                                <option value="">Todos los usuarios</option>
                                @foreach ($usuarios as $u)
                                    <option value="{{ $u->id_usuario }}" {{ request('usuario_id') == $u->id_usuario ? 'selected' : '' }}>
                                        {{ $u->nombres }} {{ $u->apellido_paterno }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Desde</label>
                            <input type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Hasta</label>
                            <input type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
                        </div>
                        <div class="col-md-1 d-flex gap-1">
                            <button type="submit" class="btn btn-primary w-100" title="Filtrar">
                                <i class="ti ti-search"></i>
                            </button>
                            @if (request()->hasAny(['tabla', 'operacion', 'usuario_id', 'registro_id', 'fecha_desde', 'fecha_hasta']))
                                <a href="{{ route('auditoria.index') }}" class="btn btn-outline-secondary" title="Limpiar">
                                    <i class="ti ti-x"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla de Eventos -->
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter table-hover card-table">
                        <thead>
                            <tr>
                                <th>ID Log</th>
                                <th>Fecha y Hora</th>
                                <th>Usuario del Sistema</th>
                                <th>Operación</th>
                                <th>Tabla / Módulo</th>
                                <th>ID Registro</th>
                                <th class="text-end">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                @php
                                    $badgeColor = match ($log->operacion) {
                                        'INSERT' => 'bg-success-lt',
                                        'UPDATE' => 'bg-warning-lt',
                                        'DELETE' => 'bg-danger-lt',
                                        default  => 'bg-secondary-lt',
                                    };
                                    $etiquetaTabla = match ($log->nombre_tabla) {
                                        'pacientes'             => 'Pacientes',
                                        'direcciones_pacientes' => 'Direcciones',
                                        'localizacion_fisica'   => 'Ubicación Física',
                                        'prestamos_expedientes' => 'Préstamos',
                                        default                 => $log->nombre_tabla,
                                    };
                                @endphp
                                <tr>
                                    <td class="text-muted">#{{ $log->id_log }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $log->fecha_evento->format('d/m/Y H:i:s') }}</div>
                                        <div class="text-muted small">{{ $log->fecha_evento->diffForHumans() }}</div>
                                    </td>
                                    <td>
                                        @if ($log->usuarioEjecutor)
                                            <div class="fw-bold">{{ $log->usuarioEjecutor->nombres }} {{ $log->usuarioEjecutor->apellido_paterno }}</div>
                                            <div class="text-muted small">{{ $log->usuarioEjecutor->email }}</div>
                                        @else
                                            <span class="badge bg-secondary-lt">Sistema / BD ({{ $log->usuario_db }})</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $badgeColor }}">{{ $log->operacion }}</span></td>
                                    <td class="fw-bold">{{ $etiquetaTabla }}</td>
                                    <td><code>#{{ $log->id_registro_afectado }}</code></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" data-bs-target="#modal-log-{{ $log->id_log }}">
                                            <i class="ti ti-eye icon"></i> Inspeccionar
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No se encontraron registros de auditoría con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    {{ $logs->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Modales de Inspección de Cambios -->
    @foreach ($logs as $log)
        <div class="modal modal-blur fade" id="modal-log-{{ $log->id_log }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Detalle de Auditoría #{{ $log->id_log }} — {{ $log->operacion }} en {{ $log->nombre_tabla }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @if ($log->operacion === 'UPDATE')
                            @php $diferencias = $log->obtenerDiferencias(); @endphp
                            <h4 class="text-warning mb-2">Campos Modificados (Antes vs. Después)</h4>
                            @if (count($diferencias) > 0)
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Campo</th>
                                                <th>Valor Anterior</th>
                                                <th>Valor Nuevo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($diferencias as $campo => $vals)
                                                <tr>
                                                    <td class="fw-bold">{{ $campo }}</td>
                                                    <td class="text-danger">{{ is_array($vals['antes']) ? json_encode($vals['antes']) : ($vals['antes'] ?? 'NULL') }}</td>
                                                    <td class="text-success fw-bold">{{ is_array($vals['despues']) ? json_encode($vals['despues']) : ($vals['despues'] ?? 'NULL') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-muted">No hubo cambios de valores entre el estado anterior y el nuevo.</p>
                            @endif
                        @endif

                        <div class="row g-3">
                            @if ($log->datos_anteriores)
                                <div class="col-md-{{ $log->datos_nuevos ? '6' : '12' }}">
                                    <label class="form-label text-muted">Snapshot Anterior (JSONB)</label>
                                    <pre class="bg-dark text-white p-2 rounded small" style="max-height: 260px;">{{ json_encode($log->datos_anteriores, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                            @if ($log->datos_nuevos)
                                <div class="col-md-{{ $log->datos_anteriores ? '6' : '12' }}">
                                    <label class="form-label text-muted">Snapshot Nuevo (JSONB)</label>
                                    <pre class="bg-dark text-white p-2 rounded small" style="max-height: 260px;">{{ json_encode($log->datos_nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
