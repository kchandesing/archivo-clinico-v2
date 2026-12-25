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
                    <a class="btn btn-outline-primary" data-bs-toggle="modal" href="#modal-paciente-nuevo" role="button">
                        <i class="ti ti-user-plus icon"></i> Agregar Paciente
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">
            @if ($errors->any())
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de Validación',
                            html: `
                                <ul class="text-start">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            `,
                            confirmButtonText: 'Cerrar'
                        });
                    });
                </script>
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
                            <tr style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#modal-paciente-ver-{{ $paciente->id_paciente }}">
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
                                    {{ $paciente->clave_edad_id == 1 ? 'HRS' : ($paciente->clave_edad_id == 4 ? 'DÍAS' : ($paciente->clave_edad_id == 2 ? 'MESES' : 'AÑOS')) }}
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
                                <td class="text-end" onclick="event.stopPropagation()">
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal" data-bs-target="#modal-paciente-edit-{{ $paciente->id_paciente }}">
                                        <i class="ti ti-edit icon"></i> Editar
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
<!-- MODALES VER PACIENTE (Solo lectura, uno por fila) -->
@foreach ($pacientes as $paciente)
    <div class="modal modal-blur fade" id="modal-paciente-ver-{{ $paciente->id_paciente }}" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h5 class="modal-title text-white">
                        <i class="ti ti-eye icon me-1"></i> Expediente Clínico: {{ $paciente->num_expediente }} 
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
                </div>
                <div class="modal-body">
                    @include('pacientes.partials.form-view', [
                        'paciente' => $paciente,
                    ])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL CREAR PACIENTE -->
<div class="modal modal-blur fade" id="modal-paciente-nuevo" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" action="{{ route('pacientes.store') }}" method="POST">
            @csrf
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white"><i class="ti ti-user-plus icon me-1"></i> Registro de Expediente Clínico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
            </div>
            <div class="modal-body">
                @if (session('open_modal') === 'modal-paciente-nuevo' && $errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @include('pacientes.partials.form-new', [
                    'catalogos' => $catalogos,
                    'modalId'   => 'modal-paciente-nuevo',
                ])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="ti ti-plus icon"></i> Crear Expediente</button>
            </div>
        </form>
    </div>
</div>

<!-- MODALES EDITAR PACIENTE (Uno por fila, igual que Roles) -->
@foreach ($pacientes as $paciente)
    @php $editModalId = 'modal-paciente-edit-' . $paciente->id_paciente; @endphp
    <div class="modal modal-blur fade js-modal-paciente-edit" id="{{ $editModalId }}" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" action="{{ route('pacientes.update', $paciente->id_paciente) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white">
                        <i class="ti ti-edit icon me-1"></i> Editar Expediente: {{ $paciente->num_expediente }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
                </div>
                <div class="modal-body">
                    @if (session('open_modal') === $editModalId && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @include('pacientes.partials.form-edit', [
                        'catalogos' => $catalogos,
                        'paciente'  => $paciente,
                        'modalId'   => $editModalId,
                    ])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="ti ti-check icon"></i> Actualizar</button>
                </div>
            </form>
        </div>
    </div>
@endforeach


    <script>
        
        window.PacienteConfig = {
            baseUrl: "{{ url('/pacientes') }}",
            storeUrl: "{{ route('pacientes.store') }}",
            
        };
    </script>
@endsection
@push('js')
<script>
    const BASE_PACIENTES_URL = "{{ url('/pacientes') }}";

    async function cargarMunicipiosEnModal(modal) {
        const selectEstado = modal.querySelector('.js-estado');
        const selectMun = modal.querySelector('.js-municipio');
        if (!selectEstado || !selectMun) return;

        const estado = selectEstado.value;
        const munGuardado = selectMun.dataset.selected || '';

        if (!estado) {
            selectMun.innerHTML = '<option value="">Seleccione estado primero...</option>';
            return;
        }

        selectMun.innerHTML = '<option value="">Cargando...</option>';
        const res = await fetch(`${BASE_PACIENTES_URL}/municipios/${encodeURIComponent(estado)}`);
        const municipios = await res.json();

        selectMun.innerHTML = '<option value="">Seleccione municipio...</option>' +
            municipios.map(m => `<option value="${m}">${m}</option>`).join('');

        if (munGuardado) {
            const match = Array.from(selectMun.options).find(
                opt => opt.value.toUpperCase() === munGuardado.toUpperCase()
            );
            if (match) selectMun.value = match.value;
            selectMun.dataset.selected = ''; // limpiar para futuros cambios manuales
        }
    }

    function actualizarCamposProvisional(modal) {
        const chkProvisional = modal.querySelector('.js-es-provisional');
        const selectTipo     = modal.querySelector('.js-tipo-provisional');
        if (!chkProvisional) return;

        const esProv = chkProvisional.checked;
        const esRecienNacido = esProv && selectTipo && selectTipo.value === '1';

        const divTipo  = modal.querySelector('.js-div-tipo-provisional');
        const divMadre = modal.querySelector('.js-div-madre');
        const divExp   = modal.querySelector('.js-div-expediente');
        const divCurp  = modal.querySelector('.js-div-curp');

        const inputMadre = modal.querySelector('.js-input-madre');
        const inputExp   = modal.querySelector('.js-input-expediente');
        const inputCurp  = modal.querySelector('.js-input-curp');

        if (divTipo)  divTipo.style.display  = esProv ? 'block' : 'none';
        if (divMadre) divMadre.style.display = esRecienNacido ? 'block' : 'none';
        if (divExp)   divExp.style.display   = esProv ? 'none' : 'block';
        if (divCurp)  divCurp.style.display  = esProv ? 'none' : 'block';

        if (inputMadre) inputMadre.required = esRecienNacido;
        if (inputExp)   inputExp.required   = !esProv;
        if (inputCurp)  inputCurp.required  = !esProv;

        if (!esProv && selectTipo) selectTipo.value = '';
        if (!esRecienNacido && inputMadre) inputMadre.value = '';
        if (esProv && inputCurp) inputCurp.value = '';
    }

    function openModal(modalId) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.add('show');
        modal.style.display = 'block';
        modal.setAttribute('aria-modal', 'true');
        modal.removeAttribute('aria-hidden');

        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
        document.body.classList.add('modal-open');

        cargarMunicipiosEnModal(modal);
        actualizarCamposProvisional(modal);

        function closeModal() {
            modal.classList.remove('show');
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            modal.removeAttribute('aria-modal');
            backdrop.remove();
            document.body.classList.remove('modal-open');
        }
        modal.querySelectorAll('[data-bs-dismiss="modal"]').forEach(el => el.addEventListener('click', closeModal));
        backdrop.addEventListener('click', closeModal);
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Delegación de eventos para todos los modales (crear y editar)
        document.addEventListener('change', function (e) {
            const modal = e.target.closest('.modal');
            if (!modal) return;

            // 1. Cambio de estado -> cargar municipios
            if (e.target.classList.contains('js-estado')) {
                cargarMunicipiosEnModal(modal);
            }

            // 2. Sincronizar texto de selects hacia input hidden hermano
            if (e.target.classList.contains('js-sync-select')) {
                const hidden = e.target.parentElement.querySelector('.js-sync-target');
                if (hidden) hidden.value = e.target.options[e.target.selectedIndex]?.text ?? '';
            }

            // 3. Toggle expediente provisional (Tipo 1 Recién Nacido / Tipo 2 Transitorio)
            if (e.target.classList.contains('js-es-provisional') || e.target.classList.contains('js-tipo-provisional')) {
                actualizarCamposProvisional(modal);
            }

            // 4. Calcular edad
            if (e.target.classList.contains('js-fecha-nacimiento') && e.target.value) {
                const hoy = new Date();
                const nac = new Date(e.target.value);
                let edad = hoy.getFullYear() - nac.getFullYear();
                const m = hoy.getMonth() - nac.getMonth();
                if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
                modal.querySelector('.js-edad').value = Math.max(0, edad);
                modal.querySelector('.js-clave-edad').value = 3;
            }
        });

        // Cargar municipios y estado provisional cuando Bootstrap abre un modal de edición
        document.querySelectorAll('.js-modal-paciente-edit').forEach(modal => {
            modal.addEventListener('show.bs.modal', function () {
                cargarMunicipiosEnModal(modal);
                actualizarCamposProvisional(modal);
            });
        });

        // Inicializar estado provisional al cargar la página
        document.querySelectorAll('.modal').forEach(modal => actualizarCamposProvisional(modal));

        @if (session('open_modal'))
            openModal('{{ session('open_modal') }}');
        @endif
    });
</script>
@endpush

