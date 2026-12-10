/* ajustes.js · perfil, tema de color y avisos del navegador */
(() => {
  'use strict';
  const { api, cfg, avisar, aplicarTema } = window.Memento;

  /* ----- Perfil ----- */
  const formPerfil = document.getElementById('form-perfil');
  formPerfil.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    const nombre = document.getElementById('perfil-nombre').value.trim();
    const zona = document.getElementById('perfil-zona').value;
    if (!nombre) {
      document.getElementById('perfil-nombre').classList.add('is-invalid');
      avisar.error('Escribe tu nombre visible.');
      return;
    }
    document.getElementById('perfil-nombre').classList.remove('is-invalid');

    const boton = document.getElementById('perfil-guardar');
    boton.disabled = true;
    try {
      const respuesta = await api(cfg.rutas.perfil, { method: 'PATCH', body: { name: nombre, timezone: zona } });
      cfg.timezone = zona; // las fechas "de hoy" ya usan la zona nueva
      document.querySelectorAll('.barra-perfil span:last-child').forEach((el) => { el.textContent = respuesta.nombre; });
      avisar.ok(respuesta.mensaje);
    } catch (error) {
      avisar.error(error.message);
    } finally {
      boton.disabled = false;
    }
  });

  /* ----- Tema ----- */
  const botonesTema = document.querySelectorAll('[data-tema]');
  const temaActivo = () => [...botonesTema].find((b) => b.getAttribute('aria-pressed') === 'true')?.dataset.tema || 'light';
  const marcarTema = (tema) => botonesTema.forEach((b) => b.setAttribute('aria-pressed', b.dataset.tema === tema));

  botonesTema.forEach((boton) => {
    boton.addEventListener('click', async () => {
      const anterior = temaActivo();
      const nuevo = boton.dataset.tema;
      if (nuevo === anterior) return;

      aplicarTema(nuevo); // se ve al instante...
      marcarTema(nuevo);
      try {
        await api(cfg.rutas.perfilTema, { method: 'PATCH', body: { theme: nuevo } }); // ...y se guarda en segundo plano
      } catch (error) {
        aplicarTema(anterior); // si falla, volvemos atrás
        marcarTema(anterior);
        avisar.error(error.message);
      }
    });
  });

  /* ----- Avisos del navegador ----- */
  const botonAvisos = document.getElementById('avisos-boton');
  let avisosActivos = cfg.avisos && 'Notification' in window && Notification.permission === 'granted';

  function pintarBotonAvisos() {
    botonAvisos.innerHTML = avisosActivos ? '<i class="fa-solid fa-check"></i> Activados' : 'Activar avisos';
    botonAvisos.setAttribute('aria-pressed', avisosActivos);
  }

  async function cambiarAvisos(activo) {
    const respuesta = await api(cfg.rutas.perfilAvisos, { method: 'PATCH', body: { activo } });
    avisosActivos = activo;
    cfg.avisos = activo;
    pintarBotonAvisos();
    avisar.ok(respuesta.mensaje);
  }

  botonAvisos.addEventListener('click', async () => {
    try {
      if (avisosActivos) return await cambiarAvisos(false);

      if (!('Notification' in window)) {
        avisar.error('Tu navegador no admite avisos.');
        return;
      }
      const permiso = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
      if (permiso !== 'granted') {
        avisar.error('No diste permiso. Puedes activarlo desde la configuración del navegador.');
        return;
      }
      await cambiarAvisos(true);
    } catch (error) {
      avisar.error(error.message);
    }
  });
  pintarBotonAvisos();
})();
