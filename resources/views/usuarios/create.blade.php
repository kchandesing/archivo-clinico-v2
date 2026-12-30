@extends('tablar::page')

@section('title', 'Registrar Personal | Archivo Clínico')

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">
                        <a href="{{ route('usuarios.index') }}" class="text-secondary text-decoration-none">
                            <i class="ti ti-arrow-left icon"></i> Volver al listado
                        </a>
                    </div>
                    <h2 class="page-title">Registrar Nuevo Personal</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Cuerpo del formulario -->
    <div class="page-body">
        <div class="container-xl">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <form action="{{ route('usuarios.store') }}" method="POST" class="card" autocomplete="off">
                        @csrf
                        <div class="card-header">
                            <h3 class="card-title">Datos de la Cuenta de Acceso</h3>
                        </div>

                        <div class="card-body">
                            <div class="row g-3">
                                <!-- Nombres -->
                                <div class="col-md-4">
                                    <label class="form-label required">Nombre(s)</label>
                                    <input type="text" name="nombres" class="form-control text-uppercase @error('nombres') is-invalid @enderror"
                                           value="{{ old('nombres') }}" maxlength="50" required>
                                    @error('nombres')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Apellido Paterno -->
                                <div class="col-md-4">
                                    <label class="form-label required">Primer Apellido</label>
                                    <input type="text" name="apellido_paterno" class="form-control text-uppercase @error('apellido_paterno') is-invalid @enderror"
                                           value="{{ old('apellido_paterno') }}" maxlength="50" required>
                                    @error('apellido_paterno')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Apellido Materno -->
                                <div class="col-md-4">
                                    <label class="form-label">Segundo Apellido</label>
                                    <input type="text" name="apellido_materno" class="form-control text-uppercase @error('apellido_materno') is-invalid @enderror"
                                           value="{{ old('apellido_materno') }}" maxlength="50">
                                    @error('apellido_materno')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Correo Electrónico -->
                                <div class="col-md-7">
                                    <label class="form-label required">Correo Electrónico Institucional</label>
                                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email') }}" placeholder="usuario@hcpy.blog" maxlength="100" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Perfil / Rol -->
                                 @can('admin')
                                <div class="col-md-5">
                                    <label class="form-label required">Perfil / Rol de Acceso</label>
                                    <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                                        <option value="">Selecciona un perfil...</option>
                                        @foreach ($roles as $rol)
                                            <option value="{{ $rol->name }}" {{ old('role') == $rol->name ? 'selected' : '' }}>
                                                {{ $rol->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @endcan
                                 @can('gestionar')
                                <div class="col-md-5">
                                    <label class="form-label required">Perfil / Rol de Acceso</label>
                                    <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                                        <option value="">Selecciona un perfil...</option>
                                            <option value="Personal">
                                                Personal
                                            </option>
                                    </select>
                                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @endcan
                                

                                <!-- Contraseña -->
                                <div class="col-md-6">
                                    <label class="form-label required">Contraseña Temporal</label>
                                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                           placeholder="Mínimo 8 caracteres" required>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Confirmación -->
                                <div class="col-md-6">
                                    <label class="form-label required">Confirmar Contraseña</label>
                                    <input type="password" name="password_confirmation" class="form-control"
                                           placeholder="Repite la contraseña" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer text-end">
                            <a href="{{ route('usuarios.index') }}" class="btn btn-link">Cancelar</a>
                            <button type="submit" class="btn btn-primary ms-2">
                                <i class="ti ti-device-floppy icon"></i> Guardar Usuario
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
