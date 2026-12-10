/* =====================================================================
   memento.js · núcleo compartido por todas las páginas
   ---------------------------------------------------------------------
   Contiene lo que usan varias pantallas:
     1. Avisos (Simple Notify) y peticiones al servidor (fetch)
     2. Ayudas de texto y fechas
     3. Cómo se dibuja una fila de la agenda
     4. Ventana para crear / editar (modal) y botones de editar, eliminar, completar
     5. Campana de avisos y notificaciones del navegador
   Todo se expone en window.Memento para que lo usen hoy.js, calendario.js, etc.
   Ojo con las fechas: se guardan "tal cual" (hora de pared) en formato
   "2026-12-05T14:30", que JavaScript interpreta como hora local.
   ===================================================================== */
(() => {
  'use strict';

  const cfg = window.Memento; // datos que Laravel dejó en la página (layouts/app.blade.php)

  /* ---------- 1. Avisos (Simple Notify) y peticiones ---------- */
  // Región invisible para lectores de pantalla: repite cada aviso en voz alta
  const regionAviso = document.createElement('div');
  regionAviso.className = 'visually-hidden';
  regionAviso.setAttribute('role', 'status');
  regionAviso.setAttribute('aria-live', 'polite');
  document.body.append(regionAviso);

  // Aviso propio (solo HTML/CSS). Se usa si Simple Notify no cargó (sin internet, bloqueado por una
  // extensión...) para que NUNCA se pierda un mensaje.
  function avisoDeRespaldo(estado, titulo, texto) {
    let caja = document.getElementById('avisos-respaldo');
    if (!caja) {
      caja = document.createElement('div');
      caja.id = 'avisos-respaldo';
      caja.className = 'avisos-respaldo';
      document.body.append(caja);
    }
    const aviso = document.createElement('div');
    aviso.className = `aviso-respaldo aviso-respaldo-${estado}`;
    aviso.setAttribute('role', estado === 'error' ? 'alert' : 'status');

    const encabezado = document.createElement('strong');
    encabezado.textContent = titulo;
    aviso.append(encabezado);
    if (texto) {
      const detalle = document.createElement('div');
      detalle.textContent = texto;
      aviso.append(detalle);
    }
    caja.append(aviso);
    setTimeout(() => aviso.remove(), estado === 'error' ? 6000 : 3500);
  }

  // ¿Cargaron la librería Y su CSS? (sin CSS los avisos saldrían "sueltos" al final de la página)
  let notifyListo = null;
  function simpleNotifyDisponible() {
    if (typeof Notify !== 'function') return false;
    if (notifyListo === null) {
      const sonda = document.createElement('div');
      sonda.className = 'sn-notifications-container';
      sonda.style.visibility = 'hidden';
      document.body.append(sonda);
      notifyListo = getComputedStyle(sonda).position !== 'static';
      sonda.remove();
    }
    return notifyListo;
  }

  // Un solo lugar donde se crean los avisos. Colores y tamaño: sección "Simple Notify" de memento.css.
  // Regla de oro: mostrar un aviso JAMÁS debe romper lo que la persona estaba haciendo.
  function mostrarAviso(estado, titulo, texto = '') {
    regionAviso.textContent = texto ? `${titulo}. ${texto}` : titulo;

    if (simpleNotifyDisponible()) {
      try {
        const opciones = {
          status: estado,                // 'success' | 'error' | 'warning' | 'info'
          title: titulo,                 // la librería lo inserta como texto (seguro)
          type: 'filled',
          effect: 'slide',
          speed: 300,
          position: 'right top',
          autoclose: true,
          autotimeout: estado === 'error' ? 6000 : 3500,
          showIcon: true,
          showCloseButton: true,
        };
        if (texto) opciones.text = esc(texto); // "text" sí admite HTML, por eso se escapa
        new Notify(opciones);
        return;
      } catch (error) {
        console.error('Simple Notify falló; se usa el aviso de respaldo.', error);
      }
    } else {
      console.warn('Simple Notify no está disponible (¿sin internet o bloqueado?). Se usa el aviso de respaldo.');
    }
    avisoDeRespaldo(estado, titulo, texto);
  }

  const avisar = {
    ok: (mensaje) => mostrarAviso('success', mensaje),
    error: (mensaje) => mostrarAviso('error', 'No se pudo completar', mensaje),
    aviso: (mensaje) => mostrarAviso('warning', mensaje),
    info: (mensaje) => mostrarAviso('info', mensaje),
  };

  // Confirmación con SweetAlert2 (si no cargó, usa el cuadro del navegador)
  async function confirmar({ titulo, texto, textoBoton = 'Eliminar' }) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      const respuesta = await window.Swal.fire({
        title: titulo,
        text: texto,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: textoBoton,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-memento' },
      });
      return respuesta.isConfirmed;
    }
    return window.confirm(`${titulo}\n${texto}`);
  }

  class ErrorApi extends Error {
    constructor(mensaje, estado, errores = {}) {
      super(mensaje);
      this.estado = estado;
      this.errores = errores; // errores por campo que manda Laravel (422)
    }
  }

  // Un solo lugar para hablar con el servidor: pone el token CSRF, pide JSON y traduce errores.
  async function api(url, { method = 'GET', body = null } = {}) {
    const opciones = {
      method,
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
    };
    if (body !== null) {
      opciones.headers['Content-Type'] = 'application/json';
      opciones.body = JSON.stringify(body);
    }

    let respuesta;
    try {
      respuesta = await fetch(url, opciones);
    } catch {
      throw new ErrorApi('No hay conexión. Revisa tu internet e inténtalo de nuevo.', 0);
    }

    // Sesión vencida: volvemos al login
    if (respuesta.status === 401 || respuesta.status === 419) {
      window.location.href = cfg.rutas.login;
      throw new ErrorApi('Tu sesión venció. Inicia sesión otra vez.', respuesta.status);
    }

    const datos = await respuesta.json().catch(() => ({}));
    if (!respuesta.ok) {
      const primerError = datos.errors ? Object.values(datos.errors)[0][0] : null;
      throw new ErrorApi(primerError || datos.message || 'Ocurrió un error inesperado.', respuesta.status, datos.errors);
    }
    return datos;
  }

  /* ---------- 2. Texto y fechas ---------- */
  // Escapa HTML: IMPORTANTE para que un título como "<script>" no se ejecute
  const esc = (texto) =>
    String(texto ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const pad = (n) => String(n).padStart(2, '0');
  const claveFecha = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; // "2026-12-05"
  const fechaDesdeClave = (clave) => {
    const [a, m, d] = clave.split('-').map(Number);
    return new Date(a, m - 1, d);
  };
  const formatoInput = (d) => `${claveFecha(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`; // para <input datetime-local>

  // "Ahora" en la zona horaria del perfil, como texto "2026-12-05 14:30:12" (el formato sueco es ISO)
  const ahoraTexto = () =>
    new Intl.DateTimeFormat('sv-SE', { timeZone: cfg.timezone, dateStyle: 'short', timeStyle: 'medium' }).format(new Date());
  const hoyClave = () => ahoraTexto().slice(0, 10);
  const ahoraInput = () => ahoraTexto().slice(0, 16).replace(' ', 'T'); // "2026-12-05T14:30"

  const hora = (iso) => (iso ? new Date(iso).toLocaleTimeString('es-PE', { hour: 'numeric', minute: '2-digit' }) : '');
  const fechaCorta = (iso) => (iso ? new Date(iso).toLocaleDateString('es-PE', { day: 'numeric', month: 'short' }) : 'Sin fecha');
  const fechaLarga = (d) => d.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' });

  /* ---------- 3. Dibujar filas ---------- */
  const cache = new Map(); // id -> elemento. Así "editar" no necesita volver a pedirlo al servidor.
  const recordar = (items) => items.forEach((item) => cache.set(item.id, item));

  const etiquetaPrioridad = (prioridad) =>
    prioridad === 'alta'
      ? '<span class="prioridad-tag prioridad-alta">Alta</span>'
      : prioridad === 'baja'
        ? '<span class="prioridad-tag prioridad-baja">Baja</span>'
        : '';

  const botonesFila = (item) => `
    <button type="button" class="btn btn-ghost btn-icono btn-sm" data-accion="editar" data-id="${item.id}"
            aria-label="Editar ${esc(item.titulo)}" title="Editar"><i class="fa-solid fa-pen"></i></button>
    <button type="button" class="btn btn-ghost btn-icono btn-sm btn-eliminar" data-accion="eliminar" data-id="${item.id}"
            aria-label="Eliminar ${esc(item.titulo)}" title="Eliminar"><i class="fa-regular fa-trash-can"></i></button>`;

  const casillaTarea = (item) => `
    <input class="form-check-input" type="checkbox" data-accion="completar" data-id="${item.id}" ${item.completado ? 'checked' : ''}
           aria-label="${item.completado ? 'Marcar como pendiente: ' : 'Completar: '}${esc(item.titulo)}">`;

  function filaHtml(item, { mostrarFecha = false } = {}) {
    const esEvento = item.tipo === 'evento';
    const marca = esEvento
      ? '<span class="fila-icono" aria-hidden="true"><i class="fa-solid fa-calendar-plus"></i></span>'
      : casillaTarea(item);
    const cuando = mostrarFecha ? fechaCorta(item.fecha) : item.fecha ? hora(item.fecha) : 'Sin hora';
    const categoria = cfg.categorias[item.categoria] || item.categoria;
    const notas = item.descripcion ? ` · ${esc(item.descripcion)}` : '';

    return `
      <div class="fila-agenda ${item.completado ? 'fila-completa' : ''}">
        ${marca}
        <div class="fila-cuerpo">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <p class="fila-titulo">${esc(item.titulo)}</p>${etiquetaPrioridad(item.prioridad)}
          </div>
          <p class="fila-meta">${esc(cuando)} · ${esc(categoria)}${notas}</p>
        </div>
        <div class="fila-acciones">${botonesFila(item)}</div>
      </div>`;
  }

  function vacioHtml(titulo, texto, tipo = 'tarea') {
    const accion = tipo === 'evento' ? 'nuevo-evento' : 'nueva-tarea';
    return `
      <div class="vacio">
        <span class="vacio-icono"><i class="fa-regular fa-sun"></i></span>
        <p class="fw-medium mb-1">${esc(titulo)}</p>
        <p class="small text-muted-memento mb-3">${esc(texto)}</p>
        <button type="button" class="btn btn-outline-memento" data-accion="${accion}">
          <i class="fa-solid fa-plus"></i> Agregar ${tipo === 'evento' ? 'evento' : 'tarea'}
        </button>
      </div>`;
  }

  // Cada vez que algo cambia, el servidor devuelve los contadores y actualizamos el menú
  function actualizarContadores(c) {
    if (!c) return;
    const pendientes = c.pendientes;
    const porcentaje = c.total_tareas > 0 ? Math.round(((c.total_tareas - pendientes) / c.total_tareas) * 100) : 0;

    document.querySelectorAll('.js-contador-tareas').forEach((el) => {
      el.textContent = pendientes;
      el.hidden = pendientes === 0;
    });
    document.querySelectorAll('.js-pendientes-texto').forEach((el) => {
      el.textContent = `${pendientes} ${pendientes === 1 ? 'pendiente' : 'pendientes'}`;
    });
    document.querySelectorAll('.js-progreso').forEach((el) => {
      el.style.width = `${porcentaje}%`;
      el.closest('.progress')?.setAttribute('aria-valuenow', porcentaje);
    });
  }

  // Las páginas escuchan este evento para volver a pintarse
  const avisarCambio = () => document.dispatchEvent(new CustomEvent('memento:cambio'));

  /* ---------- 4. Modal de tarea / evento ---------- */
  const modalEl = document.getElementById('modal-item');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  const form = document.getElementById('form-item');
  const campo = (id) => document.getElementById(id);
  const tipoActual = () => form.querySelector('input[name="tipo"]:checked').value;

  // Qué campo del servidor corresponde a qué <input>
  const camposPorNombre = {
    titulo: 'item-titulo', descripcion: 'item-descripcion', categoria: 'item-categoria', prioridad: 'item-prioridad',
    inicia_en: 'item-inicia', termina_en: 'item-termina', vence_en: 'item-vence', recordatorio_en: 'item-recordatorio',
  };

  const limpiarErrores = () => form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

  // Horario sugerido para un evento nuevo: el día elegido en el calendario (9:00) o la próxima hora en punto
  function horarioPorDefecto() {
    const inicio = new Date(ahoraInput());
    if (window.Memento.diaSeleccionado) {
      const dia = fechaDesdeClave(window.Memento.diaSeleccionado);
      inicio.setFullYear(dia.getFullYear(), dia.getMonth(), dia.getDate());
      inicio.setHours(9, 0, 0, 0);
    } else {
      inicio.setHours(inicio.getHours() + 1, 0, 0, 0);
    }
    const fin = new Date(inicio.getTime() + 60 * 60 * 1000);
    return [formatoInput(inicio), formatoInput(fin)];
  }

  // Muestra los campos de evento o los de tarea según el botón elegido
  function mostrarCamposSegunTipo() {
    const esEvento = tipoActual() === 'evento';
    campo('campos-evento').classList.toggle('d-none', !esEvento);
    campo('campos-tarea').classList.toggle('d-none', esEvento);
    campo('item-inicia').required = esEvento;

    if (esEvento && !campo('item-inicia').value) {
      const [inicio, fin] = horarioPorDefecto();
      campo('item-inicia').value = inicio;
      campo('item-termina').value = fin;
    }
  }
  form.querySelectorAll('input[name="tipo"]').forEach((radio) => radio.addEventListener('change', mostrarCamposSegunTipo));

  function abrirModal(tipo, item = null) {
    form.reset();
    limpiarErrores();
    campo(tipo === 'evento' ? 'tipo-evento' : 'tipo-tarea').checked = true;
    campo('item-id').value = item ? item.id : '';

    if (item) {
      campo('item-titulo').value = item.titulo;
      campo('item-descripcion').value = item.descripcion || '';
      campo('item-categoria').value = item.categoria;
      campo('item-prioridad').value = item.prioridad;
      campo('item-inicia').value = item.inicia_en || '';
      campo('item-termina').value = item.termina_en || '';
      campo('item-vence').value = item.vence_en || '';
      campo('item-recordatorio').value = item.recordatorio_en || '';
    }

    mostrarCamposSegunTipo();
    campo('modal-item-titulo').textContent = item ? 'Editar elemento' : tipo === 'evento' ? 'Nuevo evento' : 'Nueva tarea';
    campo('item-guardar').textContent = item ? 'Guardar cambios' : 'Agregar a mi agenda';
    modal.show();
  }
  modalEl.addEventListener('shown.bs.modal', () => campo('item-titulo').focus());

  function leerFormulario() {
    const tipo = tipoActual();
    const valor = (id) => campo(id).value;
    return {
      tipo,
      titulo: valor('item-titulo').trim(),
      descripcion: valor('item-descripcion').trim() || null,
      categoria: valor('item-categoria'),
      prioridad: valor('item-prioridad'),
      inicia_en: tipo === 'evento' ? valor('item-inicia') || null : null,
      termina_en: tipo === 'evento' ? valor('item-termina') || null : null,
      vence_en: tipo === 'tarea' ? valor('item-vence') || null : null,
      recordatorio_en: valor('item-recordatorio') || null,
    };
  }

  // Revisiones rápidas en el navegador (el servidor vuelve a validar todo)
  function validar(datos) {
    if (!datos.titulo) return ['item-titulo', 'Escribe un título.'];
    if (datos.tipo === 'evento' && !datos.inicia_en) return ['item-inicia', 'Indica cuándo empieza el evento.'];
    if (datos.inicia_en && datos.termina_en && datos.termina_en < datos.inicia_en) {
      return ['item-termina', 'El fin del evento no puede ser anterior a su inicio.'];
    }
    return null;
  }

  form.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    limpiarErrores();

    const datos = leerFormulario();
    const problema = validar(datos);
    if (problema) {
      campo(problema[0]).classList.add('is-invalid');
      campo(problema[0]).focus();
      avisar.error(problema[1]);
      return;
    }

    const boton = campo('item-guardar');
    const id = campo('item-id').value;
    boton.disabled = true;

    let respuesta;
    try {
      respuesta = await api(id ? `${cfg.rutas.agenda}/${id}` : cfg.rutas.agenda, {
        method: id ? 'PUT' : 'POST',
        body: datos,
      });
    } catch (error) {
      Object.keys(error.errores || {}).forEach((nombre) => campo(camposPorNombre[nombre])?.classList.add('is-invalid'));
      avisar.error(error.message);
      return;
    } finally {
      boton.disabled = false;
    }

    // Guardado OK. Orden importante: primero la pantalla, al final el aviso.
    modal.hide();
    actualizarContadores(respuesta.contadores);
    avisarCambio();
    avisar.ok(respuesta.mensaje);
  });

  async function eliminar(id) {
    const item = cache.get(id);
    const confirmado = await confirmar({
      titulo: '¿Eliminar este elemento?',
      texto: `“${item ? item.titulo : 'Este elemento'}” dejará de aparecer en tu agenda.`,
    });
    if (!confirmado) return;

    let resultado;
    try {
      resultado = await api(`${cfg.rutas.agenda}/${id}`, { method: 'DELETE' });
    } catch (error) {
      avisar.error(error.message);
      return;
    }

    cache.delete(id);
    actualizarContadores(resultado.contadores);
    avisarCambio();
    avisar.ok(resultado.mensaje);
  }

  // Un solo "oyente" para todos los botones con data-accion (funciona también en filas creadas después)
  document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-accion]');
    if (!boton) return;
    const id = Number(boton.dataset.id);

    switch (boton.dataset.accion) {
      case 'nueva-tarea': abrirModal('tarea'); break;
      case 'nuevo-evento': abrirModal('evento'); break;
      case 'editar': if (cache.has(id)) abrirModal(cache.get(id).tipo, cache.get(id)); break;
      case 'eliminar': eliminar(id); break;
      default: break; // "completar" se maneja en el evento change
    }
  });

  // Casilla de completar / descompletar una tarea
  document.addEventListener('change', async (evento) => {
    const casilla = evento.target.closest('input[data-accion="completar"]');
    if (!casilla) return;

    casilla.disabled = true;
    let resultado;
    try {
      resultado = await api(`${cfg.rutas.agenda}/${casilla.dataset.id}/completar`, {
        method: 'PATCH',
        body: { completado: casilla.checked },
      });
    } catch (error) {
      casilla.checked = !casilla.checked; // volvemos al estado anterior
      casilla.disabled = false;
      avisar.error(error.message);
      return;
    }

    recordar([resultado.item]);
    actualizarContadores(resultado.contadores);
    avisarCambio();
  });

  /* ---------- 5. Campana y notificaciones del navegador ---------- */
  let recordatorios = [];

  function pintarCampana() {
    const ahora = ahoraInput();
    const proximos = recordatorios.filter((item) => item.recordatorio_en >= ahora);
    const contador = campo('campana-contador');
    contador.textContent = proximos.length;
    contador.hidden = proximos.length === 0;

    campo('campana-lista').innerHTML = proximos.length
      ? proximos.slice(0, 5).map((item) => `
          <div class="campana-item">
            <p class="small fw-medium mb-1">${esc(item.titulo)}</p>
            <p class="small text-muted-memento mb-0">${esc(fechaCorta(item.recordatorio_en))} · ${esc(hora(item.recordatorio_en))}</p>
          </div>`).join('')
      : '<p class="campana-vacio">No tienes avisos próximos.</p>';
  }

  // Muestra una notificación del navegador una sola vez por recordatorio
  function revisarAvisos() {
    if (!cfg.avisos || !('Notification' in window) || Notification.permission !== 'granted') return;

    const ahora = ahoraInput();
    let avisados = [];
    try { avisados = JSON.parse(localStorage.getItem('memento:avisados') || '[]'); } catch { avisados = []; }

    recordatorios.forEach((item) => {
      const clave = `${item.id}@${item.recordatorio_en}`;
      if (item.recordatorio_en <= ahora && !avisados.includes(clave)) {
        new Notification(item.tipo === 'evento' ? 'Recordatorio de evento' : 'Recordatorio de tarea', { body: item.titulo, tag: clave });
        avisados.push(clave);
      }
    });

    try { localStorage.setItem('memento:avisados', JSON.stringify(avisados.slice(-200))); } catch { /* modo privado: se ignora */ }
  }

  async function cargarRecordatorios() {
    try {
      recordatorios = (await api(cfg.rutas.recordatorios)).items;
      pintarCampana();
      revisarAvisos();
    } catch { /* un aviso fallido no debe molestar a la persona */ }
  }

  campo('campana-cerrar').addEventListener('click', () => bootstrap.Dropdown.getOrCreateInstance(campo('campana-boton')).hide());
  document.addEventListener('memento:cambio', cargarRecordatorios);
  setInterval(revisarAvisos, 30 * 1000);
  setInterval(cargarRecordatorios, 2 * 60 * 1000);
  cargarRecordatorios();

  /* ---------- Tema ---------- */
  function aplicarTema(tema) {
    const html = document.documentElement;
    html.classList.remove('dark', 'colorblind');
    if (tema === 'dark') html.classList.add('dark');
    if (tema === 'colorblind') html.classList.add('colorblind');
    html.dataset.bsTheme = tema === 'dark' ? 'dark' : 'light';
  }

  window.Memento = {
    cfg, api, avisar, esc, cache, recordar,
    claveFecha, fechaDesdeClave, hoyClave, ahoraInput, hora, fechaCorta, fechaLarga,
    filaHtml, vacioHtml, botonesFila, casillaTarea, etiquetaPrioridad,
    actualizarContadores, abrirModal, aplicarTema, confirmar,
    diaSeleccionado: null, // lo rellena calendario.js
  };
})();
