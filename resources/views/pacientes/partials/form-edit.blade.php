@props(['catalogos', 'paciente' => null, 'modalId'])

@php
    $isOpen = session('open_modal') === $modalId;
    $val = function ($field, $default = '') use ($paciente, $isOpen) {
        if ($isOpen) {
            return old($field, $default);
        }
        return $paciente ? ($paciente->{$field} ?? $default) : $default;
    };
    $dirVal = function ($field, $default = '') use ($paciente, $isOpen) {
        if ($isOpen) {
            return old($field, $default);
        }
        return $paciente?->direccion ? ($paciente->direccion->{$field} ?? $default) : $default;
    };
    $locVal = function ($field, $default = '') use ($paciente, $isOpen) {
        if ($isOpen) {
            return old($field, $default);
        }
        return $paciente?->localizacion ? ($paciente->localizacion->{$field} ?? $default) : $default;
    };

    $esProv = (bool) $val('es_provisional', false);
    $tipoProv = $val('tipo_provisional_id', '');
    $estadoActual = $dirVal('estado', '');
    $municipioActual = $dirVal('municipio', '');
@endphp

<!-- Sección 1: Identificación -->
<h4 class="text-primary border-bottom pb-1 mb-3">1. Identificación y Tipo de Expediente</h4>
<div class="row g-3 mb-4">
    <div class="col-md-3 d-flex align-items-end">
        <label class="form-check form-switch">
            <input class="form-check-input js-es-provisional" type="checkbox" name="es_provisional" value="1"
                {{ old('es_provisional', $paciente->es_provisional ?? false) ? 'checked' : '' }}>
            <span class="form-check-label fw-bold">Expediente Provisional</span>
        </label>
    </div>

    <div class="col-md-4 js-div-tipo-provisional" style="display: none;">
        <label class="form-label required">Tipo Provisional</label>
        <select name="tipo_provisional_id" class="form-select js-tipo-provisional">
            <option value="">Seleccione...</option>
            <option value="1" {{ old('tipo_provisional_id', $paciente->tipo_provisional_id ?? '') == 1 ? 'selected' : '' }}>
                1 - Recién Nacido (Hijo de madre)
            </option>
            <option value="2" {{ old('tipo_provisional_id', $paciente->tipo_provisional_id ?? '') == 2 ? 'selected' : '' }}>
                2 - Transitorio / Desconocido
            </option>
        </select>
    </div>

    <div class="col-md-5 js-div-madre" style="display: none;">
        <label class="form-label required">CURP o Expediente de la Madre</label>
        <input type="text" name="expediente_o_curp_madre" class="form-control text-uppercase js-input-madre"
            maxlength="25" placeholder="Ej. 00001 o CURP de 18 caracteres"
            value="{{ old('expediente_o_curp_madre', $paciente->madre?->num_expediente ?? '') }}">
    </div>

    <div class="col-md-4 js-div-expediente">
        <label class="form-label required">No. Expediente</label>
        <input type="text" name="num_expediente" class="form-control text-uppercase js-input-expediente"
            value="{{ old('num_expediente', $paciente->num_expediente ?? request('num_expediente')) }}">
    </div>

    <div class="col-md-5 js-div-curp">
        <label class="form-label required">CURP</label>
        <input type="text" name="curp" class="form-control text-uppercase js-input-curp" maxlength="18"
            value="{{ old('curp', $paciente->curp ?? request('curp')) }}">
    </div>
</div>

<!-- Sección 2: Datos Personales -->
<h4 class="text-primary border-bottom pb-1 mb-3">2. Datos Personales y Afiliación</h4>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label required">Nombre(s)</label>
        <input type="text" name="nombres" class="form-control text-uppercase" value="{{ $val('nombres') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Primer Apellido</label>
        <input type="text" name="apellido_paterno" class="form-control text-uppercase"
            value="{{ $val('apellido_paterno') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Segundo Apellido</label>
        <input type="text" name="apellido_materno" class="form-control text-uppercase"
            value="{{ $val('apellido_materno') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label required">Fecha Nacimiento</label>
        <input type="date" name="fecha_nacimiento" class="form-control js-fecha-nacimiento"
            value="{{ substr((string) $val('fecha_nacimiento'), 0, 10) }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label required">Edad</label>
        <input type="number" name="edad" class="form-control js-edad" min="0" value="{{ $val('edad') }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label required">Unidad Edad</label>
        <select name="clave_edad_id" class="form-select js-clave-edad text-uppercase " required>
            <option value="3" {{ $val('clave_edad_id', 3) == 3 ? 'selected' : '' }}>Años</option>
            <option value="2" {{ $val('clave_edad_id') == 2 ? 'selected' : '' }}>Meses</option>
            <option value="4" {{ $val('clave_edad_id') == 4 ? 'selected' : '' }}>Días</option>
            <option value="1" {{ $val('clave_edad_id') == 1 ? 'selected' : '' }}>Horas</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label required">Sexo</label>
        <input type="hidden" name="sexo_nombre" class="js-sync-target" value="{{ $val('sexo_nombre') }}">
        <select name="sexo_id" class="form-select js-sync-select text-uppercase" required>
            <option value="">Seleccione...</option>
            @foreach ($catalogos['sexos'] as $sexo)
                @php $sId = $sexo['id'] ?? $sexo['clave'] ?? ''; @endphp
                <option value="{{ $sId }}" {{ $val('sexo_id') == $sId ? 'selected' : '' }}>{{ $sexo['nombre'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label required">Entidad Nacimiento</label>
        <input type="hidden" name="entidad_nacimiento" class="js-sync-target" value="{{ $val('entidad_nacimiento', 'Yucatán') }}">
        <select name="entidad_nacimiento_id" class="form-select js-sync-select text-uppercase" required>
            <option value="">Seleccione...</option>
            @foreach ($catalogos['estados'] as $index => $edo)
                @php
                    $idEdo = $index + 1;
                    $selected = $paciente || $isOpen
                        ? ($val('entidad_nacimiento_id') == $idEdo)
                        : ($edo === 'Yucatán');
                @endphp
                <option value="{{ $idEdo }}" {{ $selected ? 'selected' : '' }}>{{ $edo }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label required">Migrante</label>
        <select name="es_migrante_retornado_id" class="form-select text-uppercase" required>
            <option value="2" {{ $val('es_migrante_retornado_id', 2) == 2 ? 'selected' : '' }}>No</option>
            <option value="1" {{ $val('es_migrante_retornado_id') == 1 ? 'selected' : '' }}>Sí</option>
            <option value="9" {{ $val('es_migrante_retornado_id') == 9 ? 'selected' : '' }}>Se ignora</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Afiliación</label>
        <input type="hidden" name="afiliacion_nombre" class="js-sync-target" value="{{ $val('afiliacion_nombre') }}">
        <select name="afiliacion_id" class="form-select js-sync-select text-uppercase" required>
            <option value="">Seleccione...</option>
            @foreach ($catalogos['afiliaciones'] as $af)
                @php $afId = $af['id'] ?? $af['clave'] ?? ''; @endphp
                <option value="{{ $afId }}" {{ $val('afiliacion_id') == $afId ? 'selected' : '' }}>{{ $af['nombre'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">No. Afiliación / Póliza</label>
        <input type="text" name="num_afiliacion" class="form-control text-uppercase" value="{{ $val('num_afiliacion') }}">
    </div>
    <div class="col-md-2">
        <label class="form-label">Grupo Sanguíneo</label>
        <select name="grupo_sanguineo" class="form-select text-uppercase">
            @foreach (['SE IGNORA', 'O +', 'O -', 'A +', 'A -', 'B +', 'B -', 'AB +', 'AB -'] as $gs)
                <option value="{{ $gs }}" {{ $val('grupo_sanguineo', 'SE IGNORA') === $gs ? 'selected' : '' }}>{{ $gs }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Alergias</label>
        <input type="text" name="alergias" class="form-control text-uppercase" placeholder="NEGADAS" value="{{ $val('alergias') }}">
    </div>
</div>

<!-- Sección 3: Domicilio -->
<h4 class="text-primary border-bottom pb-1 mb-3">3. Domicilio de Residencia</h4>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label required">Estado</label>
        <select name="estado" class="form-select js-estado text-uppercase" required>
            <option value="">Seleccione estado...</option>
            @foreach ($catalogos['estados'] as $edo)
                <option value="{{ $edo }}" {{ mb_strtoupper($estadoActual, 'UTF-8') === mb_strtoupper($edo, 'UTF-8') ? 'selected' : '' }}>
                    {{ $edo }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Municipio</label>
        <select name="municipio" class="form-select js-municipio text-uppercase" data-selected="{{ $municipioActual }}" required>
            <option value="">Seleccione estado primero...</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Localidad</label>
        <input type="text" name="localidad" class="form-control text-uppercase" placeholder="Ej. PETO"
            value="{{ $dirVal('localidad') }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label required">Tipo Vialidad</label>
        <input type="hidden" name="tipo_vialidad_nombre" class="js-sync-target" value="{{ $dirVal('tipo_vialidad_nombre', 'CALLE') }}">
        <select name="tipo_vialidad_id" class="form-select js-sync-select text-uppercase" required>
            @foreach ($catalogos['tipos_vialidad'] as $tv)
                @php $tvId = $tv['id'] ?? $tv['clave'] ?? 5; @endphp
                <option value="{{ $tvId }}" {{ $dirVal('tipo_vialidad_id', 5) == $tvId ? 'selected' : '' }}>{{ $tv['nombre'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5">
        <label class="form-label required">Nombre de Vialidad (Calle)</label>
        <input type="text" name="nombre_vialidad" class="form-control text-uppercase" value="{{ $dirVal('nombre_vialidad') }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">No. Exterior</label>
        <input type="text" name="numero_exterior" class="form-control text-uppercase" placeholder="S/N" value="{{ $dirVal('numero_exterior') }}">
    </div>
    <div class="col-md-2">
        <label class="form-label">C.P.</label>
        <input type="text" name="codigo_postal" class="form-control" maxlength="5" value="{{ $dirVal('codigo_postal') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label required">Tipo Asentamiento</label>
        <input type="hidden" name="tipo_asentamiento_nombre" class="js-sync-target" value="{{ $dirVal('tipo_asentamiento_nombre', 'COLONIA') }}">
        <select name="tipo_asentamiento_id" class="form-select js-sync-select text-uppercase" required>
            @foreach ($catalogos['tipos_asentamiento'] as $ta)
                @php $taId = $ta['id'] ?? $ta['clave'] ?? 1; @endphp
                <option value="{{ $taId }}" {{ $dirVal('tipo_asentamiento_id', 1) == $taId ? 'selected' : '' }}>{{ $ta['descripcion'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label required">Colonia / Asentamiento</label>
        <input type="text" name="nombre_asentamiento" class="form-control text-uppercase" value="{{ $dirVal('nombre_asentamiento') }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Teléfono de Contacto</label>
        <input type="text" name="telefono" class="form-control" maxlength="15" value="{{ $dirVal('telefono') }}">
    </div>
</div>

<!-- Sección 4: Localización Física -->
<h4 class="text-primary border-bottom pb-1 mb-3">4. Ubicación Física en Archivo</h4>
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Pasillo / Anaquel</label>
        <input type="text" name="pasillo" class="form-control text-uppercase" placeholder="Ej. A-1" value="{{ $locVal('pasillo') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Estante / Entrepaño</label>
        <input type="text" name="estante" class="form-control text-uppercase" placeholder="Ej. E-04" value="{{ $locVal('estante') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Caja / Nivel</label>
        <input type="text" name="caja_nivel" class="form-control text-uppercase" placeholder="Ej. C-12" value="{{ $locVal('caja_nivel') }}">
    </div>
</div>
