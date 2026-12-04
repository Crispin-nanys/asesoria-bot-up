<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && ($conn instanceof mysqli)) {
    $tipo = $_POST['tipo_registro'] ?? '';

    if ($tipo === 'materia') {
        $nombreMateria = trim($_POST['nombre_materia'] ?? '');
        if ($nombreMateria === '') {
            $error = 'Escribe el nombre de la materia.';
        } else {
            $stmt = $conn->prepare("INSERT INTO materias (nombre) VALUES (?)");
            if ($stmt) {
                $stmt->bind_param("s", $nombreMateria);
                if ($stmt->execute()) {
                    $mensaje = 'Materia registrada correctamente.';
                } else {
                    $error = 'No se pudo registrar la materia.';
                }
            }
        }
    } elseif ($tipo === 'usuario') {
        $nombre = trim($_POST['nombre_usuario'] ?? '');
        $matricula = trim($_POST['matricula_usuario'] ?? '');
        $contrasena = $_POST['contrasena_usuario'] ?? '';
        $rol = trim($_POST['rol_usuario'] ?? 'alumno');

        if ($nombre === '' || $matricula === '' || $contrasena === '') {
            $error = 'Completa nombre, matrícula y contraseña.';
        } else {
            $stmt = $conn->prepare("INSERT IGNORE INTO usuarios_1 (nombre, matricula, contrasena, rol) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $nombre, $matricula, $contrasena, $rol);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $mensaje = 'Usuario registrado correctamente.';
                } else {
                    $error = 'No se registró el usuario (verifica que la matrícula no esté duplicada).';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Inicio_admin.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_admin.php" class="nav-btn">Inicio</a>
        <a href="Materias_admin.php" class="nav-btn">Materias</a>
        <a href="Reportes_admin.php" class="nav-btn">Reportes</a>
        <a href="Registro_admin.php" class="nav-btn nav-btn-active">Registro</a>
        <a href="../login-php/logout.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="inicio-contenido">
      <?php if ($mensaje !== ''): ?>
        <p class="periodo-texto"><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <p class="periodo-texto" style="color: #b91c1c;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>

      <section class="tarjetas-acceso">
        <article class="tarjeta-acceso">
          <h2 class="tarjeta-titulo">Nueva Materia</h2>
          <form method="POST" action="">
            <input type="hidden" name="tipo_registro" value="materia">
            <input type="text" name="nombre_materia" placeholder="Nombre de la materia" required>
            <button type="submit" class="btn-tarjeta">Guardar materia</button>
          </form>
        </article>

        <article class="tarjeta-acceso">
          <h2 class="tarjeta-titulo">Nuevo Usuario</h2>
          <form method="POST" action="">
            <input type="hidden" name="tipo_registro" value="usuario">
            <input type="text" name="nombre_usuario" placeholder="Nombre completo" required>
            <input type="text" name="matricula_usuario" placeholder="Matrícula" required>
            <input type="password" name="contrasena_usuario" placeholder="Contraseña" required>
            <select name="rol_usuario">
              <option value="alumno">alumno</option>
              <option value="maestro">maestro</option>
              <option value="admin">admin</option>
            </select>
            <button type="submit" class="btn-tarjeta">Guardar usuario</button>
          </form>
        </article>
      </section>
    </main>
  </div>
</body>
</html>