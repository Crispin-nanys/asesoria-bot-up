<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../conexion.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['error' => 'No hay conexión válida a MySQL'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idAlumno = (int)($_SESSION['id_usuario'] ?? 0);

$sql = "
  SELECT
    h.id_horario AS id,
    m.nombre AS materia,
    u.nombre AS profesor,
    h.modalidad,
    DATE_FORMAT(h.fecha, '%a %e %b') AS dia,
    CONCAT(TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', TIME_FORMAT(h.hora_fin, '%H:%i')) AS hora,
    h.lugar_enlace AS salon,
    h.cupo AS cupoMax,
    COUNT(c.id_cita) AS cupoActual,
    MAX(CASE WHEN c.id_alumno = ? AND c.estado <> 'cancelada' THEN 1 ELSE 0 END) AS reservada,
    MAX(CASE WHEN c.id_alumno = ? AND c.estado <> 'cancelada' THEN COALESCE(c.tema, '') ELSE '' END) AS tema,
    h.lugar_enlace AS link
  FROM horarios h
  INNER JOIN materias m ON h.id_materia = m.id_materia
  INNER JOIN usuarios_1 u ON h.id_asesor = u.id_usuario
  LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
  GROUP BY h.id_horario, m.nombre, u.nombre, h.modalidad, h.fecha, h.hora_inicio, h.hora_fin, h.lugar_enlace, h.cupo
  ORDER BY h.fecha ASC, h.hora_inicio ASC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al preparar consulta: ' . $conn->error], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt->bind_param("ii", $idAlumno, $idAlumno);
$stmt->execute();
$result = $stmt->get_result();

$filas = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $filas[] = [
            'id'         => (int)$row['id'],
            'materia'    => $row['materia'],
            'profesor'   => $row['profesor'],
            'modalidad'  => $row['modalidad'],
            'dia'        => $row['dia'],
            'hora'       => $row['hora'],
            'salon'      => $row['salon'] ?? '',
            'cupoActual' => (int)$row['cupoActual'],
            'cupoMax'    => (int)$row['cupoMax'],
            'reservada'  => (bool)$row['reservada'],
            'tema'       => $row['tema'] ?? '',
            'link'       => $row['link'] ?? ''
        ];
    }
}

echo json_encode($filas, JSON_UNESCAPED_UNICODE);