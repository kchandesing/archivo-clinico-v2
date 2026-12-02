@extends('tablar::auth.layout')

@section('title', 'Archivo Clínico 2.0 | Inicialización del Entorno')

@section('content')
<div class="container container-normal py-4" style="max-width: 680px;">
    
    <div class="text-center mb-4">
        <span class="badge bg-purple-lt mb-2">Hospital Comunitario de Peto, Yucatán</span>
        <h2 class="h2 fw-bold m-0">Archivo Clínico 2.0</h2>
        <p class="text-secondary small">Asistente de inicialización del entorno</p>
    </div>

    <div class="card card-md shadow-sm">
        <div class="card-status-top bg-purple"></div>

        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible mb-4" role="alert">
                    <div class="d-flex">
                        <div><i class="ti ti-alert-circle icon alert-icon me-2"></i></div>
                        <div>
                            <h4 class="alert-title">Fallo en la instalación</h4>
                            <ul class="mb-0 ps-3 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div>
            @endif

            <form action="{{ route('install.store') }}" method="POST" id="installerForm" autocomplete="off">
                @csrf

                <!-- SECCIÓN 1: SEGURIDAD DEL SOFTWARE -->
                <div class="hr-text hr-text-left text-purple fw-bold mt-0 mb-3">1. Seguridad del Sistema</div>
                
                <div class="mb-3">
                    <label for="master_key" class="form-label required">Llave Maestra (Master Key)</label>
                    <div class="input-group input-group-flat">
                        <input type="password" 
                               class="form-control text-uppercase @error('master_key') is-invalid @enderror" 
                               id="master_key" 
                               name="master_key" 
                               value="{{ old('master_key', $provisionalKey ?? '') }}" 
                               placeholder="Define o conserva la llave de instalación" 
                               required>
                        <span class="input-group-text">
                            <a href="#" class="link-secondary" id="toggleMasterKeyBtn" title="Mostrar/Ocultar llave">
                                <i class="ti ti-eye" id="eyeIcon"></i>
                            </a>
                        </span>
                    </div>
                    @error('master_key')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <small class="form-hint">Hemos sugerido una clave segura. Puedes conservar esa o escribir una propia; se guardará encriptada.</small>
                </div>

                <!-- SECCIÓN 2: INFRAESTRUCTURA DE BASE DE DATOS -->
                <div class="hr-text hr-text-left text-purple fw-bold mt-4 mb-3">2. Configuración de Base de Datos</div>
                
                <div class="row g-3">
                    <div class="col-8">
                        <label for="db_host" class="form-label required">Host Servidor</label>
                        <input type="text" class="form-control @error('db_host') is-invalid @enderror" id="db_host" name="db_host" value="{{ old('db_host', env('DB_HOST', 'localhost')) }}" placeholder="ej: localhost, 127.0.0.1, IP" required>
                        @error('db_host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-4">
                        <label for="db_port" class="form-label required">Puerto</label>
                        <input type="text" class="form-control @error('db_port') is-invalid @enderror" id="db_port" name="db_port" value="{{ old('db_port', env('DB_PORT', '5433')) }}" placeholder="Ej: 5433, 5432" required>
                        @error('db_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="db_username" class="form-label required">Usuario Master DB</label>
                        <input type="text" class="form-control @error('db_username') is-invalid @enderror" id="db_username" name="db_username" value="{{ old('db_username', env('DB_USERNAME', 'postgres')) }}" placeholder="Ej: Postgres, root, admin..." required>
                        @error('db_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="db_password" class="form-label required">Contraseña DB</label>
                        <input type="password" class="form-control @error('db_password') is-invalid @enderror" id="db_password" name="db_password" value="{{ old('db_password', env('DB_PASSWORD', '')) }}" placeholder="Postgres" required>
                        @error('db_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="database_name" class="form-label required">Nombre de la Base de Datos a Crear</label>
                        <input type="text" class="form-control @error('database_name') is-invalid @enderror" 
                               id="database_name" 
                               name="database_name" 
                               value="{{ old('database_name', '') }}" 
                               placeholder="ej: DB01_SITE_V1" 
                               required>
                        <small class="form-hint">El asistente creará este espacio en PostgreSQL e inyectará las tablas, triggers e índices trigram.</small>
                        @error('database_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- SECCIÓN 3: CREDENCIALES DEL PRIMER ADMINISTRADOR -->
                <div class="hr-text hr-text-left text-purple fw-bold mt-4 mb-3">3. Primer Administrador</div>

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="admin_nombres" class="form-label required">Nombre(s)</label>
                        <input type="text" class="form-control @error('admin_nombres') is-invalid @enderror" id="admin_nombres" name="admin_nombres" value="{{ old('admin_nombres') }}" required maxlength="50">
                        @error('admin_nombres') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="admin_paterno" class="form-label required">Primer Apellido</label>
                        <input type="text" class="form-control @error('admin_paterno') is-invalid @enderror" id="admin_paterno" name="admin_paterno" value="{{ old('admin_paterno') }}" required maxlength="50">
                        @error('admin_paterno') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="admin_materno" class="form-label">Segundo Apellido</label>
                        <input type="text" class="form-control @error('admin_materno') is-invalid @enderror" id="admin_materno" name="admin_materno" value="{{ old('admin_materno') }}" maxlength="50">
                        @error('admin_materno') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="admin_email" class="form-label required">Correo Electrónico</label>
                        <input type="email" class="form-control @error('admin_email') is-invalid @enderror" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" placeholder="random@random.com o usuario" required>
                        @error('admin_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="admin_password" class="form-label required">Contraseña</label>
                        <input type="password" class="form-control @error('admin_password') is-invalid @enderror" id="admin_password" name="admin_password" placeholder="Mínimo 8 caracteres" required>
                        @error('admin_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="admin_password_confirmation" class="form-label required">Confirmar Contraseña</label>
                        <input type="password" class="form-control" id="admin_password_confirmation" name="admin_password_confirmation" placeholder="Repite la contraseña" required>
                    </div>
                </div>

                <!-- Botón de Envío -->
                <div class="form-footer mt-4">
                    <button type="submit" class="btn btn-purple w-100" id="btnSubmit">
                        <i class="ti ti-database-plus me-2"></i>Inicializar Base de Datos y Continuar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Carga del archivo JavaScript separado -->
<script src="{{ asset('js/install.js') }}"></script>
@endsection
