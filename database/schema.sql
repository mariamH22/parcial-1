-- iTECH Contrataciones
-- Compatible con MySQL 8.x y MariaDB recientes.
-- Importar desde phpMyAdmin o con: mysql -u root -p < database/schema.sql

SET NAMES utf8mb4;
SET time_zone = '-05:00';

CREATE DATABASE IF NOT EXISTS itech_contrataciones
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE itech_contrataciones;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS vw_reporte_colaboradores;
DROP TABLE IF EXISTS perfiles_laborales;
DROP TABLE IF EXISTS colaboradores;
DROP TABLE IF EXISTS cat_ocupaciones;
DROP TABLE IF EXISTS cat_tipos_planilla;
DROP TABLE IF EXISTS cat_tipos_empleado;
DROP TABLE IF EXISTS cat_rutas;
DROP TABLE IF EXISTS cat_tipos_sangre;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE cat_tipos_sangre (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(5) NOT NULL,
    CONSTRAINT uq_tipo_sangre_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE cat_rutas (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    CONSTRAINT uq_ruta_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE cat_tipos_empleado (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    CONSTRAINT uq_tipo_empleado_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE cat_tipos_planilla (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(60) NOT NULL,
    CONSTRAINT uq_planilla_codigo UNIQUE (codigo),
    CONSTRAINT uq_planilla_nombre UNIQUE (nombre),
    CONSTRAINT chk_planilla_codigo CHECK (codigo BETWEEN 1 AND 4)
) ENGINE=InnoDB;

CREATE TABLE cat_ocupaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    CONSTRAINT uq_ocupacion_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE colaboradores (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identidad VARCHAR(20) NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    apellido VARCHAR(80) NOT NULL,
    edad TINYINT UNSIGNED NOT NULL,
    tipo_sangre_id SMALLINT UNSIGNED NOT NULL,
    sexo ENUM('F', 'M', 'O') NOT NULL,
    nacionalidad VARCHAR(80) NOT NULL,
    ruta_id SMALLINT UNSIGNED NOT NULL,
    email VARCHAR(120) NOT NULL,
    celular VARCHAR(15) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_colaborador_identidad UNIQUE (identidad),
    CONSTRAINT uq_colaborador_email UNIQUE (email),
    CONSTRAINT chk_colaborador_identidad CHECK (CHAR_LENGTH(identidad) BETWEEN 5 AND 20),
    CONSTRAINT chk_colaborador_nombre CHECK (CHAR_LENGTH(TRIM(nombre)) BETWEEN 2 AND 80),
    CONSTRAINT chk_colaborador_apellido CHECK (CHAR_LENGTH(TRIM(apellido)) BETWEEN 2 AND 80),
    CONSTRAINT chk_colaborador_edad CHECK (edad BETWEEN 18 AND 100),
    CONSTRAINT chk_colaborador_email CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT chk_colaborador_celular CHECK (CHAR_LENGTH(celular) BETWEEN 8 AND 15),
    CONSTRAINT chk_colaborador_activo CHECK (activo IN (0, 1)),

    CONSTRAINT fk_colaborador_sangre
        FOREIGN KEY (tipo_sangre_id) REFERENCES cat_tipos_sangre(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_colaborador_ruta
        FOREIGN KEY (ruta_id) REFERENCES cat_rutas(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE perfiles_laborales (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    tipo_empleado_id SMALLINT UNSIGNED NOT NULL,
    tipo_planilla_id SMALLINT UNSIGNED NOT NULL,
    ocupacion_id INT UNSIGNED NOT NULL,
    salario DECIMAL(12,2) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NULL,
    cargo_activo TINYINT(1) NOT NULL DEFAULT 1,
    empleado_activo TINYINT(1) NOT NULL DEFAULT 1,
    motivo_baja VARCHAR(255) NULL,
    perfil_activo_guard BIGINT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN cargo_activo = 1 THEN colaborador_id ELSE NULL END) VIRTUAL,
    firma_integridad TEXT NOT NULL,
    algoritmo_firma VARCHAR(30) NOT NULL DEFAULT 'SHA256withRSA',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_perfil_colaborador (colaborador_id),
    INDEX idx_perfil_estado (colaborador_id, cargo_activo),
    CONSTRAINT uq_un_perfil_activo UNIQUE (perfil_activo_guard),
    INDEX idx_perfil_fechas (fecha_inicio, fecha_fin),

    CONSTRAINT chk_perfil_salario CHECK (salario > 0),
    CONSTRAINT chk_perfil_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
    CONSTRAINT chk_perfil_cargo_activo CHECK (cargo_activo IN (0, 1)),
    CONSTRAINT chk_perfil_empleado_activo CHECK (empleado_activo IN (0, 1)),
    CONSTRAINT chk_perfil_estado CHECK (
        (cargo_activo = 1 AND empleado_activo = 1 AND fecha_fin IS NULL AND motivo_baja IS NULL)
        OR
        (cargo_activo = 0 AND empleado_activo = 0 AND fecha_fin IS NOT NULL AND motivo_baja IS NOT NULL)
    ),

    CONSTRAINT fk_perfil_colaborador
        FOREIGN KEY (colaborador_id) REFERENCES colaboradores(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_perfil_tipo_empleado
        FOREIGN KEY (tipo_empleado_id) REFERENCES cat_tipos_empleado(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_perfil_tipo_planilla
        FOREIGN KEY (tipo_planilla_id) REFERENCES cat_tipos_planilla(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_perfil_ocupacion
        FOREIGN KEY (ocupacion_id) REFERENCES cat_ocupaciones(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Refuerzo a nivel de BD: perfil_activo_guard vale colaborador_id solo para el
-- cargo vigente. La restricción UNIQUE permite varios NULL históricos, pero impide
-- dos perfiles activos para el mismo colaborador.

INSERT INTO cat_tipos_sangre (nombre) VALUES
    ('A+'), ('A-'), ('B+'), ('B-'), ('AB+'), ('AB-'), ('O+'), ('O-');

INSERT INTO cat_rutas (nombre) VALUES
    ('Panamá Este'), ('Panamá Oeste'), ('Panamá Norte');

INSERT INTO cat_tipos_empleado (nombre) VALUES
    ('Administrativo'), ('Operativo'), ('Técnico'), ('Gerencial');

INSERT INTO cat_tipos_planilla (codigo, nombre) VALUES
    (1, 'Permanente'),
    (2, 'Eventual'),
    (3, 'Interino'),
    (4, 'Servicios profesionales');

INSERT INTO cat_ocupaciones (nombre) VALUES
    ('Albañil'),
    ('Analista de datos'),
    ('Asistente administrativo'),
    ('Conductor'),
    ('Contador'),
    ('Desarrollador de software'),
    ('Electricista'),
    ('Ingeniero'),
    ('Jefe de proyecto'),
    ('Mecánico'),
    ('Secretaria'),
    ('Soporte técnico');

CREATE VIEW vw_reporte_colaboradores AS
SELECT
    c.id AS codigo_empleado,
    c.identidad,
    c.nombre,
    c.apellido,
    c.edad,
    c.sexo,
    c.nacionalidad,
    c.email,
    c.celular,
    c.activo AS colaborador_activo,
    ts.nombre AS tipo_sangre,
    r.nombre AS ruta,
    p.id AS perfil_id,
    p.tipo_empleado_id,
    p.tipo_planilla_id,
    p.ocupacion_id,
    p.salario,
    p.fecha_inicio,
    p.fecha_fin,
    p.cargo_activo,
    p.empleado_activo,
    p.motivo_baja,
    p.firma_integridad,
    p.algoritmo_firma,
    te.nombre AS tipo_empleado,
    tp.codigo AS planilla_codigo,
    tp.nombre AS tipo_planilla,
    o.nombre AS ocupacion
FROM colaboradores c
INNER JOIN cat_tipos_sangre ts ON ts.id = c.tipo_sangre_id
INNER JOIN cat_rutas r ON r.id = c.ruta_id
LEFT OUTER JOIN perfiles_laborales p ON p.colaborador_id = c.id
LEFT OUTER JOIN cat_tipos_empleado te ON te.id = p.tipo_empleado_id
LEFT OUTER JOIN cat_tipos_planilla tp ON tp.id = p.tipo_planilla_id
LEFT OUTER JOIN cat_ocupaciones o ON o.id = p.ocupacion_id;
