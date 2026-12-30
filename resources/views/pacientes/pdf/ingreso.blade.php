<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Hoja Frontal - {{ $paciente->num_expediente }}</title>
    <style>
        @page { margin: 12mm 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 18px; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        .titulo { text-align: center; font-weight: bold; font-size: 22px; margin: 12px 0 12px; letter-spacing: 0.5px; }
        .bloque { margin-bottom: 10px; }
        .bloque td { border: 1px solid #000; padding: 5px 8px; }
        .bold { font-weight: bold; }
        .center { text-align: center; }
        .subrayado { border-bottom: 1px solid #000; display: inline-block; width: 65px; text-align: center; font-weight: bold; }
    </style>
</head>
<body>
@php
    $fechaNac = $paciente->fecha_nacimiento ? \Carbon\Carbon::parse($paciente->fecha_nacimiento) : null;
    $unidadEdad = $paciente->clave_edad_id == 1 ? 'HRS/DÍAS' : ($paciente->clave_edad_id == 2 ? 'MESES' : 'AÑOS');
@endphp

<table>
    <tr>
        <td style="width: 55%;">
            @if (file_exists(public_path('images/logos/yucatan_hcp.png')))
                <img src="{{ public_path('images/logos/yucatan_hcp.png') }}" style="height: 56px;">
            @endif
        </td>
        <td style="width: 45%; text-align: right;">
            @if (file_exists(public_path('images/logos/SALUD_Logo.png')))
            <img src="{{ public_path('images/logos/SALUD_Logo.png') }}" style="height: 46px;">
            @endif
            @if (file_exists(public_path('images/logos/salud_federal.png')))
                <img src="{{ public_path('images/logos/salud_federal.png') }}" style="height: 56px;">
            @endif
        </td>
    </tr>
</table>

<div class="titulo">
    HOSPITAL COMUNITARIO DE PETO<br>
    <span style="display: inline-block; margin-top: 6px;">HOJA FRONTAL</span>
</div>

<!-- Bloque 1: Nombre, Edad y Sexo -->
<table class="bloque">
    <tr>
        <td style="width: 18%;">NOMBRE:</td>
        <td class="bold" colspan="3">{{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }} {{ $paciente->nombres }}</td>
    </tr>
    <tr>
        <td style="width: 18%;">EDAD:</td>
        @php $unidadEdad = match ((int) $paciente->clave_edad_id) {
            1 => $paciente->edad == 1 ? 'HORA' : 'HORAS',
            2 => $paciente->edad == 1 ? 'MES' : 'MESES',
            4 => $paciente->edad == 1 ? 'DÍA' : 'DÍAS',
            default => $paciente->edad == 1 ? 'AÑO' : 'AÑOS',
        }; @endphp
        <td class="bold" style="width: 24%;">{{ $paciente->edad }} {{ $unidadEdad }}</td>
        <td style="width: 14%;">SEXO</td>
        <td class="bold" style="width: 44%;">{{ $paciente->sexo_nombre }}</td>
    </tr>
</table>

<!-- Bloque 2: Fecha de Nacimiento con líneas subrayadas -->
<table class="bloque">
    <tr>
        <td style="width: 34%; vertical-align: top; padding-top: 8px;">FECHA DE NACIMIENTO</td>
        <td style="width: 66%; padding: 8px 10px;">
            <table style="width: 100%; border: none;">
                <tr>
                    <td style="border: none; text-align: center; padding: 0;">
                        <span class="subrayado">{{ $fechaNac?->format('d') ?? '' }}</span><br>
                        <strong style="font-size: 14px;">DIA</strong>
                    </td>
                    <td style="border: none; text-align: center; padding: 0;">
                        <span class="subrayado">{{ $fechaNac?->format('m') ?? '' }}</span><br>
                        <strong style="font-size: 14px;">MES</strong>
                    </td>
                    <td style="border: none; text-align: center; padding: 0;">
                        <span class="subrayado">{{ $fechaNac?->format('Y') ?? '' }}</span><br>
                        <strong style="font-size: 14px;">AÑO</strong>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<!-- Bloque 3: No. de Expediente -->
<table class="bloque">
    <tr>
        <td style="width: 34%;">Nº DE EXPEDIENTE</td>
        <td class="bold" style="width: 66%;">{{ $paciente->num_expediente }}</td>
    </tr>
    <tr>
        <td style="height: 16px;"></td>
        <td></td>
    </tr>
</table>

<!-- Bloque 4: Afiliación y CURP -->
<table class="bloque">
    <tr>
        <td style="width: 34%;">Nº DE AFILIACIÓN / PÓLIZA</td>
        <td class="bold" style="width: 66%;">{{ $paciente->afiliacion_nombre }} {{ $paciente->num_afiliacion }}</td>
    </tr>
    <tr>
        <td>CURP</td>
        <td class="bold">{{ $paciente->curp ?? 'PROVISIONAL' }}</td>
    </tr>
    <tr>
        <td style="height: 16px;"></td>
        <td></td>
    </tr>
</table>

<!-- Bloque 5: Ingreso y Egreso -->
<table class="bloque">
    <tr>
        <td style="width: 24%;">FECHA INGRESO</td>
        <td class="bold center" style="width: 34%;">{{ now()->format('d/m/Y') }}</td>
        <td style="width: 24%;">HORA DE INGRESO</td>
        <td class="bold center" style="width: 18%;">{{ now()->format('H:i') }}<br>HRS</td>
    </tr>
    <tr>
        <td>FECHA DE EGRESO</td>
        <td class="bold center">&nbsp;&nbsp;&nbsp;&nbsp;/{{ now()->format('m/Y') }}</td>
        <td>HORA DE EGRESO</td>
        <td class="bold center">:<br>HRS</td>
    </tr>
</table>

<!-- Bloque 6: DX Ingreso -->
<table class="bloque">
    <tr>
        <td style="width: 24%; vertical-align: top; height: 75px;">DX. INGRESO</td>
        <td style="width: 76%; vertical-align: top;"></td>
    </tr>
    <tr>
        <td style="height: 18px;"></td>
        <td></td>
    </tr>
</table>
</body>
</html>
