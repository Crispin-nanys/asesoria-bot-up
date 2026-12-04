<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$nombreAlumno =$_SESSION['nombre'] ?? 'Alumno';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Alumno - Asesoría Bot UP</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="app-container">
    <p class="role-title">Alumno — <?php echo htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8'); ?></p>

    <header class="header">
      <div class="logo-upslp" aria-label="Universidad Politécnica de San Luis Potosí">
        <span class="uni">UNIVERSIDAD</span>
        <span class="uni">POLITÉCNICA</span>
        <span class="line"></span>
        <span class="slp">DE SAN LUIS POTOSÍ</span>
      </div>

      <nav class="navbar">
        <button type="button" class="nav-btn active" data-view="inicio">Inicio</button>
        <button type="button" class="nav-btn" data-view="buscar">Asesorías</button>
        <button type="button" class="nav-btn" data-view="citas">Mis citas</button>
        <a href="../login-php/logout.php" class="nav-btn" style="text-decoration:none;">Salir</a>
      </nav>
    </header>

    <section id="view-inicio" class="view active">
      <div class="inicio-cards">
        <article class="action-card">
          <h2>Asesorías</h2>
          <button type="button" class="btn-green" id="btn-ir-buscar">Ver</button>
        </article>

        <article class="action-card">
          <h2>Mis citas</h2>
          <button type="button" class="btn-green" id="btn-ir-citas">Ver</button>
        </article>
      </div>

      <div class="avisos-box">
        <h3>Avisos</h3>
        <ul class="avisos-list">
          <li>Consulta los horarios disponibles, reserva indicando tu tema y revisa tus citas activas.</li>
        </ul>
      </div>
    </section>

    <section id="view-buscar" class="view">
      <div id="lista-asesorias" class="cards-list"></div>
    </section>

    <section id="view-citas" class="view">
      <div id="lista-mis-citas" class="cards-list"></div>
    </section>
  </div>

  <!-- Modal Reservar / Editar -->
  <div id="modal-cita" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-box">
      <p id="modal-cita-detalle" class="modal-detail"></p>
      <p id="modal-cita-pregunta" class="modal-question"></p>
      <input type="text" id="input-tema-cita" class="modal-input" placeholder="Escribe el tema de la asesoría">
      <div class="modal-buttons">
        <button type="button" id="btn-modal-cancelar-accion" class="btn-modal-no">Cancelar</button>
        <button type="button" id="btn-modal-confirmar-accion" class="btn-modal-si">Guardar</button>
      </div>
    </div>
  </div>

  <!-- Modal Confirmar Cancelación -->
  <div id="modal-confirmar-baja" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-box">
      <p id="modal-baja-detalle" class="modal-detail"></p>
      <p class="modal-question">¿Seguro que deseas cancelar esta cita?</p>
      <div class="modal-buttons">
        <button type="button" id="btn-baja-no" class="btn-modal-no">No</button>
        <button type="button" id="btn-baja-si" class="btn-modal-si">Sí</button>
      </div>
    </div>
  </div>

  <script src="app.js"></script>
</body>
</html>