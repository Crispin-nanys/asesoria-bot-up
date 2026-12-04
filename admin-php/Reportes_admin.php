<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$resumen = [
    'usuarios' => 0,
    'materias' => 0,
    'horarios' => 0,
    'citas_activas' => 0,
    'citas_canceladas' => 0,
];
$detalleCitas = [];

if (isset($conn) && ($conn instanceof mysqli)) {
    $resumen['usuarios'] = (int)($conn->query("SELECT COUNT(*) AS total FROM usuarios_1")->fetch_assoc()['total'] ?? 0);
    $resumen['materias'] = (int)($conn->query("SELECT COUNT(*) AS total FROM materias")->fetch_assoc()['total'] ?? 0);
    $resumen['horarios'] = (int)($conn->query("SELECT COUNT(*) AS total FROM horarios")->fetch_assoc()['total'] ?? 0);
    $resumen['citas_activas'] = (int)($conn->query("SELECT COUNT(*) AS total FROM citas WHERE estado <> 'cancelada'")->fetch_assoc()['total'] ?? 0);
    $resumen['citas_canceladas'] = (int)($conn->query("SELECT COUNT(*) AS total FROM citas WHERE estado = 'cancelada'")->fetch_assoc()['total'] ?? 0);

    $sql = "
      SELECT c.id_cita, m.nombre AS materia, u.nombre AS alumno, c.tema, c.estado, h.fecha
      FROM citas c
      INNER JOIN horarios h ON c.id_horario = h.id_horario
      INNER JOIN materias m ON h.id_materia = m.id_materia
      INNER JOIN usuarios_1 u ON c.id_alumno = u.id_usuario
      ORDER BY c.id_cita DESC
    ";
    $q = $conn->query($sql);
    if ($q) {
        $detalleCitas = $q->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reportes - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Inicio_admin.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_admin.php" class="nav-btn">Inicio</a>
        <a href="Materias_admin.php" class="nav-btn">Materias</a>
        <a href="Reportes_admin.php" class="nav-btn nav-btn-active">Reportes</a>
        <a href="Registro_admin.php" class="nav-btn">Registro</a>
        <a href="../login-php/logout.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="inicio-contenido">
      <p class="periodo-texto">
        <strong>Usuarios:</strong> <?php echo $resumen['usuarios']; ?> &nbsp;|&nbsp;
        <strong>Materias:</strong> <?php echo $resumen['materias']; ?> &nbsp;|&nbsp;
        <strong>Horarios:</strong> <?php echo $resumen['horarios']; ?> &nbsp;|&nbsp;
        <strong>Citas activas:</strong> <?php echo $resumen['citas_activas']; ?> &nbsp;|&nbsp;
        <strong>Canceladas:</strong> <?php echo $resumen['citas_canceladas']; ?>
      </p>

      <section class="tarjetas-acceso">
        <?php if (empty($detalleCitas)): ?>
          <article class="tarjeta-acceso">
            <h2 class="tarjeta-titulo">Sin citas registradas</h2>
          </article>
        <?php else: ?>
          <?php foreach ($detalleCitas as $cita): ?>
            <article class="tarjeta-acceso">
              <h2 class="tarjeta-titulo"><?php echo htmlspecialchars($cita['materia'], ENT_QUOTES, 'UTF-8'); ?></h2>
              <p><strong>Alumno:</strong> <?php echo htmlspecialchars($cita['alumno'], ENT_QUOTES, 'UTF-8'); ?></p>
              <p><strong>Tema:</strong> <?php echo htmlspecialchars($cita['tema'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
              <p><strong>Estado:</strong> <?php echo htmlspecialchars($cita['estado'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($cita['fecha'], ENT_QUOTES, 'UTF-8'); ?>)</p>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </main>
  </div>
</body>
</html>