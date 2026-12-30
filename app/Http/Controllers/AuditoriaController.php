<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SyslogAuditoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $usuarios = User::orderBy('nombres')->get(['id_usuario', 'nombres', 'apellido_paterno', 'apellido_materno']);

        $logs = SyslogAuditoria::with('usuarioEjecutor')
            ->when($request->filled('tabla'), fn ($q) => $q->where('nombre_tabla', $request->string('tabla')))
            ->when($request->filled('operacion'), fn ($q) => $q->where('operacion', $request->string('operacion')))
            ->when($request->filled('usuario_id'), fn ($q) => $q->where('id_usuario_ejecutor', $request->integer('usuario_id')))
            ->when($request->filled('registro_id'), fn ($q) => $q->where('id_registro_afectado', $request->integer('registro_id')))
            ->when($request->filled('fecha_desde'), fn ($q) => $q->whereDate('fecha_evento', '>=', $request->string('fecha_desde')))
            ->when($request->filled('fecha_hasta'), fn ($q) => $q->whereDate('fecha_evento', '<=', $request->string('fecha_hasta')))
            ->orderByDesc('fecha_evento')
            ->orderByDesc('id_log')
            ->paginate(20)
            ->withQueryString();

        return view('auditoria.index', compact('logs', 'usuarios'));
    }
}
