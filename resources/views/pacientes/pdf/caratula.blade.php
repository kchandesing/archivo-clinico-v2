<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carátula - {{ $paciente->num_expediente }}</title>
    <style>
        @page { margin: 10mm 8mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #000; margin: 0; }
        table.layout { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td { vertical-align: top; }

        /* Pestañas laterales verticales */
        .pestana {
            border: 1.5px solid #000;
            border-radius: 14px;
            height: 445px;
            position: relative;
        }
        .texto-vertical {
            position: absolute;
            bottom: 14px;
            left: 70px;
            width: 415px;
            transform: rotate(-90deg);
            transform-origin: left bottom;
            line-height: 1.05;
        }
        .texto-vertical strong {
            display: block;
            font-size: 11px;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }
        .texto-vertical span {
            display: block;
            font-size: 42px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }

            .texto-vertical-nombre {
            position: absolute;
            bottom: 14px;
            left: 63px;
            width: 415px;
            transform: rotate(-90deg);
            transform-origin: left bottom;
            line-height: 1.05;
        }
        .texto-vertical-nombre span {
            display: block;
            font-size: 52px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        /* Recuadro inferior para el número de expediente */
        .caja-expediente-lateral {
            border: 1.5px solid #000;
            margin: 18px auto 0;
            width: 38px;
            height: 215px;
            position: relative;
        }
        .texto-expediente-lateral {
            position: absolute;
            bottom: 5px;
            left: 30px;
            width: 205px;
            transform: rotate(-90deg);
            transform-origin: left bottom;
            text-align: center;
            font-weight: bold;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        /* Cajas centrales redondeadas */
        .caja {
            border: 1.5px solid #000;
            border-radius: 14px;
            padding: 8px 12px;
            margin-bottom: 7px;
        }
        .titulo-hospital { font-size: 16px; font-weight: bold; text-align: center; margin: 4px 0 2px; }
        .sub-hospital { font-size: 12px; line-height: 1.35; text-align: center; margin: 0; }
        .titulo-exp {
            font-size: 38px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-align: center;
            margin-top: 10px;
        }

        table.interna { width: 100%; border-collapse: collapse; }
        table.interna td { padding: 4px 4px;  }
        .interna {font-size: 14.5px;}
        .borde-abajo { border-bottom: 1.2px solid #000;
    }
        tr.borde-abajo td { padding: 10px 10px;  }    

        /* Datos grandes en Fecha de Nacimiento y Apellidos */
        .linea-dato-fecha {
            border-bottom: 1.2px solid #000;
            text-align: center;
            font-weight: bold;
            font-size: 34px;
        }
        .linea-dato-apellido {
            border-bottom: 1.2px solid #000;
            text-align: center;
            font-weight: 900;
            font-size: 42px;
            letter-spacing: 0.5px;
            padding-bottom: 1px;
        }
        .etiqueta-mini { font-size: 12px; font-weight: bold; text-align: center; padding-top: 2px; }

        /* Casillas verticales de CURP (18 cuadros) */
        .curp-header {
            font-weight: bold;
            font-size: 24px;
            text-align: center;
            transform: rotate(90deg);
            line-height: 1.05;
            margin-bottom: 6px;
            letter-spacing: 1px;
            margin-top:25px;
        }
        table.curp-grid { width: 36px; margin: 0 auto; margin-top:45px; border-collapse: collapse; }
        table.curp-grid td {
            border: 1.5px solid #000;
            height: 35px;
            text-align: center;
            vertical-align: middle;
            font-weight: 900;
            font-size: 20px;
            line-height: 1;
        }
    </style>
</head>
<body>
@php
    $fechaNac = $paciente->fecha_nacimiento ? \Carbon\Carbon::parse($paciente->fecha_nacimiento) : null;
    $curpChars = str_split(str_pad($paciente->curp ?? '', 18, ' '));

    $gsRaw = strtoupper(trim($paciente->grupo_sanguineo ?? ''));
    if (in_array($gsRaw, ['', 'SE IGNORA', 'NO ESPECIFICADO'])) {
        $grupo = 'SE IGNORA';
        $rh = '—';
    } else {
        $grupo = str_replace(['+', '-'], '', $gsRaw);
        $rh = str_contains($gsRaw, '+') ? 'POSITIVO (+)' : (str_contains($gsRaw, '-') ? 'NEGATIVO (-)' : '—');
    }

    // Evitar #sn o #S/N en la dirección
    $rawExt = strtoupper(trim($paciente->direccion?->numero_exterior ?? ''));
    $numExt = ($rawExt !== '' && $rawExt !== 'S/N' && $rawExt !== 'SN') ? '#' . $rawExt : '';

    // Auto-ajuste de fuente para Pestaña 1 (Afiliación - máx 415px de largo)
    $textoAfiliacion = trim($paciente->afiliacion_nombre . ' ' . $paciente->num_afiliacion);
    $lenAfiliacion = mb_strlen($textoAfiliacion, 'UTF-8');
    $fontAfiliacion = match (true) {
        $lenAfiliacion <= 12 => 48,
        $lenAfiliacion <= 18 => 44,
        $lenAfiliacion <= 25 => 36,
        default              => 30,
    };

    // Auto-ajuste de fuente para Pestaña 2 (Nombres - máx 415px de largo)
    $textoNombre = trim($paciente->nombres ?? '');
    $lenNombre = mb_strlen($textoNombre, 'UTF-8');
    $fontNombre = match (true) {
        $lenNombre <= 10 => 48,
        $lenNombre <= 14 => 46,
        $lenNombre <= 19 => 42,
        $lenNombre <= 26 => 36,
        default          => 32,
    };

    // Auto-ajuste para Recuadro de Expediente (ej. "00001" vs "PROV-2026-00004")
    $textoExp = trim($paciente->num_expediente ?? '');
    $lenExp = mb_strlen($textoExp, 'UTF-8');
    $fontExp = match (true) {
        $lenExp <= 6  => 28,
        $lenExp <= 10 => 24,
        default       => 22,
    };
@endphp

<table class="layout">
    <tr>
        <!-- Pestaña 1: Número de Afiliación + Recuadro inferior de Expediente -->
        <td style="width: 11.5%; padding-right: 6px;">
            <div class="pestana">
                <div class="texto-vertical">
                    <strong>NUMERO DE AFILIACIÓN:</strong>
                    <span style="font-size: {{ $fontAfiliacion }}px;">{{ $textoAfiliacion }}</span>
                </div>
            </div>

            <div class="caja-expediente-lateral">
                <div class="texto-expediente-lateral" style="font-size: {{ $fontExp }}px;">
                    {{ $textoExp }}
                </div>
            </div>
        </td>

        <!-- Pestaña 2: Nombre -->
        <td style="width: 11.5%; padding-right: 8px;">
            <div class="pestana">
                <div class="texto-vertical-nombre">
                    <strong>NOMBRE:</strong>
                    <span style="font-size: {{ $fontNombre }}px;">{{ $textoNombre }}</span>
                </div>
            </div>
        </td>

        <!-- Columna Central: Datos del Hospital y Paciente -->
        <td style="width: 67%; padding-right: 8px;">
            <div class="caja">
                @if (file_exists(public_path('images/logos/encabezado_hcp.png')))
                    <div style="text-align: center; margin: 2px 0;">
                        <img src="{{ public_path('images/logos/encabezado_hcp.png') }}" style="max-height: 180px;" alt="Hospital Comunitario Peto">
                    </div>
                @endif
                <div class="titulo-hospital">HOSPITAL COMUNITARIO PETO</div>
                <p class="sub-hospital">
                    Carretera Peto-Tzucacab Km. 1<br>
                    Peto. Yucatán<br>
                    Tel.: (997) 974-60-40<br>
                    E-mail: hospital_comunitario_peto@hotmail.com
                </p>
                <div class="titulo-exp">EXPEDIENTE CLINICO</div>
            </div>

            <!-- Fecha de Nacimiento -->
            <div class="caja" style="padding: 6px 12px;">
                <table class="interna">
                    <tr>
                        <td style="width: 22%; font-weight: bold; vertical-align: middle; padding-top: 10px; font-size: 14px;">
                            FECHA DE<br>NACIMIENTO:</td>
                        <td class="linea-dato-fecha" style="width: 19%; ">{{ $fechaNac?->format('d') ?? '' }}</td>
                        <td style="width: 4%;"></td>
                        <td class="linea-dato-fecha" style="width: 19%;">{{ $fechaNac?->format('m') ?? '' }}</td>
                        <td style="width: 4%;"></td>
                        <td class="linea-dato-fecha" style="width: 22%;">{{ $fechaNac?->format('Y') ?? '' }}</td>
                    </tr>
                    <tr>
                        <td></td>
                        <td class="etiqueta-mini">DIA</td>
                        <td></td>
                        <td class="etiqueta-mini">MES</td>
                        <td></td>
                        <td class="etiqueta-mini">AÑO</td>
                    </tr>
                </table>
            </div>

            <!-- Apellidos -->
            <div class="caja" style="padding: 6px 12px;">
                <table class="interna">
                    <tr>
                        <td class="linea-dato-apellido" style="width: 47%;">{{ $paciente->apellido_paterno }}</td>
                        <td style="width: 6%;"></td>
                        <td class="linea-dato-apellido" style="width: 47%;">{{ $paciente->apellido_materno ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="etiqueta-mini">APELLIDO PATERNO</td>
                        <td></td>
                        <td class="etiqueta-mini">APELLIDO MATERNO</td>
                    </tr>
                </table>
            </div>

            <!-- Domicilio -->
            <div class="caja" style="padding: 3px 10px;">
                <table class="interna">
                    <tr class="borde-abajo">
                        <td style="width: 55%;"><strong>DOMICILIO:</strong> {{ $paciente->direccion?->nombre_asentamiento }}</td>
                        <td style="width: 45%;"><strong>TELEFONO:</strong> {{ $paciente->direccion?->telefono ?? '' }}</td>
                    </tr>
                    <tr class="borde-abajo">
                        <td><strong>{{ $paciente->direccion?->tipo_vialidad_nombre }}:</strong> {{ $paciente->direccion?->nombre_vialidad }} {{ $numExt }}</td>
                        <td><strong>COLONIA:</strong> {{ $paciente->direccion?->nombre_asentamiento }}</td>
                    </tr>
                    <tr class="borde-abajo">
                        <td><strong>MUNICIPIO:</strong> {{ $paciente->direccion?->municipio }}</td>
                        <td><strong>LOCALIDAD:</strong> {{ $paciente->direccion?->localidad }}</td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>ESTADO:</strong> {{ $paciente->direccion?->estado }}</td>
                    </tr>
                </table>
            </div>

            <!-- Alergias y Grupo Sanguíneo -->
            <div class="caja" style="padding: 3px 10px; margin-bottom: 0;">
                <table class="interna">
                    <tr class="borde-abajo">
                        <td colspan="2"><strong>ALERGIA A MEDICAMENTOS:</strong></td>
                    </tr>
                    <tr class="borde-abajo">
                        <td colspan="2" style="height: 18px; font-weight: bold; color: #b00000;">
                            {{ $paciente->alergias ?? '' }}
                        </td>
                    </tr>
                    <tr class="borde-abajo">
                        <td colspan="2" style="height: 16px;"></td>
                    </tr>
                    <tr class="borde-abajo">
                        <td colspan="2" style="height: 16px;"></td>
                    </tr>
                    <tr>
                        <td style="width: 55%;"><strong>GRUPO SANGUINEO:</strong> {{ $grupo }}</td>
                        <td style="width: 45%;"><strong>RH:</strong> {{ $rh }}</td>
                    </tr>
                </table>
            </div>
        </td>

        <!-- Columna Derecha: C.U.R.P. en 18 casillas verticales -->
        <td style="width: 10%;">
            <div class="curp-header">C.U.R.P.</div>
            <table class="curp-grid">
                @for ($i = 0; $i < 18; $i++)
                    <tr>
                        <td>{{ trim($curpChars[$i] ?? '') }}</td>
                    </tr>
                @endfor
            </table>
        </td>
    </tr>
</table>
</body>
</html>
