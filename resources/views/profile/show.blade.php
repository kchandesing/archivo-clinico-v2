@extends('tablar::page')

@section('title', __('Profile'))

@section('content')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">{{ __('Profile') }}</h2>
                <div class="text-secondary mt-1">
                    {{ __('Update your personal details.') }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl">
        @if (session('status') === 'profile-updated')
            <div class="alert alert-success" role="alert">
                {{ __('Profile updated.') }}
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" autocomplete="off">
                    @csrf
                    @method('PATCH')

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label required" for="nombres">Nombre(s)</label>
                            <input type="text" class="form-control text-uppercase @error('nombres') is-invalid @enderror"
                                id="nombres" name="nombres" value="{{ old('nombres', $user->nombres) }}" required autofocus>
                            @error('nombres')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label required" for="apellido_paterno">Primer Apellido</label>
                            <input type="text" class="form-control text-uppercase @error('apellido_paterno') is-invalid @enderror"
                                id="apellido_paterno" name="apellido_paterno" value="{{ old('apellido_paterno', $user->apellido_paterno) }}" required>
                            @error('apellido_paterno')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="apellido_materno">Segundo Apellido</label>
                            <input type="text" class="form-control text-uppercase @error('apellido_materno') is-invalid @enderror"
                                id="apellido_materno" name="apellido_materno" value="{{ old('apellido_materno', $user->apellido_materno) }}">
                            @error('apellido_materno')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">{{ __('Email') }}</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            value="{{ $user->email }}"
                            readonly>
                        <small class="form-hint">{{ __('Email is managed by the auth system and cannot be changed here.') }}</small>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
