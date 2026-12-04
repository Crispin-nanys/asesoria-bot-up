<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$idMaestro = (int)($_SESSION['id_usuario'] ?? 0);
$filasAgenda = [];

if (isset($conn) && ($conn instanceof mysqli)) {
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
    ";

    if ($idMaestro > 0) {
        $sql .= " WHERE h.id_asesor = ?";
    }

    $sql .= "
      GROUP BY h.id_horario, m.nombre, h.modalidad, h.fecha, h.hora_inicio, h.hora_fin, h.lugar_enlace, h.cupo
      ORDER BY h.fecha ASC, h.hora_inicio ASC
    ";

    if ($idMaestro > 0) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $idMaestro);
            $stmt->execute();
            $res = $stmt->get_result();
            $filasAgenda = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        }
    } else {
        $resultado = $conn->query($sql);
        $filasAgenda = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }
}

$porMateria = [];
foreach ($filasAgenda as $row) {
    $nombreMat = trim((string)($row['materia'] ?? 'Sin materia'));
    $porMateria[$nombreMat][] = $row;
}

$materiasDisponibles = array_keys($porMateria);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi agenda - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Mi_agenda_maestro.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_maestro.php" class="nav-btn">Inicio</a>
        <a href="Mi_agenda_maestro.php" class="nav-btn nav-btn-active">Mi agenda</a>
        <a href="Asistencia_maestro.php" class="nav-btn">Asistencia</a>
        <a href="../login-php/logout.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="agenda-contenido">
      <input type="checkbox" id="toggle-materias" class="toggle-materias">

      <?php foreach ($materiasDisponibles as $idx => $nomMat): ?>
        <input type="radio" name="materia_sel" id="mat-<?php echo $idx; ?>" class="radio-materia" <?php echo $idx === 0 ? 'checked' : ''; ?>>
      <?php endforeach; ?>

      <div class="barra-filtro">
        <label for="toggle-materias" class="btn-materias">
          <span>Materias</span>
          <span class="flecha-materias" aria-hidden="true">▾</span>
        </label>

        <?php foreach ($materiasDisponibles as $idx => $nomMat): ?>
          <span class="titulo-materia-actual titulo-mat-<?php echo $idx; ?>" style="<?php echo $idx === 0 ? 'display:inline;' : ''; ?>">
            <?php echo htmlspecialchars($nomMat, ENT_QUOTES, 'UTF-8'); ?>
          </span>
        <?php endforeach; ?>
      </div>

      <ul class="menu-materias">
        <?php foreach ($materiasDisponibles as $idx => $nomMat): ?>
          <li>
            <label for="mat-<?php echo $idx; ?>" class="opcion-materia" tabindex="0">
              <?php echo htmlspecialchars($nomMat, ENT_QUOTES, 'UTF-8'); ?>
            </label>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php if (empty($materiasDisponibles)): ?>
        <p class="mensaje-vacio">No hay asesorías registradas en tu agenda.</p>
      <?php else: ?>
        <?php foreach ($materiasDisponibles as $idx => $nomMat): ?>
          <section class="asesorias-lista lista-mat-<?php echo $idx; ?>" style="<?php echo $idx === 0 ? 'display:flex;' : ''; ?>">
            <?php foreach ($porMateria[$nomMat] as $item): ?>
              <?php
              $urlAsistencia = 'Asistencia_maestro.php?' . http_build_query([
                'id_horario' => (int)$item['id_horario'],
                'materia'    => $item['materia'],
                'dia'        => $item['dia'],
                'hora'       => $item['hora'],
                'salon'      => $item['salon'] ?? ''
              ]);
              ?>
              <article class="asesoria-item">
                <div class="asesoria-info">
                  <div class="asesoria-header">
                    <h2 class="asesoria-titulo"><?php echo htmlspecialchars($item['materia'], ENT_QUOTES, 'UTF-8'); ?></h2>
                  </div>
                  <p class="asesoria-modalidad"><strong>Modalidad:</strong> <?php echo htmlspecialchars($item['modalidad'], ENT_QUOTES, 'UTF-8'); ?></p>
                  <div class="asesoria-cuerpo">
                    <div class="asesoria-meta">
                      <span><strong>Día:</strong> <?php echo htmlspecialchars($item['dia'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <span><strong>Hora:</strong> <?php echo htmlspecialchars($item['hora'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <span><strong>Salón:</strong> <?php echo htmlspecialchars($item['salon'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                  </div>
                </div>

                <div class="asesoria-lado-derecho">
                  <span class="asesoria-cupo">Cupo: <?php echo (int)$item['cupo_actual']; ?>/<?php echo (int)$item['cupo_max']; ?></span>
                  <a href="<?php echo htmlspecialchars($urlAsistencia, ENT_QUOTES, 'UTF-8'); ?>" class="flecha-detalle" aria-label="Ir a asistencia de <?php echo htmlspecialchars($item['materia'], ENT_QUOTES, 'UTF-8'); ?>">▸</a>
                </div>
              </article>
            <?php endforeach; ?>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>

  <script>
    const toggleMaterias = document.getElementById('toggle-materias');
    const radiosMateria = document.querySelectorAll('.radio-materia');

    function actualizarVistaMateria() {
      radiosMateria.forEach((radio, idx) => {
        const titulo = document.querySelector(`.titulo-mat-${idx}`);
        const lista = document.querySelector(`.lista-mat-${idx}`);
        const activa = radio.checked;
        if (titulo) titulo.style.display = activa ? 'inline' : 'none';
        if (lista) lista.style.display = activa ? 'flex' : 'none';
      });
      if (toggleMaterias) toggleMaterias.checked = false;
    }

    radiosMateria.forEach((radio) => {
      radio.addEventListener('change', actualizarVistaMateria);
    });

    document.querySelectorAll('.opcion-materia').forEach((opcion) => {
      opcion.addEventListener('click', () => {
        requestAnimationFrame(actualizarVistaMateria);
      });
    });
  </script>
</body>
</html>