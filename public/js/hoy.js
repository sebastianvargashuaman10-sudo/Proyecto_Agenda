/* hoy.js · pantalla "Mi día": pide un resumen al servidor y lo dibuja */
(() => {
  'use strict';
  const { api, cfg, esc, recordar, filaHtml, vacioHtml, actualizarContadores, hora } = window.Memento;

  const listaHoy = document.getElementById('lista-hoy');
  const listaTareas = document.getElementById('lista-tareas');
  const dosDigitos = (n) => String(n).padStart(2, '0');

  async function cargar() {
    try {
      const datos = await api(cfg.rutas.hoy);
      recordar([...datos.hoy, ...datos.tareas]);

      // Tarjetas de resumen
      document.getElementById('stat-hoy').textContent = dosDigitos(datos.total_hoy);
      document.getElementById('stat-pendientes').textContent = dosDigitos(datos.contadores.pendientes);
      document.getElementById('stat-proximo').textContent = datos.proximo_titulo || 'Sin avisos';
      document.getElementById('stat-proximo-hora').textContent = datos.proximo_recordatorio
        ? hora(datos.proximo_recordatorio)
        : 'Todo en calma por ahora';

      // Listas
      listaHoy.innerHTML = datos.hoy.length
        ? datos.hoy.map((item) => filaHtml(item)).join('')
        : vacioHtml('Este día está despejado', 'Agrega un evento o una tarea para empezar.', 'evento');

      listaTareas.innerHTML = datos.tareas.length
        ? datos.tareas.map((item) => filaHtml(item, { mostrarFecha: true })).join('')
        : '<p class="small text-muted-memento py-4 mb-0">No tienes tareas pendientes.</p>';

      actualizarContadores(datos.contadores);
    } catch (error) {
      listaHoy.innerHTML = `
        <div class="vacio">
          <p class="mb-3">${esc(error.message)}</p>
          <button type="button" class="btn btn-outline-memento" id="reintentar">Intentar de nuevo</button>
        </div>`;
      document.getElementById('reintentar').addEventListener('click', cargar);
    }
  }

  document.addEventListener('memento:cambio', cargar);
  cargar();
})();
