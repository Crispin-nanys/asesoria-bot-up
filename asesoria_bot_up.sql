-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-12-2026 a las 09:48:17
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `asesoria_bot_up`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asesor_materia`
--

CREATE TABLE `asesor_materia` (
  `id_asesor` int(10) UNSIGNED NOT NULL,
  `id_materia` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `asesor_materia`
--

INSERT INTO `asesor_materia` (`id_asesor`, `id_materia`) VALUES
(16, 1),
(16, 2),
(16, 3),
(17, 4),
(17, 5),
(18, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id_cita` int(10) UNSIGNED NOT NULL,
  `id_horario` int(10) UNSIGNED NOT NULL,
  `id_alumno` int(10) UNSIGNED NOT NULL,
  `tema` varchar(200) DEFAULT NULL,
  `estado` varchar(30) NOT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id_cita`, `id_horario`, `id_alumno`, `tema`, `estado`, `observaciones`) VALUES
(1, 1, 1, 'Funciones y paso de parámetros en C\r\nArreglos y ciclos for en C++', 'confirmada', 'revisión de ejercicio práctico antes de la entrega en Laboratorio 1'),
(2, 2, 1, 'Arreglos y Ciclos en C++', 'cancelada', NULL),
(3, 1, 12, 'hbhubiyb', 'cancelada', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios`
--

CREATE TABLE `horarios` (
  `id_horario` int(10) UNSIGNED NOT NULL,
  `id_asesor` int(10) UNSIGNED NOT NULL,
  `id_materia` int(10) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `modalidad` varchar(30) NOT NULL,
  `lugar_enlace` varchar(200) DEFAULT NULL,
  `cupo` int(11) NOT NULL DEFAULT 1,
  `estado` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `horarios`
--

INSERT INTO `horarios` (`id_horario`, `id_asesor`, `id_materia`, `fecha`, `hora_inicio`, `hora_fin`, `modalidad`, `lugar_enlace`, `cupo`, `estado`) VALUES
(1, 2, 1, '2026-12-07', '10:00:00', '11:00:00', 'Presencial', 'Laboratorio 1', 10, 'disponible'),
(2, 16, 3, '2026-12-07', '12:00:00', '13:00:00', 'Presencial', 'Laboratorio 2', 8, 'disponible'),
(3, 17, 4, '2026-12-08', '09:00:00', '10:00:00', 'Virtual', 'https://meet.google.com/asesoria-bd-up', 12, 'disponible'),
(4, 17, 5, '2026-12-08', '11:00:00', '12:00:00', 'Presencial', 'Aula Magna B', 10, 'disponible'),
(5, 18, 6, '2026-12-09', '14:00:00', '15:00:00', 'Virtual', 'https://meet.google.com/asesoria-ads-up', 6, 'disponible');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materias`
--

CREATE TABLE `materias` (
  `id_materia` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `materias`
--

INSERT INTO `materias` (`id_materia`, `nombre`) VALUES
(1, 'Fundamentos de Programacion'),
(2, 'Fundamentos de Programacion'),
(3, 'Estructuras de Datos'),
(4, 'Bases de Datos'),
(5, 'Desarrollo de Aplicaciones Web'),
(6, 'Analisis y Diseno de Software');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_1`
--

CREATE TABLE `usuarios_1` (
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `matricula` varchar(30) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` varchar(30) NOT NULL,
  `telegramchat` varchar(80) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `usuarios_1`
--

INSERT INTO `usuarios_1` (`id_usuario`, `nombre`, `matricula`, `contrasena`, `rol`, `telegramchat`) VALUES
(1, 'Juanito Perez Gomez', '180123', 'Prueba1234', 'alumno', NULL),
(2, 'Norberto Galvan Alvarado', '200001', 'asesor0001', 'asesor', NULL),
(12, 'Camila Herrera Soto', '180124', 'Prueba1234', 'alumno', NULL),
(13, 'Diego Alejandro Ruiz', '180125', 'Prueba1234', 'alumno', NULL),
(14, 'Valeria Mendoza Ortiz', '180126', 'Prueba1234', 'alumno', NULL),
(15, 'Mateo Castellanos Vera', '180127', 'Prueba1234', 'alumno', NULL),
(16, 'Norberto Galvan Alvarado', '210010', 'Prueba1234', 'maestro', NULL),
(17, 'Elena Patricia Rios', '210011', 'Prueba1234', 'maestro', NULL),
(18, 'Carlos Humberto Trejo', '210012', 'Prueba1234', 'maestro', NULL),
(19, 'Admin Coordinacion TI', '900001', 'Prueba1234', 'admin', NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asesor_materia`
--
ALTER TABLE `asesor_materia`
  ADD PRIMARY KEY (`id_asesor`,`id_materia`),
  ADD KEY `fk_am_materia` (`id_materia`);

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `fk_citas_horario` (`id_horario`),
  ADD KEY `fk_citas_alumno` (`id_alumno`);

--
-- Indices de la tabla `horarios`
--
ALTER TABLE `horarios`
  ADD PRIMARY KEY (`id_horario`),
  ADD KEY `fk_horarios_asesor` (`id_asesor`),
  ADD KEY `fk_horarios_materia` (`id_materia`);

--
-- Indices de la tabla `materias`
--
ALTER TABLE `materias`
  ADD PRIMARY KEY (`id_materia`);

--
-- Indices de la tabla `usuarios_1`
--
ALTER TABLE `usuarios_1`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `matricula` (`matricula`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id_cita` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `horarios`
--
ALTER TABLE `horarios`
  MODIFY `id_horario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `materias`
--
ALTER TABLE `materias`
  MODIFY `id_materia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `usuarios_1`
--
ALTER TABLE `usuarios_1`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asesor_materia`
--
ALTER TABLE `asesor_materia`
  ADD CONSTRAINT `fk_am_asesor` FOREIGN KEY (`id_asesor`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_am_materia` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`id_materia`) ON DELETE CASCADE;

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `fk_citas_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_citas_horario` FOREIGN KEY (`id_horario`) REFERENCES `horarios` (`id_horario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `horarios`
--
ALTER TABLE `horarios`
  ADD CONSTRAINT `fk_horarios_asesor` FOREIGN KEY (`id_asesor`) REFERENCES `usuarios_1` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_horarios_materia` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`id_materia`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
