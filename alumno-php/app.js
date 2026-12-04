let asesorias = [];
let estadoModal = {
  modo: null,      // 'reservar' | 'editar' | 'cancelar'
  idHorario: null
};

function escaparHtml(texto) {
  return String(texto ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function cambiarVista(nombreVista) {
  document.querySelectorAll('.view').forEach((sec) => {
    sec.classList.toggle('active', sec.id === `view-${nombreVista}`);
  });

  document.querySelectorAll('.nav-btn[data-view]').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.view === nombreVista);
  });
}

function abrirModalFormulario(modo, item) {
  estadoModal = { modo, idHorario: item.id };
  const modal = document.getElementById('modal-cita');
  const detalle = document.getElementById('modal-cita-detalle');
  const pregunta = document.getElementById('modal-cita-pregunta');
  const inputTema = document.getElementById('input-tema-cita');
  const btnConfirmar = document.getElementById('btn-modal-confirmar-accion');

  detalle.textContent = `${item.materia} — ${item.dia} (${item.hora})`;
  pregunta.textContent = modo === 'reservar' ? 'Reservar asesoría' : 'Editar tema de la cita';
  inputTema.value = modo === 'editar' ? (item.tema || '') : '';
  btnConfirmar.textContent = modo === 'reservar' ? 'Reservar' : 'Guardar';

  modal.classList.add('open');
  inputTema.focus();
}

function cerrarModalFormulario() {
  document.getElementById('modal-cita').classList.remove('open');
  estadoModal = { modo: null, idHorario: null };
}

function abrirModalCancelacion(item) {
  estadoModal = { modo: 'cancelar', idHorario: item.id };
  const modal = document.getElementById('modal-confirmar-baja');
  document.getElementById('modal-baja-detalle').textContent =
    `${item.materia} — ${item.dia} (${item.hora})`;
  modal.classList.add('open');
}

function cerrarModalCancelacion() {
  document.getElementById('modal-confirmar-baja').classList.remove('open');
  estadoModal = { modo: null, idHorario: null };
}

async function enviarAccionCita(payload) {
  const resp = await fetch('gestionar_cita.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await resp.json();
  if (!resp.ok || !data.ok) {
    alert(data.mensaje || 'No se pudo completar la acción.');
    return false;
  }
  await cargarAsesorias();
  return true;
}

function renderizarAsesoriasDisponibles() {
  const contenedor = document.getElementById('lista-asesorias');
  if (!contenedor) return;

  if (!Array.isArray(asesorias) || asesorias.length === 0) {
    contenedor.innerHTML = '<p class="empty-msg">No hay asesorías disponibles por el momento.</p>';
    return;
  }

  contenedor.innerHTML = asesorias.map((item) => {
    const cupoLleno = Number(item.cupoActual) >= Number(item.cupoMax) && !item.reservada;
    const textoBoton = item.reservada ? 'Reservada' : (cupoLleno ? 'Cupo lleno' : 'Reservar');
    const deshabilitado = item.reservada || cupoLleno ? 'disabled' : '';

    return `
      <article class="asesoria-card">
        <div class="asesoria-info">
          <div class="asesoria-title">${escaparHtml(item.materia)}</div>
          <div class="asesoria-row">
            <span><strong>Profesor:</strong> ${escaparHtml(item.profesor)}</span>
            <span><strong>Modalidad:</strong> ${escaparHtml(item.modalidad)}</span>
            <span><strong>Día:</strong> ${escaparHtml(item.dia)}</span>
            <span><strong>Hora:</strong> ${escaparHtml(item.hora)}</span>
            <span><strong>Lugar / Enlace:</strong> ${escaparHtml(item.salon)}</span>
          </div>
        </div>
        <div class="asesoria-actions">
          <span class="cupo-tag"><strong>Cupo:</strong> ${Number(item.cupoActual)} / ${Number(item.cupoMax)}</span>
          <button type="button" class="btn-reservar-azul" data-id="${item.id}" ${deshabilitado}>
            ${textoBoton}
          </button>
        </div>
      </article>
    `;
  }).join('');

  contenedor.querySelectorAll('.btn-reservar-azul[data-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = Number(btn.dataset.id);
      const item = asesorias.find((a) => a.id === id);
      if (item && !item.reservada) {
        abrirModalFormulario('reservar', item);
      }
    });
  });
}

function renderizarMisCitas() {
  const contenedor = document.getElementById('lista-mis-citas');
  if (!contenedor) return;

  const reservadas = asesorias.filter((item) => Boolean(item.reservada));
  if (reservadas.length === 0) {
    contenedor.innerHTML = '<p class="empty-msg">Aún no tienes citas reservadas.</p>';
    return;
  }

  contenedor.innerHTML = reservadas.map((item) => `
    <article class="asesoria-card">
      <div class="asesoria-info">
        <div class="asesoria-title">${escaparHtml(item.materia)}</div>
        <div class="asesoria-row">
          <span><strong>Profesor:</strong> ${escaparHtml(item.profesor)}</span>
          <span><strong>Día:</strong> ${escaparHtml(item.dia)}</span>
          <span><strong>Hora:</strong> ${escaparHtml(item.hora)}</span>
          <span><strong>Lugar / Enlace:</strong> ${escaparHtml(item.salon)}</span>
        </div>
        <div class="asesoria-row">
          <span><strong>Tema:</strong> ${escaparHtml(item.tema || 'Sin tema especificado')}</span>
        </div>
      </div>
      <div class="asesoria-actions">
        <span class="cupo-tag"><strong>Cupo:</strong> ${Number(item.cupoActual)} / ${Number(item.cupoMax)}</span>
        <div class="icon-actions">
          <button type="button" class="btn-reservar-azul btn-editar-cita" data-id="${item.id}">Editar</button>
          <button type="button" class="btn-modal-no btn-cancelar-cita" data-id="${item.id}" style="width:auto;padding:8px 18px;font-size:16px;">Cancelar</button>
        </div>
      </div>
    </article>
  `).join('');

  contenedor.querySelectorAll('.btn-editar-cita').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = asesorias.find((a) => a.id === Number(btn.dataset.id));
      if (item) abrirModalFormulario('editar', item);
    });
  });

  contenedor.querySelectorAll('.btn-cancelar-cita').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = asesorias.find((a) => a.id === Number(btn.dataset.id));
      if (item) abrirModalCancelacion(item);
    });
  });
}

function renderizarTodo() {
  renderizarAsesoriasDisponibles();
  renderizarMisCitas();
}

async function cargarAsesorias() {
  const contenedor = document.getElementById('lista-asesorias');
  try {
    const resp = await fetch('Student-php.php');
    if (!resp.ok) {
      throw new Error(`HTTP ${resp.status}`);
    }
    const data = await resp.json();
    asesorias = Array.isArray(data) ? data : [];
    renderizarTodo();
  } catch (err) {
    console.error('Error al cargar asesorías:', err);
    if (contenedor) {
      contenedor.innerHTML = '<p class="empty-msg">No se pudieron cargar las asesorías.</p>';
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.nav-btn[data-view]').forEach((btn) => {
    btn.addEventListener('click', () => cambiarVista(btn.dataset.view));
  });

  document.getElementById('btn-ir-buscar')?.addEventListener('click', () => cambiarVista('buscar'));
  document.getElementById('btn-ir-citas')?.addEventListener('click', () => cambiarVista('citas'));

  document.getElementById('btn-modal-cancelar-accion')?.addEventListener('click', cerrarModalFormulario);
  document.getElementById('btn-modal-confirmar-accion')?.addEventListener('click', async () => {
    const tema = document.getElementById('input-tema-cita').value.trim();
    if (!tema) {
      alert('Escribe un tema antes de guardar.');
      return;
    }
    const ok = await enviarAccionCita({
      accion: estadoModal.modo,
      id_horario: estadoModal.idHorario,
      tema
    });
    if (ok) cerrarModalFormulario();
  });

  document.getElementById('btn-baja-no')?.addEventListener('click', cerrarModalCancelacion);
  document.getElementById('btn-baja-si')?.addEventListener('click', async () => {
    const ok = await enviarAccionCita({
      accion: 'cancelar',
      id_horario: estadoModal.idHorario
    });
    if (ok) cerrarModalCancelacion();
  });

  cargarAsesorias();
});