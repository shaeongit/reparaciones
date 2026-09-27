-- Esquema de la base de datos de la aplicación de gestión de reparaciones
-- Ejecutar: mysql -u root -p reparaciones < database/schema.sql
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS presupuesto_lineas, presupuestos, intervenciones, historial_estados,
  imagenes, cola_correos, avisos, log_actividad, reparaciones, transiciones, estados,
  equipos, clientes, rol_permiso, permisos, usuarios, roles, parametros,
  reglas_notificacion, plantillas_correo;

CREATE TABLE roles (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE permisos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  clave       VARCHAR(60) NOT NULL UNIQUE,
  descripcion VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rol_permiso (
  rol_id     INT UNSIGNED NOT NULL,
  permiso_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (rol_id, permiso_id),
  FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE usuarios (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rol_id            INT UNSIGNED NOT NULL,
  nombre            VARCHAR(100) NOT NULL,
  email             VARCHAR(150) NOT NULL UNIQUE,
  password_hash     VARCHAR(255) NOT NULL,
  activo            TINYINT(1) NOT NULL DEFAULT 1,
  intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta   DATETIME NULL,
  creado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE clientes (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo    VARCHAR(20) NULL UNIQUE,
  nombre    VARCHAR(150) NOT NULL,
  nif       VARCHAR(15) NULL,
  telefono  VARCHAR(20) NOT NULL,
  email     VARCHAR(150) NULL,
  direccion VARCHAR(255) NULL,
  origen    ENUM('manual','externo') NOT NULL DEFAULT 'manual',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_clientes_nombre (nombre),
  INDEX idx_clientes_telefono (telefono)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE equipos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cliente_id    INT UNSIGNED NOT NULL,
  tipo          VARCHAR(40) NOT NULL,
  marca         VARCHAR(60) NULL,
  modelo        VARCHAR(80) NULL,
  num_serie     VARCHAR(80) NULL,
  observaciones TEXT NULL,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  INDEX idx_equipos_serie (num_serie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estados (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo   VARCHAR(30) NOT NULL UNIQUE,
  nombre   VARCHAR(60) NOT NULL,
  orden    TINYINT UNSIGNED NOT NULL,
  es_final TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transiciones (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  estado_origen_id  INT UNSIGNED NOT NULL,
  estado_destino_id INT UNSIGNED NOT NULL,
  rol_id            INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_transicion (estado_origen_id, estado_destino_id, rol_id),
  FOREIGN KEY (estado_origen_id) REFERENCES estados(id),
  FOREIGN KEY (estado_destino_id) REFERENCES estados(id),
  FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reparaciones (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo         CHAR(15) NOT NULL UNIQUE,          -- REP-AAAA-NNNNN
  codigo_publico CHAR(32) NOT NULL UNIQUE,          -- para el QR, sin datos personales
  equipo_id      INT UNSIGNED NOT NULL,
  estado_id      INT UNSIGNED NOT NULL,
  tecnico_id     INT UNSIGNED NULL,
  creado_por     INT UNSIGNED NOT NULL,
  problema       TEXT NOT NULL,
  accesorios     VARCHAR(255) NULL,
  diagnostico    TEXT NULL,
  garantia       TINYINT(1) NOT NULL DEFAULT 0,
  garantia_motivo VARCHAR(255) NULL,            -- motivo si se revoca o concede la garantía tras el diagnóstico
  fecha_entrada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_entrega  DATETIME NULL,
  FOREIGN KEY (equipo_id) REFERENCES equipos(id),
  FOREIGN KEY (estado_id) REFERENCES estados(id),
  FOREIGN KEY (tecnico_id) REFERENCES usuarios(id),
  FOREIGN KEY (creado_por) REFERENCES usuarios(id),
  INDEX idx_rep_estado (estado_id),
  INDEX idx_rep_tecnico (tecnico_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historial_estados (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reparacion_id      INT UNSIGNED NOT NULL,
  estado_anterior_id INT UNSIGNED NULL,
  estado_nuevo_id    INT UNSIGNED NOT NULL,
  usuario_id         INT UNSIGNED NULL,
  medio              ENUM('web','enlace','telefono','presencial','sistema') NOT NULL DEFAULT 'web',
  observaciones      TEXT NULL,
  fecha              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (estado_anterior_id) REFERENCES estados(id),
  FOREIGN KEY (estado_nuevo_id) REFERENCES estados(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE intervenciones (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reparacion_id INT UNSIGNED NOT NULL,
  tecnico_id    INT UNSIGNED NOT NULL,
  inicio        DATETIME NOT NULL,
  fin           DATETIME NOT NULL,
  descripcion   TEXT NOT NULL,
  modificado_por INT UNSIGNED NULL,              -- quién la corrigió por última vez (técnico autor o administración)
  modificado_en  DATETIME NULL,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (tecnico_id) REFERENCES usuarios(id),
  FOREIGN KEY (modificado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE presupuestos (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reparacion_id   INT UNSIGNED NOT NULL,
  numero          VARCHAR(20) NOT NULL UNIQUE,      -- PRE-AAAA-NNNNN
  estado          ENUM('borrador','enviado','aprobado','rechazado','caducado') NOT NULL DEFAULT 'borrador',
  base            DECIMAL(10,2) NOT NULL DEFAULT 0,
  iva_pct         DECIMAL(5,2) NOT NULL DEFAULT 21,
  total           DECIMAL(10,2) NOT NULL DEFAULT 0,
  valido_hasta    DATE NOT NULL,
  token_hash      CHAR(64) NULL,
  token_expira    DATETIME NULL,
  token_usado_en  DATETIME NULL,
  respuesta_medio ENUM('enlace','telefono','presencial') NULL,
  respuesta_ip    VARCHAR(45) NULL,
  respuesta_fecha DATETIME NULL,
  registrado_por  INT UNSIGNED NULL,
  creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (registrado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE presupuesto_lineas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  presupuesto_id  INT UNSIGNED NOT NULL,
  tipo            ENUM('pieza','mano_obra','otro') NOT NULL DEFAULT 'pieza',
  concepto        VARCHAR(200) NOT NULL,
  cantidad        DECIMAL(8,2) NOT NULL DEFAULT 1,
  precio_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE imagenes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reparacion_id INT UNSIGNED NOT NULL,
  fichero       CHAR(40) NOT NULL,
  mime          VARCHAR(40) NOT NULL,
  tamano        INT UNSIGNED NOT NULL,
  subido_por    INT UNSIGNED NOT NULL,
  subido_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (subido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE plantillas_correo (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  asunto VARCHAR(200) NOT NULL,
  cuerpo TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reglas_notificacion (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  estado_id    INT UNSIGNED NOT NULL,
  plantilla_id INT UNSIGNED NOT NULL,
  destinatario ENUM('cliente','tecnico','administracion') NOT NULL,
  activa       TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (estado_id) REFERENCES estados(id),
  FOREIGN KEY (plantilla_id) REFERENCES plantillas_correo(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cola_correos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reparacion_id INT UNSIGNED NULL,
  destinatario  VARCHAR(150) NOT NULL,
  asunto        VARCHAR(200) NOT NULL,
  cuerpo        TEXT NOT NULL,
  estado        ENUM('pendiente','enviado','error') NOT NULL DEFAULT 'pendiente',
  intentos      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ultimo_error  VARCHAR(255) NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  enviado_en    DATETIME NULL,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE avisos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT UNSIGNED NOT NULL,
  reparacion_id INT UNSIGNED NULL,
  mensaje       VARCHAR(255) NOT NULL,
  leido         TINYINT(1) NOT NULL DEFAULT 0,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_actividad (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT UNSIGNED NULL,
  tipo        VARCHAR(40) NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  ip          VARCHAR(45) NOT NULL,
  fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_log_fecha (fecha),
  INDEX idx_log_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parametros (
  clave       VARCHAR(60) NOT NULL PRIMARY KEY,
  valor       VARCHAR(255) NOT NULL,
  descripcion VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
