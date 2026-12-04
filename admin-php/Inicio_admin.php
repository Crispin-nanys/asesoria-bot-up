<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$nombreAdmin = $_SESSION['nombre'] ?? 'Administrador';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inicio - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Inicio_admin.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_admin.php" class="nav-btn nav-btn-active">Inicio</a>
        <a href="Materias_admin.php" class="nav-btn">Materias</a>
        <a href="Reportes_admin.php" class="nav-btn">Reportes</a>
        <a href="Registro_admin.php" class="nav-btn">Registro</a>
        <a href="../login-php/Login.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="inicio-contenido">
      <p class="periodo-texto">
        <strong>Periodo:</strong> Septiembre - Diciembre 2026 &nbsp;|&nbsp;
        <strong>Admin:</strong> <?php echo htmlspecialchars($nombreAdmin, ENT_QUOTES, 'UTF-8'); ?>
      </p>

      <section class="tarjetas-acceso">
        <article class="tarjeta-acceso">
          <h2 class="tarjeta-titulo">Materias Registradas</h2>
          <a href="Materias_admin.php" class="btn-tarjeta">Ir a materias</a>
        </article>

        <article class="tarjeta-acceso">
          <h2 class="tarjeta-titulo">Reportes</h2>
          <a href="Reportes_admin.php" class="btn-tarjeta">Ir a Reportes</a>
        </article>
      </section>
    </main>
  </div>
</body>
</html>