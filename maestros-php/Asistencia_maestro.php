<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$idMaestro = (int)($_SESSION['id_usuario'] ?? 0);
$idHorarioFiltro = (int)($_GET['id_horario'] ?? 0);
$registros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && ($conn instanceof mysqli)) {
    $asistenciasPost = $_POST['asistencia'] ?? [];
    if (is_array($asistenciasPost)) {
        $stmtUpd = $conn->prepare("UPDATE citas SET estado = ? WHERE id_cita = ?");
        if ($stmtUpd) {
            foreach ($asistenciasPost as $idCitaRaw => $estadoRaw) {
                $idCita = (int)$idCitaRaw;
                $estadoSel = trim((string)$estadoRaw);
                if ($idCita > 0 && in_array($estadoSel, ['asistio', 'falto'], true)) {
                    $stmtUpd->bind_param("si", $estadoSel, $idCita);
                    $stmtUpd->execute();
                }
            }
        }
    }
    $redir = 'Asistencia_maestro.php' . ($idHorarioFiltro > 0 ? '?id_horario=' . $idHorarioFiltro : '');
    header("Location: " . $redir);
    exit;
}

if (isset($conn) && ($conn instanceof mysqli)) {
    $sql = "
      SELECT
        c.id_cita,
        m.nombre AS materia,
        u.nombre AS alumno,
        u.matricula,
        c.tema,
        c.estado,
        DATE_FORMAT(h.fecha, '%a %e %b') AS dia,
        CONCAT(TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', TIME_FORMAT(h.hora_fin, '%H:%i')) AS hora,
        h.lugar_enlace AS salon
      FROM citas c
      INNER JOIN horarios h ON c.id_horario = h.id_horario
      INNER JOIN materias m ON h.id_materia = m.id_materia
      INNER JOIN usuarios_1 u ON c.id_alumno = u.id_usuario
      WHERE c.estado <> 'cancelada'
    ";

    $params = [];
    $types = "";

    if ($idMaestro > 0) {
        $sql .= " AND h.id_asesor = ?";
        $params[] = $idMaestro;
        $types .= "i";
    }

    if ($idHorarioFiltro > 0) {
        $sql .= " AND h.id_horario = ?";
        $params[] = $idHorarioFiltro;
        $types .= "i";
    }

    $sql .= " ORDER BY h.fecha ASC, h.hora_inicio ASC, u.nombre ASC";

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            $registros = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        }
    } else {
        $res = $conn->query($sql);
        $registros = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Asistencia - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Asistencia_maestro.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_maestro.php" class="nav-btn">Inicio</a>
        <a href="Mi_agenda_maestro.php" class="nav-btn">Mi agenda</a>
        <a href="Asistencia_maestro.php" class="nav-btn nav-btn-active">Asistencia</a>
        <a href="../login-php/logout.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="asistencia-contenido">
      <?php if (empty($registros)): ?>
        <p class="mensaje-vacio">
          No hay alumnos registrados en asesorías activas.
          <a href="Mi_agenda_maestro.php" class="enlace-agenda">Volver a Mi agenda</a>
        </p>
      <?php else: ?>
        <form method="POST" action="">
          <div class="asistencia-columnas-header">
            <div class="encabezado-checks">
              <span class="col-titulo">Asistió</span>
              <span class="col-titulo">Faltó</span>
            </div>
          </div>

          <section class="asistencia-lista">
            <?php foreach ($registros as $reg): ?>
              <?php $idCita = (int)$reg['id_cita']; ?>
              <article class="asistencia-item">
                <div class="asistencia-info">
                  <h2 class="asistencia-materia"><?php echo htmlspecialchars($reg['materia'], ENT_QUOTES, 'UTF-8'); ?></h2>
                  <div class="asistencia-linea-alumno">
                    <span><strong>Alumno:</strong> <?php echo htmlspecialchars($reg['alumno'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><strong>Matrícula:</strong> <?php echo htmlspecialchars($reg['matricula'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><strong>Tema:</strong> <?php echo htmlspecialchars($reg['tema'] ?? 'Sin tema', ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <div class="asistencia-linea-horario">
                    <span><strong>Día:</strong> <?php echo htmlspecialchars($reg['dia'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><strong>Hora:</strong> <?php echo htmlspecialchars($reg['hora'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><strong>Salón:</strong> <?php echo htmlspecialchars($reg['salon'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                </div>

                <div class="asistencia-controles">
                  <div class="celda-check">
                    <label class="check-box">
                      <input type="radio" name="asistencia[<?php echo $idCita; ?>]" value="asistio" <?php echo ($reg['estado'] === 'asistio') ? 'checked' : ''; ?>>
                      <span class="check-cuadro"></span>
                    </label>
                  </div>
                  <div class="celda-check">
                    <label class="check-box">
                      <input type="radio" name="asistencia[<?php echo $idCita; ?>]" value="falto" <?php echo ($reg['estado'] === 'falto') ? 'checked' : ''; ?>>
                      <span class="check-cuadro"></span>
                    </label>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </section>

          <div style="display:flex;justify-content:flex-end;margin-top:22px;">
            <button type="submit" class="nav-btn nav-btn-active" style="border:none;cursor:pointer;padding:10px 32px;">
              Guardar asistencia
            </button>
          </div>
        </form>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>