---
name: archivo-clinico-hcpy-modulos
description: Especificación funcional de los módulos construidos (Instalador, Pacientes, PDFs Oficiales, Préstamos, Auditoría), historial de Sprints y módulo pendiente de Backups/Reinstalación.
---

# Sistema de Archivo Clínico Hospitalario (HCPY) — Parte 2: Módulos e Historial

## 1. Módulos Completados

### A. Asistente de Instalación (`/install`)
- **Archivos:** `InstallController`, `InstallRequest`, `InstallationService`, `resources/views/install/index.blade.php`.
- **Flujo:** Crea la base de datos en PostgreSQL, inyecta `database/sql/database_schema.sql`, siembra permisos (`operar`, `gestionar`, `admin`), roles (`Administrador`, `Responsable`, `Personal`) y primer usuario administrador, cifra credenciales en `DB_ENCRYPTED_DATA`, guarda el hash de `APP_MASTER_KEY` en `.env` y genera `storage/installed.lock`.
- **Seguridad:** La vista nunca imprime `env('DB_PASSWORD')` en el HTML.

### B. Gestión de Pacientes y Expedientes (`/pacientes`)
- **Archivos:** `PacienteController`, `PacienteService`, `StorePacienteRequest`, `UpdatePacienteRequest`, `Pacientes` (modelo), `resources/views/pacientes/index.blade.php` y parciales (`form-fields.blade.php`, `form-view.blade.php`).
- **Catálogos JSON:** Ubicados en `storage/app/private/catalogos/` (`estados-municipios.json`, `afiliacion.json`, `sexo.json`, `tipo_vialidad.json`, `tipo_asentamiento.json`) y cacheados en `PacienteService::obtenerCatalogos()` (`pacientes.catalogos.v1`). Municipios se cargan vía AJAX (`/pacientes/municipios/{nombreEstado}`).
- **Reglas Clínicas:**
  - `grupo_sanguineo` es `VARCHAR(10)` en PostgreSQL; el valor por defecto es `'SE IGNORA'` (nunca `'NO ESPECIFICADO'`).
  - `alergias` se guarda como `null` si el campo viene vacío.
  - Unidad de edad (`clave_edad_id`): `1 = Horas`, `2 = Meses`, `3 = Años`, `4 = Días`.
  - Recién nacidos (`tipo_provisional_id = 1`) se vinculan buscando a la madre por `num_expediente` o `curp` (`expediente_o_curp_madre`).
- **Vista de Solo Lectura:** Renderizada como ficha clínica sin etiquetas `<form>` ni `<input>` (`form-view.blade.php`) para evitar manipulación del DOM.

### C. Formatos Oficiales PDF (`/pacientes/{id}/pdf/{formato}`)
- **Librería:** `barryvdh/laravel-dompdf` (tamaño `letter`, `portrait`).
- **Logotipos:** `public/images/logos/encabezado_hcp.png`, `yucatan_hcp.png` y `salud_federal.png`.
- **Plantillas en `resources/views/pacientes/pdf/`:**
  1. `caratula.blade.php`: Réplica exacta del folder físico con dos pestañas verticales izquierdas (`NUMERO DE AFILIACIÓN` y `NOMBRE` con auto-ajuste dinámico de `font-size` según longitud), recuadro vertical inferior centrado para `num_expediente`, datos institucionales, fecha de nacimiento, apellidos, domicilio, alergias, grupo/RH y 18 casillas verticales para la `C.U.R.P.`.
  2. `ingreso.blade.php`: Hoja Frontal con bloques separados de identificación, fecha/hora de ingreso, egreso y cuadro de diagnóstico.
  3. `consulta.blade.php`: Hoja de Consulta con cabecera institucional, datos del paciente, cuadrícula de 9 renglones para evolución médica y recuadro de especialidad.

### D. Logística de Préstamos y Rotación (`/prestamos`)
- **Archivos:** `PrestamoController`, `PrestamoService`, `PrestamoExpediente`, `HistorialRotacionExpediente`, `resources/views/prestamos/index.blade.php`.
- **Funciones:**
  - **Registrar Salida (`POST /prestamos`):** Busca paciente por expediente o CURP con `lockForUpdate()`, valida que no tenga un préstamo activo (`fecha_devolucion_real IS NULL`) y crea el préstamo.
  - **Rotar Área (`POST /prestamos/{id}/rotar`):** Registra el movimiento en `historial_rotacion_expedientes` y actualiza `departamento_actual` y `nombre_solicitante`.
  - **Devolver (`PATCH /prestamos/{id}/devolver`):** Registra `fecha_devolucion_real` e `id_usuario_recibe`, disparando el trigger de PostgreSQL que devuelve el estado físico a `'En Archivo'`.

### E. Bitácora de Auditoría (`/auditoria`)
- **Archivos:** `AuditoriaController`, `SyslogAuditoria`, `resources/views/auditoria/index.blade.php`.
- **Funciones:** Acceso exclusivo con `permission:admin`. Filtra eventos por módulo/tabla, operación (`INSERT`, `UPDATE`, `DELETE`), usuario ejecutor y rango de fechas. Incluye modal de inspección con comparador automático de diferencias (`Antes` vs. `Después`) y snapshots JSONB.

---

## 2. Historial de Evolución (Sprints Completados)
1. **Sprint 1 (Seguridad e Instalador):** Blindaje de `CheckIfInstalled` con `installed.lock`, limpieza de credenciales en `install/index.blade.php`, refactor de `InstallationService` adaptado a Spatie y middleware `EnsureUserIsActive`.
2. **Sprint 2 (Rutas, Bugs y Perfil):** Limpieza de rutas huérfanas en `routes/web.php` y `routes/auth.php`, corrección de variables en `PasswordController` y `RoleController`, adaptación de `ProfileController` a `nombres` y apellidos, y eliminación de auto-borrado de cuentas en `SettingsController`.
3. **Sprint 3 (SOLID y Refactor):** Extracción de lógica transaccional de `PacienteController` hacia `PacienteService` con caché de catálogos y normalización UTF-8.
4. **Sprint 4 (PostgreSQL y Pruebas):** Implementación de `SetPostgresAuditUser`, secuencia concurrente `seq_expedientes_provisionales` en `database_schema.sql` y pruebas automatizadas sobre PostgreSQL (`PermisosYPacientesTest`).
5. **Sprint 5 (Módulos Clínicos y Cierre de Seguridad):** Implementación de los 3 PDFs oficiales del HCPY, módulo completo de Préstamos/Rotación, Bitácora de Auditoría y middleware `PreventBackHistory`.

---

## 3. Único Módulo Pendiente (Próxima Iteración)
- **Módulo de Respaldos y Reinstalación (Mantenimiento Crítico - `permission:admin`):**
  - Permitir generar y descargar respaldos `.sql` completos de PostgreSQL (`pg_dump`).
  - Permitir restaurar un respaldo `.sql` o reiniciar/reinstalar la base de datos exigiendo y verificando la **`APP_MASTER_KEY`** almacenada en `.env` mediante `Hash::check($request->master_key, env('APP_MASTER_KEY'))`.
