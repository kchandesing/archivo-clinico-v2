@extends('tablar::page')

@section('title', 'Gestión de Personal | Archivo Clínico')

@section('content')
    <!-- Encabezado de página estilo Tablar -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Administración y Control de Acceso</div>
                    <h2 class="page-title">Personal del Archivo Clínico</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <a href="{{ route('usuarios.create') }}" class="btn btn-primary d-none d-sm-inline-block">
                            <i class="ti ti-user-plus icon"></i>
                            Registrar Nuevo Personal
                        </a>
                        <a href="{{ route('usuarios.create') }}" class="btn btn-primary d-sm-none btn-icon" aria-label="Registrar Nuevo Personal">
                            <i class="ti ti-user-plus icon"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cuerpo de la página -->
    <div class="page-body">
        <div class="container-xl">

            <!-- Alertas de éxito o error -->
            @if (session('status'))
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        position: "top-end",
                        icon: 'success',
                        title: 'Operación Exitosa',
                        text: '{{ session('status') }}',
                        confirmButtonText: 'Cerrar',
                        timer: 4000,
                        timerProgressBar: true,
                        toast: true,
                        showConfirmButton: false
                    });
                });
            </script>
                <!-- <div class="alert alert-success alert-dismissible" role="alert">
                    <div class="d-flex">
                        <div><i class="ti ti-check icon alert-icon me-2"></i></div>
                        <div>{{ session('status') }}</div>
                    </div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div> -->
            @endif
            @if (session('swal'))
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: '{{ session('swal.icon') }}',
                            title: '{{ session('swal.title') }}',
                            text: '{{ session('swal.text') }}',
                            timer: 2500,
                            showConfirmButton: false
                        });
                    });
                </script>
            @endif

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
                <!-- <div class="alert alert-danger alert-dismissible" role="alert">
                    <div class="d-flex">
                        <div><i class="ti ti-alert-circle icon alert-icon me-2"></i></div>
                        <div>
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    </div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div> -->
            @endif

            <!-- Tabla de Usuarios -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Cuentas Registradas ({{ $usuarios->count() }})</h3>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter text-nowrap datatable">
                        <thead>
                            <tr>
                                <th>Nombre Completo</th>
                                <th>Correo Electrónico</th>
                                <th>Perfil / Rol</th>
                                <th>Estado</th>
                                <th>Fecha de Alta</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($usuarios as $usuario)
                                <tr>
                                    <td>
                                        <div class="d-flex py-1 align-items-center">
                                            <span class="avatar avatar-sm me-2 bg-purple-lt fw-bold">
                                                {{ mb_substr($usuario->nombres, 0, 1) }}{{ mb_substr($usuario->apellido_paterno, 0, 1) }}
                                            </span>
                                            <div class="flex-fill">
                                                <div class="font-weight-medium">
                                                    {{ $usuario->nombres }} {{ $usuario->apellido_paterno }} {{ $usuario->apellido_materno }}
                                                </div>
                                                @if ($usuario->id_usuario === Auth::id())
                                                    <div class="text-secondary small">Cuenta actual en sesión</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-secondary">{{ $usuario->email }}</td>
                                    <td>
                                        @php
                                            $rolNombre = $usuario->getRoleNames()->first() ?? 'Sin rol';
                                            $badgeColor = match($rolNombre) {
                                                'Administrador' => 'bg-purple-lt',
                                                'Responsable'   => 'bg-blue-lt',
                                                default         => 'bg-secondary-lt',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeColor }}">{{ $rolNombre }}</span>
                                    </td>
                                    <td>
                                        @if ($usuario->activo)
                                            <span class="badge bg-success-lt">
                                                <span class="status-dot status-dot-animated bg-success me-1"></span> Activo
                                            </span>
                                        @else
                                            <span class="badge bg-danger-lt">
                                                <span class="status-dot bg-danger me-1"></span> Bloqueado
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-secondary small">
                                        {{ $usuario->fecha_creacion?->format('d/m/Y H:i') ?? 'N/A' }}
                                    </td>
                                    <td class="text-end">
                                        @can('gestionar')
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-success" title="Editar datos"
                                                data-bs-toggle="modal" data-bs-target="#modal-usuario-edit-{{ $usuario->id_usuario }}">
                                                <i class="ti ti-edit"></i>
                                            </button>
                                        @endcan
                                        @can('admin')
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-warning" title="Restablecer contraseña"
                                                data-bs-toggle="modal" data-bs-target="#modal-usuario-password-{{ $usuario->id_usuario }}">
                                                <i class="ti ti-key"></i>
                                            </button>
                                            @if ($usuario->id_usuario !== Auth::id())
                                                <form action="{{ route('usuarios.toggle', $usuario->id_usuario) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    @if ($usuario->activo)
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="ti ti-lock icon"></i> Bloquear
                                                        </button>
                                                    @else
                                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                                            <i class="ti ti-lock-open icon"></i> Reactivar
                                                        </button>
                                                    @endif
                                                </form>
                                                
                                                <script>
                                                    document.addEventListener('DOMContentLoaded', function() {
                                                        const form = document.querySelector('form[action="{{ route('usuarios.toggle', $usuario->id_usuario) }}"]');
                                                        form.addEventListener('submit', function(event) {
                                                            event.preventDefault();
                                                            Swal.fire({
                                                                title: '{{ $usuario->activo ? '¿Está seguro de bloquear a este usuario?' : '¿Está seguro de reactivar a este usuario?' }}',
                                                                text: '{{ $usuario->activo ? 'El usuario no podrá acceder al sistema hasta que sea reactivado.' : 'El usuario podrá acceder nuevamente al sistema.' }}',
                                                                icon: 'warning',
                                                                showCancelButton: true,
                                                                confirmButtonColor: '{{ $usuario->activo ? '#d33' : '#3085d6' }}',
                                                                cancelButtonColor: '#6c757d',
                                                                confirmButtonText: '{{ $usuario->activo ? 'Sí, bloquear' : 'Sí, reactivar' }}',
                                                                cancelButtonText: 'Cancelar'
                                                            }).then((result) => {
                                                                if (result.isConfirmed) {
                                                                    form.submit();
                                                                }
                                                            });
                                                        });
                                                    });
                                                </script>
                                            @else
                                                <span class="text-muted small">—</span>
                                          @endif
                                        @else
                                            <span class="badge bg-secondary-lt">Solo lectura</span>
                                        @endcan

                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-4">
                                        No hay usuarios registrados en el sistema.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal para editar usuario -->
            @foreach ($usuarios as $usuario)
            <div class="modal modal-blur fade" id="modal-usuario-edit-{{ $usuario->id_usuario }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('usuarios.update', $usuario->id_usuario) }}" method="post">
                        @csrf
                        @method('PUT')
                        <div class="modal-header bg-success">
                            <h5 class="modal-title text-white">Editar Usuario</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label required">Nombre(s)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="ti ti-user"></i>
                                        </span>
                                        <input type="text" name="nombres" class="form-control text-uppercase 
                                        @if (session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario && $errors->has('nombres')) is-invalid @endif" 
                                        value="{{ session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario ? old('nombres',$usuario->nombres) : $usuario->nombres }}" 
                                        required>
                                    </div>
                                </div>
                                 <div class="col-md-6">
                                        <label class="form-label required">Apellido Paterno</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="ti ti-user"></i>
                                            </span>
                                            <input type="text" name="apellido_paterno" class="form-control text-uppercase 
                                            @if (session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario && $errors->has('apellido_paterno')) is-invalid @endif" 
                                            value="{{ session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario ? old('apellido_paterno',$usuario->apellido_paterno) : $usuario->apellido_paterno }}" 
                                            required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Apellido Materno</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="ti ti-user"></i>
                                            </span>
                                            <input type="text" name="apellido_materno" class="form-control text-uppercase 
                                            @if (session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario && $errors->has('apellido_materno')) is-invalid @endif" 
                                            value="{{ session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario ? old('apellido_materno',$usuario->apellido_materno) : $usuario->apellido_materno }}" 
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Correo Electrónico</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="ti ti-mail"></i>
                                            </span>
                                            <input type="email" name="email" class="form-control 
                                            @if (session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario && $errors->has('email')) is-invalid @endif" 
                                            value="{{ session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario ? old('email',$usuario->email) : $usuario->email }}" 
                                            required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Perfil / Rol</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="ti ti-shield"></i>
                                            </span>
                                            <select name="role" class="form-select" required>
                                                @foreach ($roles as $rol)
                                                    <option value="{{ $rol->name }}" {{ $usuario->hasRole($rol->name) ? 'selected' : '' }}>
                                                        {{ $rol->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                
                            @if (session('open_modal') === 'modal-usuario-edit-' . $usuario->id_usuario)
                                @error('nombres')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            @endif
                         </div>
                     </div>
                        <div class="modal-footer">
                            <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancelar</button>
                            @can('gestionar')
                                <button type="submit" class="btn btn-success">
                                    <i class="ti ti-check"></i> Actualizar
                                </button>
                            @endcan
                        </div>
                    </form>
                </div>
            </div>


            <!-- Modal para cambiar contraseña -->
            <div class="modal modal-blur fade" id="modal-usuario-password-{{ $usuario->id_usuario }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('usuarios.password', $usuario->id_usuario) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title text-white">Cambiar Contraseña</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <p>¿Está seguro de cambiar la contraseña del usuario <strong>{{ $usuario->nombres }} {{ $usuario->apellido_paterno }}</strong>?</p>
                                    <p>La nueva contraseña será establecida</p>   
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label required">Nueva Contraseña</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="ti ti-lock"></i>
                                        </span>
                                        <input type="password" name="password" class="form-control 
                                        @if (session('open_modal') === 'modal-usuario-password-' . $usuario->id_usuario && $errors->has('password')) is-invalid @endif" 
                                        required>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label required">Confirmar Nueva Contraseña</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="ti ti-lock"></i>
                                        </span>
                                        <input type="password" name="password_confirmation" class="form-control 
                                        @if (session('open_modal') === 'modal-usuario-password-' . $usuario->id_usuario && $errors->has('password_confirmation')) is-invalid @endif" 
                                        required>
                                    </div>
                                </div>
                            </div>

                            @if (session('open_modal') === 'modal-usuario-password-' . $usuario->id_usuario)
                                @error('password')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                @error('password_confirmation')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            @endif


                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancelar</button>
                            @can('admin')
                                <button type="submit" class="btn btn-warning">
                                    <i class="ti ti-key"></i> Cambiar Contraseña
                                </button>
                            @endcan
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
        </div>
    </div>
@endsection
