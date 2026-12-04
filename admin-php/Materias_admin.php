<?php
session_start();
require_once __DIR__ . '/../conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && ($conn instanceof mysqli)) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $materia = trim($_POST['materia'] ?? '');
        if ($materia !== '') {
            $stmt = $conn->prepare("INSERT INTO materias (nombre) VALUES (?)");
            if ($stmt) {
                $stmt->bind_param("s", $materia);
                $stmt->execute();
            }
        }
    } elseif ($accion === 'editar') {
        $id      = (int)($_POST['id'] ?? 0);
        $materia = trim($_POST['materia'] ?? '');
        if ($id > 0 && $materia !== '') {
            $stmt = $conn->prepare("UPDATE materias SET nombre = ? WHERE id_materia = ?");
            if ($stmt) {
                $stmt->bind_param("si", $materia, $id);
                $stmt->execute();
            }
        }
    } elseif ($accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM materias WHERE id_materia = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
            }
        }
    }

    header("Location: Materias_admin.php");
    exit;
}

$sql = "
  SELECT
    m.id_materia AS id,
    m.nombre AS materia,
    COALESCE(GROUP_CONCAT(u.nombre SEPARATOR ', '), 'Sin asignar') AS docente
  FROM materias m
  LEFT JOIN asesor_materia am ON m.id_materia = am.id_materia
  LEFT JOIN usuarios_1 u ON am.id_asesor = u.id_usuario
  GROUP BY m.id_materia, m.nombre
  ORDER BY m.id_materia ASC
";
$res = (isset($conn) && ($conn instanceof mysqli)) ? $conn->query($sql) : false;
$materiasBD = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Materias - Asesoría Bot UP</title>
  <link rel="stylesheet" href="Materias_admin.css">
</head>
<body>
  <div class="pantalla-completa">
    <header class="top-bar">
      <img src="UPSLP logo.png" alt="Universidad Politécnica de San Luis Potosí" class="logo-upslp">

      <nav class="nav-pill-bar">
        <a href="Inicio_admin.php" class="nav-btn">Inicio</a>
        <a href="Materias_admin.php" class="nav-btn nav-btn-active">Materias</a>
        <a href="Reportes_admin.php" class="nav-btn">Reportes</a>
        <a href="Registro_admin.php" class="nav-btn">Registro</a>
        <a href="../login-php/logout.php" class="nav-btn">Salir</a>
      </nav>
    </header>

    <main class="materias-contenido">
      <div class="barra-superior-materias">
        <p class="periodo-texto">
          <strong>Periodo:</strong> Septiembre - Diciembre 2026
        </p>

        <button type="button" id="btn-nueva-materia" class="btn-nueva-materia">
          Nueva Materia
        </button>
      </div>

      <section id="grid-materias" class="grid-materias">
        <?php if (empty($materiasBD)): ?>
          <p class="materia-dato">No hay materias registradas en la base de datos.</p>
        <?php else: ?>
          <?php foreach ($materiasBD as $mat): ?>
            <article class="tarjeta-materia" data-id="<?php echo (int)$mat['id']; ?>">
              <h2 class="materia-nombre"><?php echo htmlspecialchars($mat['materia'], ENT_QUOTES, 'UTF-8'); ?></h2>
              <p class="materia-dato"><strong>ID:</strong> <span class="valor-clave"><?php echo (int)$mat['id']; ?></span></p>
              <p class="materia-dato"><strong>Docente:</strong> <span class="valor-docente"><?php echo htmlspecialchars($mat['docente'], ENT_QUOTES, 'UTF-8'); ?></span></p>
              <div class="materia-acciones">
                <button type="button" class="btn-icono btn-editar" title="Editar materia" aria-label="Editar materia">✎</button>
                <button type="button" class="btn-icono btn-eliminar" title="Eliminar materia" aria-label="Eliminar materia">✕</button>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <!-- Modal Editar Materia -->
  <div id="modal-editar" class="modal-overlay oculto" role="dialog" aria-modal="true" aria-labelledby="titulo-modal-editar">
    <form id="form-editar" method="POST" action="Materias_admin.php" class="modal-caja">
      <input type="hidden" name="accion" value="editar">
      <input type="hidden" name="id" id="edit-id">

      <div class="campo-modal">
        <label for="edit-materia" id="titulo-modal-editar" class="label-modal">Materia</label>
        <input type="text" name="materia" id="edit-materia" class="input-modal" required>
      </div>

      <div class="botones-modal">
        <button type="submit" class="btn-modal btn-aceptar">Aceptar</button>
        <button type="button" id="cancelar-editar" class="btn-modal btn-cancelar">Cancelar</button>
      </div>
    </form>
  </div>

  <!-- Modal Nueva Materia -->
  <div id="modal-nueva" class="modal-overlay oculto" role="dialog" aria-modal="true" aria-labelledby="titulo-modal-nueva">
    <form id="form-nueva" method="POST" action="Materias_admin.php" class="modal-caja">
      <input type="hidden" name="accion" value="crear">

      <div class="campo-modal">
        <label for="nueva-materia" id="titulo-modal-nueva" class="label-modal">Materia</label>
        <input type="text" name="materia" id="nueva-materia" class="input-modal" required>
      </div>

      <div class="botones-modal">
        <button type="submit" class="btn-modal btn-aceptar">Aceptar</button>
        <button type="button" id="cancelar-nueva" class="btn-modal btn-cancelar">Cancelar</button>
      </div>
    </form>
  </div>

  <form id="form-eliminar" method="POST" action="Materias_admin.php" class="oculto">
    <input type="hidden" name="accion" value="eliminar">
    <input type="hidden" name="id" id="eliminar-id">
  </form>

  <script>
    const modalEditar = document.getElementById('modal-editar');
    const editId = document.getElementById('edit-id');
    const editMateria = document.getElementById('edit-materia');
    const cancelarEditar = document.getElementById('cancelar-editar');

    const btnNuevaMateria = document.getElementById('btn-nueva-materia');
    const modalNueva = document.getElementById('modal-nueva');
    const formNueva = document.getElementById('form-nueva');
    const nuevaMateria = document.getElementById('nueva-materia');
    const cancelarNueva = document.getElementById('cancelar-nueva');

    const formEliminar = document.getElementById('form-eliminar');
    const eliminarId = document.getElementById('eliminar-id');

    document.querySelectorAll('.tarjeta-materia').forEach((tarjeta) => {
      const id = tarjeta.dataset.id;
      const btnEditar = tarjeta.querySelector('.btn-editar');
      const btnEliminar = tarjeta.querySelector('.btn-eliminar');

      btnEditar.addEventListener('click', () => {
        editId.value = id;
        editMateria.value = tarjeta.querySelector('.materia-nombre').textContent.trim();
        modalEditar.classList.remove('oculto');
        editMateria.focus();
      });

      btnEliminar.addEventListener('click', () => {
        eliminarId.value = id;
        formEliminar.submit();
      });
    });

    cancelarEditar.addEventListener('click', () => {
      modalEditar.classList.add('oculto');
    });

    btnNuevaMateria.addEventListener('click', () => {
      formNueva.reset();
      modalNueva.classList.remove('oculto');
      nuevaMateria.focus();
    });

    cancelarNueva.addEventListener('click', () => {
      modalNueva.classList.add('oculto');
      formNueva.reset();
    });
  </script>
</body>
</html>