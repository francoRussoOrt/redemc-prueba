
CREATE TABLE IF NOT EXISTS personas (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(100)  NOT NULL,
    email           VARCHAR(254)  NOT NULL,
    telefono        CHAR(9)       NULL,
    fecha_insertado DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_personas_email (email),
    UNIQUE KEY uq_personas_telefono (telefono)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci;