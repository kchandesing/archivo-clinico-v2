---
name: archivo-clinico-hcpy-core
description: Arquitectura base, seguridad, roles Spatie, base de datos PostgreSQL y triggers PL/pgSQL del Sistema de Archivo Clínico del Hospital Comunitario Peto (v2).
---

# Sistema de Archivo Clínico Hospitalario (HCPY) — Parte 1: Core, Seguridad y Base de Datos

## 1. Contexto Institucional y Stack Tecnológico
- **Institución:** Hospital Comunitario de Peto (HCP / HCPY), Peto, Yucatán, México.
- **Stack:** PHP 8.6.0, Laravel 13.45.0, PostgreSQL (puerto 5433 local), Tablar (Bootstrap 5 + Vite), `barryvdh/laravel-dompdf`, `spatie/laravel-permission`, SweetAlert2.
- **Zona Horaria:** `America/Merida` configurada tanto en `config/app.php` como en la conexión `pgsql` de `config/database.php` (`APP_TIMEZONE=America/Merida`).
- **Drivers de Sesión y Caché:** `SESSION_DRIVER=file` y `CACHE_STORE=file` (el esquema SQL maestro no utiliza tablas de sesiones ni caché de Laravel).

## 2. Arquitectura y Convenciones de Código
- **Patrón:** Controladores delgados (`final class`) delegando lógica de negocio y transacciones `DB::transaction` a clases `Service` en `app/Services/`.
- **Tipado:** Uso de `declare(strict_types=1);` y atributos `#[Fillable([...])]` de Laravel 13 en modelos Eloquent.
- **Normalización de Datos:** Todos los textos clínicos y personales se almacenan en mayúsculas (`mb_strtoupper(..., 'UTF-8')`) y correos en minúsculas (`strtolower`).
- **Interfaz (UI):** Basada en Tablar (`@extends('tablar::page')`) usando modales independientes por acción (`modal-*-create`, `modal-*-edit-{id}`, `modal-*-ver-{id}`), delegación de eventos JS (`modal.querySelector('.js-*')`) y alertas con `session('swal')` mediante SweetAlert2.

## 3. Cadena de Seguridad y Middlewares
En `routes/web.php` y `routes/auth.php`, las rutas internas están protegidas por la siguiente cadena:
1. `auth`: Exige sesión activa.
2. `CheckIfInstalled`: Verifica exclusivamente la existencia de `storage/installed.lock` (`File::exists(storage_path('installed.lock'))`). Si PostgreSQL cae, **jamás** reabre `/install`.
3. `EnsureUserIsActive`: Valida en cada petición que `Auth::user()->activo === true`. Si un administrador bloquea a un empleado conectado, cierra su sesión y lo redirige a `/login`.
4. `SetPostgresAuditUser`: Ejecuta `SELECT set_config('myapp.usuario_actual', ?, false)` con `Auth::id()` para que los triggers de PostgreSQL registren al usuario real del sistema.
5. `PreventBackHistory`: Envía cabeceras `Cache-Control: no-cache, no-store, max-age=0, must-revalidate` para impedir que al cerrar sesión y presionar "Atrás" en el navegador se visualicen páginas o PDFs en caché (`bfcache`).

## 4. Roles y Permisos (Spatie)
Los permisos son universales y se siembran durante la instalación (`InstallationService`):
- `operar`: Acceso operativo diario (`Home`, `Pacientes`, `PDFs`, `Préstamos`). Asignado a **Personal**, **Responsable** y **Administrador**.
- `gestionar`: Gestión de cuentas de personal (`Usuarios`). Asignado a **Responsable** y **Administrador**.
- `admin`: Control total del sistema (`Roles`, `Bloquear/Restablecer Usuarios`, `Auditoría`, `Respaldos/Reinstalación`). Asignado exclusivamente a **Administrador**.
- **Reglas de Integridad de Cuentas:** No existe borrado físico de usuarios (`SettingsController::destroy` eliminado); ningún usuario puede bloquearse a sí mismo ni desactivar o degradar al último Administrador activo.

## 5. Base de Datos PostgreSQL y Triggers (`database/sql/database_schema.sql`)
El archivo `database/sql/database_schema.sql` es la **única fuente de verdad** del esquema (incluye tablas clínicas y tablas de Spatie):
- `usuarios` (PK `id_usuario`), `pacientes` (PK `id_paciente`), `direcciones_pacientes` (PK `id_direccion`), `localizacion_fisica` (PK `id_localizacion`), `prestamos_expedientes` (PK `id_prestamo`), `historial_rotacion_expedientes` (PK `id_rotacion`), `syslog_auditoria` (PK `id_log`).
- **Secuencia Concurrente:** `seq_expedientes_provisionales` genera folios transitorios (`PROV-YYYY-#####`) sin manipular `pacientes_id_paciente_seq`.
- **Trigger `trg_antes_insertar_paciente` (`generar_folio_provisional`):**
  - `es_provisional = TRUE` y `tipo_provisional_id = 1` (Recién Nacido): Bloquea la fila de la madre con `FOR UPDATE` y asigna `FOLIO_MADRE-H#`.
  - `es_provisional = TRUE` y `tipo_provisional_id = 2` (Transitorio): Asigna `PROV-YYYY-#####` usando `nextval('seq_expedientes_provisionales')`.
- **Trigger `trg_auditoria_*` (`procesar_auditoria_automatica`):** Registra en `syslog_auditoria` (`INSERT`, `UPDATE`, `DELETE`) guardando `id_usuario_ejecutor` (`myapp.usuario_actual`), `datos_anteriores` (JSONB) y `datos_nuevos` (JSONB) en `pacientes`, `direcciones_pacientes`, `localizacion_fisica` y `prestamos_expedientes`.
- **Trigger `trg_sincronizar_prestamo` (`sincronizar_estado_prestamo`):** Cambia `localizacion_fisica.estado_expediente` a `'Prestado'` al insertar un préstamo y lo devuelve a `'En Archivo'` al registrar `fecha_devolucion_real`.

## 6. Pruebas Automatizadas
- Configuradas en `phpunit.xml` apuntando a PostgreSQL (`DB_CONNECTION=pgsql`, `DB_DATABASE=archivo_clinico_test`).
- Suite base en `tests/Feature/PermisosYPacientesTest.php` verificando aislamiento de roles (`403` para Personal en rutas administrativas) y expulsión en tiempo real de usuarios bloqueados.
