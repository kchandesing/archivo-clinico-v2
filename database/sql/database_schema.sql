-- =============================================================================
-- ESQUEMA MAESTRO DE BASE DE DATOS: ARCHIVO CLÍNICO HOSPITALARIO (V1.0)
-- =============================================================================

-- APARTADO 1: EXTENSIONES
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- APARTADO 2: USUARIOS Y ESTRUCTURA DE SPATIE PERMISSION
CREATE TABLE usuarios (
    id_usuario SERIAL PRIMARY KEY,
    nombres VARCHAR(50) NOT NULL,
    apellido_paterno VARCHAR(50) NOT NULL,
    apellido_materno VARCHAR(50),
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    activo BOOLEAN DEFAULT TRUE NOT NULL,
    fecha_creacion TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE TABLE permissions (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    guard_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE,
    updated_at TIMESTAMP WITH TIME ZONE,
    UNIQUE (name, guard_name)
);

CREATE TABLE roles (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    guard_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE,
    updated_at TIMESTAMP WITH TIME ZONE,
    UNIQUE (name, guard_name)
);

CREATE TABLE model_has_permissions (
    permission_id BIGINT NOT NULL,
    model_type VARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    PRIMARY KEY (permission_id, model_id, model_type),
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);
CREATE INDEX model_has_permissions_model_id_model_type_index ON model_has_permissions (model_id, model_type);

CREATE TABLE model_has_roles (
    role_id BIGINT NOT NULL,
    model_type VARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    PRIMARY KEY (role_id, model_id, model_type),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);
CREATE INDEX model_has_roles_model_id_model_type_index ON model_has_roles (model_id, model_type);

CREATE TABLE role_has_permissions (
    permission_id BIGINT NOT NULL,
    role_id BIGINT NOT NULL,
    PRIMARY KEY (permission_id, role_id),
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);


-- APARTADO 3: IDENTIFICACIÓN MÉDICA Y RÓTULOS (NÚCLEO DEL EXPEDIENTE)
CREATE TABLE pacientes (
    id_paciente SERIAL PRIMARY KEY,
    num_expediente VARCHAR(25) UNIQUE NOT NULL,
    id_paciente_madre INT,
    tipo_provisional_id INT,                    -- 1 = Recién Nacido, 2 = Transitorio
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(100) NOT NULL,
    apellido_materno VARCHAR(100),
    curp VARCHAR(18) UNIQUE,
    fecha_nacimiento DATE NOT NULL,
    edad INT NOT NULL,
    clave_edad_id INT NOT NULL,                   -- 1-Horas, 2-Meses, 3-Años, 4-Días
    sexo_id INT NOT NULL,
    sexo_nombre VARCHAR(20) NOT NULL,
    entidad_nacimiento_id INT NOT NULL,
    entidad_nacimiento VARCHAR(100) NOT NULL,
    nacio_extranjero BOOLEAN DEFAULT FALSE NOT NULL,
    es_migrante_retornado_id INT NOT NULL,
    afiliacion_id INT NOT NULL,
    afiliacion_nombre VARCHAR(50) NOT NULL,
    num_afiliacion VARCHAR(30),
    grupo_sanguineo VARCHAR(10) DEFAULT 'NO ESPECIFICADO' NOT NULL,
    alergias TEXT DEFAULT 'NEGADAS' NOT NULL,
    es_provisional BOOLEAN DEFAULT FALSE NOT NULL,
    esta_depurado BOOLEAN DEFAULT FALSE NOT NULL,
    fecha_depuracion TIMESTAMP WITH TIME ZONE,
    id_usuario_registro INT NOT NULL,
    fecha_registro TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,

    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    FOREIGN KEY (id_paciente_madre) REFERENCES pacientes(id_paciente) ON DELETE RESTRICT,
    CONSTRAINT chk_provisional_curp CHECK (
        (es_provisional = TRUE AND curp IS NULL) OR
        (es_provisional = FALSE AND curp IS NOT NULL)
    ),
    CONSTRAINT chk_tipo_provisional CHECK (
        (es_provisional = FALSE AND tipo_provisional_id IS NULL) OR
        (es_provisional = TRUE AND tipo_provisional_id IN (1, 2))
    )
);

-- APARTADO 4: DIRECCIONES (TOLERANTE A FALLOS OFFLINE)
CREATE TABLE direcciones_pacientes (
    id_direccion SERIAL PRIMARY KEY,
    id_paciente INT UNIQUE NOT NULL,
    reside_extranjero BOOLEAN DEFAULT FALSE NOT NULL,
    pais_nombre VARCHAR(50) DEFAULT 'MÉXICO' NOT NULL,
    cve_estado VARCHAR(2),                       -- NULL si es extranjero o manual
    estado VARCHAR(100) NOT NULL,
    cve_municipio VARCHAR(3),                    -- NULL si es extranjero o manual
    municipio VARCHAR(100) NOT NULL,
    localidad VARCHAR(100) NOT NULL,             -- Texto libre con autocompletado
    localidad_especifica VARCHAR(150),
    tipo_vialidad_id INT DEFAULT 5 NOT NULL,
    tipo_vialidad_nombre VARCHAR(50) DEFAULT 'CALLE' NOT NULL,
    nombre_vialidad VARCHAR(150) NOT NULL,
    numero_exterior VARCHAR(10) DEFAULT 'S/N' NOT NULL,
    numero_interior VARCHAR(10),
    tipo_asentamiento_id INT DEFAULT 9 NOT NULL,
    tipo_asentamiento_nombre VARCHAR(50) DEFAULT 'COLONIA' NOT NULL,
    nombre_asentamiento VARCHAR(150) NOT NULL,
    codigo_postal VARCHAR(5),                    -- NULL si se ignora CP
    se_ignora_cp BOOLEAN DEFAULT FALSE NOT NULL,
    telefono VARCHAR(15),

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE
);

-- APARTADO 5: LOCALIZACIÓN FÍSICA EN ANAQUELES
CREATE TABLE localizacion_fisica (
    id_localizacion SERIAL PRIMARY KEY,
    id_paciente INT UNIQUE NOT NULL,
    pasillo VARCHAR(50),
    estante VARCHAR(50),
    caja_nivel VARCHAR(50),
    estado_expediente VARCHAR(30) DEFAULT 'En Archivo' NOT NULL,
    ultima_modificacion TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE,
    CONSTRAINT chk_estado_expediente CHECK (estado_expediente IN ('En Archivo', 'Prestado'))
);

-- APARTADO 6: LOGÍSTICA DE PRÉSTAMOS Y ROTACIÓN
CREATE TABLE prestamos_expedientes (
    id_prestamo SERIAL PRIMARY KEY,
    id_paciente INT NOT NULL,
    id_usuario_entrega INT NOT NULL,
    nombre_solicitante VARCHAR(150) NOT NULL,
    departamento_actual VARCHAR(100) NOT NULL,
    fecha_salida TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fecha_devolucion_real TIMESTAMP WITH TIME ZONE,
    id_usuario_recibe INT,
    observaciones TEXT,

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE RESTRICT,
    FOREIGN KEY (id_usuario_entrega) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    FOREIGN KEY (id_usuario_recibe) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT
);

CREATE TABLE historial_rotacion_expedientes (
    id_rotacion SERIAL PRIMARY KEY,
    id_prestamo INT NOT NULL,
    departamento_destino VARCHAR(100) NOT NULL,
    nombre_receptor VARCHAR(150) NOT NULL,
    id_usuario_registra INT NOT NULL,
    fecha_movimiento TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,

    FOREIGN KEY (id_prestamo) REFERENCES prestamos_expedientes(id_prestamo) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario_registra) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT
);

-- APARTADO 7: IMPRESIONES Y AUDITORÍA SYSLOG
CREATE TABLE historial_impresiones_consultas (
    id_impresion SERIAL PRIMARY KEY,
    id_paciente INT NOT NULL,
    id_usuario_archivo INT NOT NULL,
    tipo_formato VARCHAR(50) NOT NULL,
    fecha_impresion TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario_archivo) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT
);

CREATE TABLE syslog_auditoria (
    id_log BIGSERIAL PRIMARY KEY,
    nombre_tabla VARCHAR(100) NOT NULL,
    operacion VARCHAR(20) NOT NULL,
    id_usuario_ejecutor INT,
    id_registro_afectado INT NOT NULL,
    datos_anteriores JSONB,
    datos_nuevos JSONB,
    usuario_db VARCHAR(100) DEFAULT CURRENT_USER,
    fecha_evento TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL
);
-- =============================================================================
-- APARTADO 8: SECUENCIAS Y DISPARADORES (TRIGGERS NATIVOS PL/PGSQL)
-- =============================================================================

-- Secuencia exclusiva para folios provisionales transitorios (evita tocar pacientes_id_paciente_seq)
CREATE SEQUENCE IF NOT EXISTS seq_expedientes_provisionales START WITH 1 INCREMENT BY 1;

-- FUNCIÓN A: Auditoría Automática JSONB con Usuario Real de Laravel
CREATE OR REPLACE FUNCTION procesar_auditoria_automatica()
RETURNS TRIGGER AS $$
DECLARE
    id_afectado INT;
    usuario_id INT;
BEGIN
    -- Leer el ID de usuario inyectado por el middleware SetPostgresAuditUser
    usuario_id := NULLIF(current_setting('myapp.usuario_actual', true), '')::INT;

    IF (TG_OP = 'DELETE') THEN
        CASE TG_TABLE_NAME
            WHEN 'pacientes' THEN id_afectado := OLD.id_paciente;
            WHEN 'direcciones_pacientes' THEN id_afectado := OLD.id_direccion;
            WHEN 'localizacion_fisica' THEN id_afectado := OLD.id_localizacion;
            WHEN 'prestamos_expedientes' THEN id_afectado := OLD.id_prestamo;
            ELSE id_afectado := 0;
        END CASE;
    ELSE
        CASE TG_TABLE_NAME
            WHEN 'pacientes' THEN id_afectado := NEW.id_paciente;
            WHEN 'direcciones_pacientes' THEN id_afectado := NEW.id_direccion;
            WHEN 'localizacion_fisica' THEN id_afectado := NEW.id_localizacion;
            WHEN 'prestamos_expedientes' THEN id_afectado := NEW.id_prestamo;
            ELSE id_afectado := 0;
        END CASE;
    END IF;

    IF (TG_OP = 'INSERT') THEN
        INSERT INTO syslog_auditoria (id_usuario_ejecutor, nombre_tabla, operacion, id_registro_afectado, datos_anteriores, datos_nuevos)
        VALUES (usuario_id, TG_TABLE_NAME, TG_OP, id_afectado, NULL, to_jsonb(NEW));
        RETURN NEW;
    ELSIF (TG_OP = 'UPDATE') THEN
        INSERT INTO syslog_auditoria (id_usuario_ejecutor, nombre_tabla, operacion, id_registro_afectado, datos_anteriores, datos_nuevos)
        VALUES (usuario_id, TG_TABLE_NAME, TG_OP, id_afectado, to_jsonb(OLD), to_jsonb(NEW));
        RETURN NEW;
    ELSIF (TG_OP = 'DELETE') THEN
        INSERT INTO syslog_auditoria (id_usuario_ejecutor, nombre_tabla, operacion, id_registro_afectado, datos_anteriores, datos_nuevos)
        VALUES (usuario_id, TG_TABLE_NAME, TG_OP, id_afectado, to_jsonb(OLD), NULL);
        RETURN OLD;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_auditoria_pacientes ON pacientes;
CREATE TRIGGER trg_auditoria_pacientes AFTER INSERT OR UPDATE OR DELETE ON pacientes FOR EACH ROW EXECUTE FUNCTION procesar_auditoria_automatica();

DROP TRIGGER IF EXISTS trg_auditoria_direcciones ON direcciones_pacientes;
CREATE TRIGGER trg_auditoria_direcciones AFTER INSERT OR UPDATE OR DELETE ON direcciones_pacientes FOR EACH ROW EXECUTE FUNCTION procesar_auditoria_automatica();

DROP TRIGGER IF EXISTS trg_auditoria_localizacion ON localizacion_fisica;
CREATE TRIGGER trg_auditoria_localizacion AFTER INSERT OR UPDATE OR DELETE ON localizacion_fisica FOR EACH ROW EXECUTE FUNCTION procesar_auditoria_automatica();

DROP TRIGGER IF EXISTS trg_auditoria_prestamos ON prestamos_expedientes;
CREATE TRIGGER trg_auditoria_prestamos AFTER INSERT OR UPDATE OR DELETE ON prestamos_expedientes FOR EACH ROW EXECUTE FUNCTION procesar_auditoria_automatica();

-- FUNCIÓN B: Folios Provisionales Concurrentes (Recién Nacido y Transitorio)
CREATE OR REPLACE FUNCTION generar_folio_provisional()
RETURNS TRIGGER AS $$
DECLARE
    folio_madre VARCHAR(25);
    consecutivo_hijo INT;
BEGIN
    IF NEW.es_provisional = TRUE AND NEW.tipo_provisional_id = 1 THEN
        -- Bloquea la fila de la madre durante la transacción para evitar colisiones de gemelos/concurrencia
        SELECT num_expediente INTO folio_madre
        FROM pacientes
        WHERE id_paciente = NEW.id_paciente_madre
        FOR UPDATE;

        SELECT COUNT(*) + 1 INTO consecutivo_hijo
        FROM pacientes
        WHERE id_paciente_madre = NEW.id_paciente_madre;

        NEW.num_expediente := folio_madre || '-H' || consecutivo_hijo;

    ELSIF NEW.es_provisional = TRUE AND NEW.tipo_provisional_id = 2 AND NEW.num_expediente = 'PROVISIONAL' THEN
        -- Usa su propia secuencia atómica sin manipular la secuencia de la tabla
        NEW.num_expediente := 'PROV-' || TO_CHAR(CURRENT_DATE, 'YYYY') || '-' || LPAD(nextval('seq_expedientes_provisionales')::text, 5, '0');
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_antes_insertar_paciente ON pacientes;
CREATE TRIGGER trg_antes_insertar_paciente BEFORE INSERT ON pacientes FOR EACH ROW EXECUTE FUNCTION generar_folio_provisional();

-- FUNCIÓN C: Sincronizar Estado Físico en Préstamos
CREATE OR REPLACE FUNCTION sincronizar_estado_prestamo()
RETURNS TRIGGER AS $$
BEGIN
    IF (TG_OP = 'INSERT') THEN
        UPDATE localizacion_fisica
        SET estado_expediente = 'Prestado', ultima_modificacion = CURRENT_TIMESTAMP
        WHERE id_paciente = NEW.id_paciente;
    ELSIF (TG_OP = 'UPDATE') AND NEW.fecha_devolucion_real IS NOT NULL AND OLD.fecha_devolucion_real IS NULL THEN
        UPDATE localizacion_fisica
        SET estado_expediente = 'En Archivo', ultima_modificacion = CURRENT_TIMESTAMP
        WHERE id_paciente = NEW.id_paciente;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_sincronizar_prestamo AFTER INSERT OR UPDATE ON prestamos_expedientes FOR EACH ROW EXECUTE FUNCTION sincronizar_estado_prestamo();

-- =============================================================================
-- APARTADO 9: ÍNDICES DE RENDIMIENTO
-- =============================================================================
CREATE INDEX idx_pacientes_expediente ON pacientes(num_expediente);
CREATE INDEX idx_pacientes_curp ON pacientes(curp);
CREATE INDEX idx_pacientes_ape_paterno ON pacientes USING gin (apellido_paterno gin_trgm_ops);
CREATE INDEX idx_pacientes_ape_materno ON pacientes USING gin (apellido_materno gin_trgm_ops);
CREATE INDEX idx_pacientes_nombres ON pacientes USING gin (nombres gin_trgm_ops);
CREATE INDEX idx_direcciones_autocompletado_localidad ON direcciones_pacientes(cve_estado, cve_municipio, localidad);
