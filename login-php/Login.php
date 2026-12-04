<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if ($usuario === '' || $contrasena === '') {
        $error = 'Por favor completa usuario (matrícula) y contraseña.';
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'Error de conexión con la base de datos.';
    } else {
        $sql = "SELECT id_usuario, nombre, matricula, contrasena, rol FROM usuarios_1 WHERE matricula = ? LIMIT 1";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $error = 'Error al consultar usuarios en la base de datos.';
        } else {
            $stmt->bind_param("s", $usuario);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();

            $valida = false;
            if ($fila) {
                $valida = password_verify($contrasena, $fila['contrasena']) || $contrasena === $fila['contrasena'];
            }

            if ($valida) {
                $rol = strtolower(trim((string)$fila['rol']));

                session_regenerate_id(true);
                $_SESSION['id_usuario'] = (int)$fila['id_usuario'];
                $_SESSION['nombre']     = $fila['nombre'];
                $_SESSION['matricula']  = $fila['matricula'];
                $_SESSION['rol']        = $rol;

                if ($rol === 'alumno' || $rol === 'estudiante') {
                    header('Location: ../alumno-php/vista_alumno.php');
                    exit;
                } elseif ($rol === 'maestro' || $rol === 'profesor' || $rol === 'asesor') {
                    header('Location: ../maestros-php/Inicio_maestro.php');
                    exit;
                } elseif ($rol === 'admin' || $rol === 'administrador') {
                    header('Location: ../admin-php/Inicio_admin.php');
                    exit;
                } else {
                    $error = 'El rol asignado a este usuario no tiene una vista configurada.';
                }
            } else {
                $error = 'Usuario o contraseña incorrectos.';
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
  <title>Iniciar sesión - Asesoría Bot UP</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>
  <main class="login-card">
    <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

    <form action="" method="POST" class="login-form">
      <input type="text" id="usuario" name="usuario" placeholder="Ingresa tu usuario" required>
      <input type="password" id="contrasena" name="contrasena" placeholder="Ingresa tu contraseña" required>

      <button type="submit" class="btn-login">Iniciar sesión</button>

      <?php if ($error !== ''): ?>
        <p style="color: #b91c1c; font-size: 15px; text-align: center;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
    </form>
  </main>
</body>
</html>