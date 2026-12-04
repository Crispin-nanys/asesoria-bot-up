<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$idMaestro = (int)($_SESSION['id_usuario'] ?? 0);
$asesoriasMaestro = [];

if (isset($conn) && ($conn instanceof mysqli)) {
    if ($idMaestro > 0) {
        $sql = "
          SELECT
            h.id_horario,
            m.nombre AS materia,
            h.modalidad,
            DATE_FORMAT(h.fecha, '%a %e %b') AS dia,
            CONCAT(TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', TIME_FORMAT(h.hora_fin, '%H:%i')) AS hora,
            h.lugar_enlace AS salon,
            h.cupo AS cupo_max,
            COUNT(c.id_cita) AS cupo_actual
          FROM horarios h
          INNER JOIN materias m ON h.id_materia = m.id_materia
          LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
          WHERE h.id_asesor = ?
          GROUP BY h.id_horario, m.nombre, h.modalidad, h.fecha, h.hora_inicio, h.hora_fin, h.lugar_enlace, h.cupo
          ORDER BY h.fecha ASC, h.hora_inicio ASC
        ";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $idMaestro);
            $stmt->execute();
            $res = $stmt->get_result();
            $asesoriasMaestro = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        }
    } else {
        $sql = "
          SELECT
            h.id_horario,
            m.nombre AS materia,
            h.modalidad,
            DATE_FORMAT(h.fecha, '%a %e %b') AS dia,
            CONCAT(TIME_FORMAT(h.hora_inicio, '%H:%i'), ' - ', TIME_FORMAT(h.hora_fin, '%H:%i')) AS hora,
            h.lugar_enlace AS salon,
            h.cupo AS cupo_max,
            COUNT(c.id_cita) AS cupo_actual
          FROM horarios h
          INNER JOIN materias m ON h.id_materia = m.id_materia
          LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
          GROUP BY h.id_horario, m.nombre, h.modalidad, h.fecha, h.hora_inicio, h.hora_fin, h.lugar_enlace, h.cupo
          ORDER BY h.fecha ASC, h.hora_inicio ASC
        ";
        $resultado = $conn->query($sql);
        $asesoriasMaestro = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inicio - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Inicio_maestro.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_maestro.php" class="nav-btn nav-btn-active">Inicio</a>
        <a href="Mi_agenda_maestro.php" class="nav-btn">Mi agenda</a>
        <a href="Asistencia_maestro.php" class="nav-btn">Asistencia</a>
        <a href="../login-php/Login.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <section class="asesorias-lista">
      <?php if (empty($asesoriasMaestro)): ?>
        <p class="mensaje-vacio">No hay asesorías registradas para este usuario.</p>
      <?php else: ?>
        <?php foreach ($asesoriasMaestro as $row): ?>
          <article class="asesoria-item">
            <div class="asesoria-header">
              <h2 class="asesoria-titulo"><?php echo htmlspecialchars($row['materia'], ENT_QUOTES, 'UTF-8'); ?></h2>
              <span class="asesoria-cupo">
                Cupo: <?php echo (int)$row['cupo_actual']; ?>/<?php echo (int)$row['cupo_max']; ?>
              </span>
            </div>
            <p class="asesoria-modalidad">
              <strong>Modalidad:</strong> <?php echo htmlspecialchars($row['modalidad'], ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <div class="asesoria-meta">
              <span><strong>Día:</strong> <?php echo htmlspecialchars($row['dia'], ENT_QUOTES, 'UTF-8'); ?></span>
              <span><strong>Hora:</strong> <?php echo htmlspecialchars($row['hora'], ENT_QUOTES, 'UTF-8'); ?></span>
              <span><strong>Salón:</strong> <?php echo htmlspecialchars($row['salon'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</body>
</html>