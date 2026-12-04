<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../conexion.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error de conexión a la base de datos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idAlumno = (int)($_SESSION['id_usuario'] ?? 0);
if ($idAlumno <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada. Inicia sesión nuevamente.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$accion    = trim((string)($input['accion'] ?? ''));
$idHorario = (int)($input['id_horario'] ?? 0);
$tema      = trim((string)($input['tema'] ?? ''));

if ($idHorario <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Horario no válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($accion === 'reservar') {
    if ($tema === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'Escribe el tema de tu asesoría.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Verificar si ya tiene cita activa en este horario
    $stmtCheck = $conn->prepare("SELECT id_cita FROM citas WHERE id_horario = ? AND id_alumno = ? AND estado <> 'cancelada' LIMIT 1");
    $stmtCheck->bind_param("ii", $idHorario, $idAlumno);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    if ($resCheck && $resCheck->num_rows > 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Ya tienes una cita activa en este horario.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Verificar cupo disponible en horarios
    $stmtCupo = $conn->prepare("
        SELECT h.cupo AS cupoMax, COUNT(c.id_cita) AS cupoActual
        FROM horarios h
        LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
        WHERE h.id_horario = ?
        GROUP BY h.id_horario, h.cupo
    ");
    $stmtCupo->bind_param("i", $idHorario);
    $stmtCupo->execute();
    $horarioData = $stmtCupo->get_result()->fetch_assoc();

    if (!$horarioData) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'mensaje' => 'El horario no existe.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int)$horarioData['cupoActual'] >= (int)$horarioData['cupoMax']) {
        echo json_encode(['ok' => false, 'mensaje' => 'No hay cupo disponible en este horario.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtIns = $conn->prepare("INSERT INTO citas (id_horario, id_alumno, tema, estado) VALUES (?, ?, ?, 'confirmada')");
    $stmtIns->bind_param("iis", $idHorario, $idAlumno, $tema);

    if ($stmtIns->execute()) {
        echo json_encode(['ok' => true, 'mensaje' => 'Cita reservada correctamente.'], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'No se pudo guardar la cita.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($accion === 'editar') {
    if ($tema === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'mensaje' => 'El tema no puede quedar vacío.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtUpd = $conn->prepare("UPDATE citas SET tema = ? WHERE id_horario = ? AND id_alumno = ? AND estado <> 'cancelada'");
    $stmtUpd->bind_param("sii", $tema, $idHorario, $idAlumno);

    if ($stmtUpd->execute() && $stmtUpd->affected_rows > 0) {
        echo json_encode(['ok' => true, 'mensaje' => 'Tema de la cita actualizado.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'No se encontró una cita activa para editar.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($accion === 'cancelar') {
    $stmtCan = $conn->prepare("UPDATE citas SET estado = 'cancelada' WHERE id_horario = ? AND id_alumno = ? AND estado <> 'cancelada'");
    $stmtCan->bind_param("ii", $idHorario, $idAlumno);

    if ($stmtCan->execute() && $stmtCan->affected_rows > 0) {
        echo json_encode(['ok' => true, 'mensaje' => 'Cita cancelada.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'No se encontró una cita activa para cancelar.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'mensaje' => 'Acción no reconocida.'], JSON_UNESCAPED_UNICODE);