-- Convención de campos: tabla_dato_entidad
-- Ejemplo: vehi_cod_clien = en vehículos, el código del cliente.

CREATE DATABASE insurtech CHARACTER SET utf8mb4;
USE insurtech;

-- ---------------------------------------------------------------
-- Configuración de la tarifa
-- ---------------------------------------------------------------

-- Estados de la verificación del auto
CREATE TABLE insueverif (
    everif_cod_everif INT          PRIMARY KEY,  -- Código
    everif_nom_everif VARCHAR(100) NOT NULL      -- Nombre
);

INSERT INTO insueverif VALUES
(1, 'COTIZA'),
(2, 'INSPECCION'),
(3, 'NO_ASEGURABLE'),
(4, 'DERIVA_ASESOR');

-- Tasas por antigüedad del auto
CREATE TABLE insutasat (
    tasat_cod_tasat  INT AUTO_INCREMENT PRIMARY KEY,  -- Código
    tasat_ani_desde  TINYINT      NOT NULL,           -- Antigüedad desde, en años
    tasat_ani_hasta  TINYINT      NULL,               -- Antigüedad hasta, NULL si no tiene límite
    tasat_por_tasa   DECIMAL(5,2) NULL,               -- Porcentaje, NULL si no se cotiza en línea
    tasat_cod_everif INT          NOT NULL,           -- Qué se hace con el auto
    FOREIGN KEY (tasat_cod_everif) REFERENCES insueverif (everif_cod_everif)
);

INSERT INTO insutasat (tasat_ani_desde, tasat_ani_hasta, tasat_por_tasa, tasat_cod_everif) VALUES
(0,  5,    3.20, 1),
(6,  10,   4.10, 1),
(11, 15,   NULL, 2),
(16, NULL, NULL, 3);

-- Valor asegurado que se acepta en línea
CREATE TABLE insuvalasg (
    valasg_cod_valasg INT AUTO_INCREMENT PRIMARY KEY,  -- Código
    valasg_val_min    DECIMAL(10,2) NOT NULL,          -- Valor mínimo en USD
    valasg_val_max    DECIMAL(10,2) NOT NULL           -- Valor máximo en USD
);

INSERT INTO insuvalasg (valasg_val_min, valasg_val_max) VALUES
(8000.00, 60000.00);

-- Tipos de rubro
CREATE TABLE insutrubro (
    trubro_cod_trubro INT          PRIMARY KEY,  -- Código
    trubro_nom_trubro VARCHAR(100) NOT NULL      -- Nombre
);

INSERT INTO insutrubro VALUES
(1, 'PORCENTAJE'),
(2, 'FIJO');

-- Recargos, contribuciones, derechos e IVA
CREATE TABLE insurubros (
    rubros_cod_rubros INT           PRIMARY KEY,      -- Código
    rubros_nom_rubros VARCHAR(100)  NOT NULL UNIQUE,  -- Nombre con el que se busca en el código
    rubros_cod_trubro INT           NOT NULL,         -- Tipo: porcentaje o fijo
    rubros_val_rubros DECIMAL(10,2) NOT NULL,         -- Porcentaje o monto en USD, según el tipo
    FOREIGN KEY (rubros_cod_trubro) REFERENCES insutrubro (trubro_cod_trubro)
);

INSERT INTO insurubros VALUES
(1, 'RECARGO_COMERCIAL', 1, 25.00),
(2, 'DEDUCIBLE_BAJO',    1, 8.00),
(3, 'CONTRIBUCION_1',    1, 3.50),
(4, 'CONTRIBUCION_2',    1, 0.50),
(5, 'DERECHOS_EMISION',  2, 3.00),
(6, 'PRIMA_MINIMA',      2, 250.00),
(7, 'IVA',               1, 15.00);

-- ---------------------------------------------------------------
-- Negocio
-- ---------------------------------------------------------------

-- Estados de la cotización
CREATE TABLE insuecotiz (
    ecotiz_cod_ecotiz INT          PRIMARY KEY,  -- Código
    ecotiz_nom_ecotiz VARCHAR(100) NOT NULL      -- Nombre
);

INSERT INTO insuecotiz VALUES
(1, 'COTIZADA'),
(2, 'EN_INSPECCION'),
(3, 'RECHAZADA'),
(4, 'EMITIENDO'),
(5, 'EMITIDA'),
(6, 'ERROR');

-- Clientes
CREATE TABLE insuclien (
    clien_cod_clien INT AUTO_INCREMENT PRIMARY KEY,  -- Código
    clien_ced_clien CHAR(10)     NOT NULL UNIQUE,    -- Cédula
    clien_nom_clien VARCHAR(100) NOT NULL,           -- Nombres
    clien_ape_clien VARCHAR(100) NOT NULL,           -- Apellidos
    clien_cor_clien VARCHAR(100) NOT NULL            -- Correo
);

-- Vehículos de los clientes
CREATE TABLE insuvehi (
    vehi_cod_vehi  INT AUTO_INCREMENT PRIMARY KEY,  -- Código
    vehi_cod_clien INT          NOT NULL,           -- Dueño del auto
    vehi_mar_vehi  VARCHAR(100) NOT NULL,           -- Marca
    vehi_mod_vehi  VARCHAR(100) NOT NULL,           -- Modelo
    vehi_ani_vehi  SMALLINT     NOT NULL,           -- Año
    UNIQUE (vehi_cod_clien, vehi_mar_vehi, vehi_mod_vehi, vehi_ani_vehi),
    FOREIGN KEY (vehi_cod_clien) REFERENCES insuclien (clien_cod_clien)
);

-- Cotizaciones
CREATE TABLE insucotiz (
    cotiz_cod_cotiz  CHAR(8)       PRIMARY KEY,                 -- Código aleatorio con letras y números
    cotiz_cod_vehi   INT           NOT NULL,                    -- Auto cotizado
    cotiz_cod_ecotiz INT           NOT NULL,                    -- Estado de la cotización

    cotiz_val_aseg   DECIMAL(10,2) NOT NULL,                    -- Valor asegurado en USD
    cotiz_uso_vehi   TINYINT       NOT NULL CHECK (cotiz_uso_vehi IN (1, 2)),   -- 1 particular, 2 comercial
    cotiz_tip_deduc  TINYINT       NOT NULL CHECK (cotiz_tip_deduc IN (1, 2)),  -- 1 estándar, 2 bajo

    -- NULL cuando no hubo precio
    cotiz_por_tasa   DECIMAL(5,2)  NULL,                        -- Tasa aplicada ese día
    cotiz_pri_neta   DECIMAL(10,2) NULL,                        -- Prima neta
    cotiz_val_total  DECIMAL(10,2) NULL,                        -- Total

    cotiz_mot_cotiz  VARCHAR(100)  NULL,                        -- Motivo de rechazo, inspección o error
    cotiz_num_poliz  VARCHAR(100)  NULL UNIQUE,                 -- Número de póliza
    cotiz_fec_acept  DATETIME      NOT NULL,                    -- Cuándo aceptó el uso de sus datos
    cotiz_fec_crea   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- Creación
    cotiz_fec_actu   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,  -- Último cambio

    FOREIGN KEY (cotiz_cod_vehi)   REFERENCES insuvehi (vehi_cod_vehi),
    FOREIGN KEY (cotiz_cod_ecotiz) REFERENCES insuecotiz (ecotiz_cod_ecotiz)
);

-- Detalle de la cotización: de dónde sale el total
CREATE TABLE insudcotiz (
    dcotiz_cod_cotiz  CHAR(8)       NOT NULL,  -- Cotización
    dcotiz_cod_rubros INT           NOT NULL,  -- Rubro cobrado
    dcotiz_val_base   DECIMAL(10,2) NULL,      -- Monto sobre el que se calculó, NULL si es fijo
    dcotiz_val_aplic  DECIMAL(10,2) NOT NULL,  -- Porcentaje o valor vigente ese día
    dcotiz_val_total  DECIMAL(10,2) NOT NULL,  -- Resultado en USD
    PRIMARY KEY (dcotiz_cod_cotiz, dcotiz_cod_rubros),
    FOREIGN KEY (dcotiz_cod_cotiz)  REFERENCES insucotiz (cotiz_cod_cotiz),
    FOREIGN KEY (dcotiz_cod_rubros) REFERENCES insurubros (rubros_cod_rubros)
);
