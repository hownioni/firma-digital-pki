-- =====================================================================
--  Sistema de Firma Digital interna (PKI de un solo nivel)
--  Script de creación de la base de datos — MariaDB / MySQL (InnoDB)
--
--  Regla de diseño: NINGUNA tabla tiene columnas para llaves privadas.
--  Solo se guardan datos públicos: certificados, CSR, firmas y los datos
--  de identidad / solicitudes.
-- =====================================================================

DROP DATABASE IF EXISTS firma_digital;
CREATE DATABASE firma_digital
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE firma_digital;

-- ---------------------------------------------------------------------
--  administrador
--  Cada fila es un certificado raíz (autofirmado) emitido por el
--  administrador. Solo uno puede estar activo; al regenerar, el anterior
--  queda como historial (activo = 0) y deja de ser la raíz de confianza.
-- ---------------------------------------------------------------------
CREATE TABLE administrador (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nombre           VARCHAR(120)  NOT NULL COMMENT 'commonName (CN)',
  correo           VARCHAR(160)  NOT NULL COMMENT 'emailAddress',
  organizacion     VARCHAR(160)  NOT NULL COMMENT 'organizationName (O)',
  unidad           VARCHAR(120)  NOT NULL COMMENT 'organizationalUnitName (OU)',
  localidad        VARCHAR(120)  NOT NULL COMMENT 'localityName (L)',
  estado           VARCHAR(120)  NOT NULL COMMENT 'stateOrProvinceName (ST)',
  pais             CHAR(2)       NOT NULL COMMENT 'countryName (C)',
  certificado_pem  TEXT          NOT NULL COMMENT 'Certificado X.509 autofirmado (público)',
  numero_serie     VARCHAR(64)   NOT NULL,
  huella_sha256    CHAR(64)      NOT NULL COMMENT 'Huella SHA-256 del certificado (hex)',
  valido_desde     DATETIME      NOT NULL,
  valido_hasta     DATETIME      NOT NULL,
  activo           TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_administrador_huella (huella_sha256),
  KEY idx_administrador_activo (activo)
) ENGINE = InnoDB COMMENT = 'Certificados raíz de la autoridad certificadora interna';

-- ---------------------------------------------------------------------
--  usuario
--  Datos de identidad de cada titular. El correo lo identifica.
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nombre           VARCHAR(120)  NOT NULL COMMENT 'commonName (CN)',
  correo           VARCHAR(160)  NOT NULL COMMENT 'emailAddress',
  organizacion     VARCHAR(160)  NOT NULL,
  unidad           VARCHAR(120)  NOT NULL,
  localidad        VARCHAR(120)  NOT NULL,
  estado           VARCHAR(120)  NOT NULL,
  pais             CHAR(2)       NOT NULL,
  creado_en        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuario_correo (correo)
) ENGINE = InnoDB COMMENT = 'Titulares de certificados de usuario';

-- ---------------------------------------------------------------------
--  certificado_usuario
--  Ciclo de vida de un certificado de usuario:
--    pendiente   -> el usuario generó su CSR; espera la firma del admin
--    emitido     -> el admin firmó el CSR; certificado_pem ya existe
--    rechazado   -> el admin rechazó el CSR
--    reemplazado -> el usuario regeneró su par de llaves
--  administrador_id indica QUÉ certificado raíz firmó (NULL si aún no).
-- ---------------------------------------------------------------------
CREATE TABLE certificado_usuario (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED  NOT NULL,
  administrador_id INT UNSIGNED  NULL,
  csr_pem          TEXT          NOT NULL COMMENT 'Certificate Signing Request (público)',
  certificado_pem  TEXT          NULL     COMMENT 'Certificado firmado por el admin',
  numero_serie     VARCHAR(64)   NULL,
  huella_sha256    CHAR(64)      NULL,
  estado           ENUM('pendiente','emitido','rechazado','reemplazado')
                                 NOT NULL DEFAULT 'pendiente',
  creado_en        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  emitido_en       DATETIME      NULL,
  PRIMARY KEY (id),
  KEY idx_certificado_estado (estado),
  CONSTRAINT fk_certificado_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuario (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_certificado_administrador
    FOREIGN KEY (administrador_id) REFERENCES administrador (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB COMMENT = 'CSR y certificados de usuario firmados por el admin';

-- ---------------------------------------------------------------------
--  solicitud_empleo
--  Solicitud firmada por un usuario. Guarda una copia del certificado
--  que la acompañó: la verificación se hace contra ese certificado, no
--  contra el que el usuario tenga "hoy" en el sistema.
--  usuario_id se enlaza por el correo del certificado (puede ser NULL si
--  el certificado trae un correo que no está registrado).
-- ---------------------------------------------------------------------
CREATE TABLE solicitud_empleo (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED  NULL,
  nombre           VARCHAR(120)  NOT NULL,
  correo           VARCHAR(160)  NOT NULL,
  telefono         VARCHAR(30)   NOT NULL,
  puesto           VARCHAR(120)  NOT NULL,
  experiencia      TEXT          NOT NULL,
  fecha_firma      DATETIME      NOT NULL COMMENT 'Forma parte de la cadena original',
  cadena_original  TEXT          NOT NULL COMMENT 'Texto exacto que se firmó',
  firma_hex        TEXT          NOT NULL COMMENT 'Firma RSA-SHA512 en hexadecimal',
  certificado_pem  TEXT          NOT NULL COMMENT 'Certificado que acompañó a la firma',
  creado_en        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_solicitud_correo (correo),
  CONSTRAINT fk_solicitud_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuario (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB COMMENT = 'Solicitudes de empleo firmadas digitalmente';
