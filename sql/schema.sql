CREATE DATABASE IF NOT EXISTS `asesoria_bot_up`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `asesoria_bot_up`;

CREATE TABLE IF NOT EXISTS `usuarios_1` (
  `id_usuario` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `matricula` VARCHAR(30) NOT NULL UNIQUE,
  `contrasena` VARCHAR(255) NOT NULL,
  `rol` VARCHAR(30) NOT NULL,
  `telegramchat` VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `materias` (
  `id_materia` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `asesor_materia` (
  `id_asesor` INT UNSIGNED NOT NULL,
  `id_materia` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id_asesor`, `id_materia`),
  CONSTRAINT `fk_am_asesor` FOREIGN KEY (`id_asesor`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `fk_am_materia` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`id_materia`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `horarios` (
  `id_horario` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_asesor` INT UNSIGNED NOT NULL,
  `id_materia` INT UNSIGNED NOT NULL,
  `fecha` DATE NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_fin` TIME NOT NULL,
  `modalidad` VARCHAR(30) NOT NULL,
  `lugar_enlace` VARCHAR(200) NULL,
  `cupo` INT NOT NULL DEFAULT 1,
  `estado` VARCHAR(30) NOT NULL,
  CONSTRAINT `fk_horarios_asesor` FOREIGN KEY (`id_asesor`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `fk_horarios_materia` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`id_materia`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `citas` (
  `id_cita` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_horario` INT UNSIGNED NOT NULL,
  `id_alumno` INT UNSIGNED NOT NULL,
  `tema` VARCHAR(200) NULL,
  `estado` VARCHAR(30) NOT NULL,
  `observaciones` TEXT NULL,
  CONSTRAINT `fk_citas_horario` FOREIGN KEY (`id_horario`) REFERENCES `horarios` (`id_horario`) ON DELETE CASCADE,
  CONSTRAINT `fk_citas_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB;