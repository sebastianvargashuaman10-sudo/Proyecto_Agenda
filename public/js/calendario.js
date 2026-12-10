/* calendario.js · calendario de día / semana / mes dibujado con JavaScript nativo */
(() => {
  'use strict';
  const { api, cfg, esc, avisar, recordar, filaHtml, claveFecha, fechaDesdeClave, hoyClave, fechaLarga } = window.Memento;

  const mayuscula = (texto) => texto.charAt(0).toUpperCase() + texto.slice(1); // "diciembre de 2026" -> "Diciembre de 2026"
  const NOMBRES_DIA = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
  const encabezadoDias = document.getElementById('cal-dias-semana');
  const grilla = document.getElementById('cal-grilla');
  const tituloMes = document.getElementById('cal-titulo');
  const tituloDia = document.getElementById('cal-dia-titulo');
  const listaDia = document.getElementById('cal-dia-lista');

  let modo = 'month';                          // 'day' | 'week' | 'month'
  let cursor = fechaDesdeClave(hoyClave());    // fecha de referencia del periodo mostrado
  let seleccionado = new Date(cursor);         // día marcado (su lista aparece abajo)
  let items = [];                              // elementos del rango visible

  // Suma días a una fecha sin modificarla
  const sumarDias = (base, dias) => new Date(base.getFullYear(), base.getMonth(), base.getDate() + dias);
  // Lunes = 0 ... domingo = 6
  const indiceLunes = (fecha) => (fecha.getDay() + 6) % 7;

  // Lista de días que se dibujan según el modo
  function diasVisibles() {
    if (modo === 'day') return [new Date(cursor)];

    if (modo === 'week') {
      const lunes = sumarDias(cursor, -indiceLunes(cursor));
      return Array.from({ length: 7 }, (_, i) => sumarDias(lunes, i));
    }

    // Mes: 6 semanas completas, empezando por el lunes de la semana del día 1
    const primero = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
    const inicio = sumarDias(primero, -indiceLunes(primero));
    return Array.from({ length: 42 }, (_, i) => sumarDias(inicio, i));
  }

  const claveRango = () => {
    const dias = diasVisibles();
    return `${claveFecha(dias[0])}|${claveFecha(dias[dias.length - 1])}`;
  };

  async function cargar() {
    const dias = diasVisibles();
    try {
      const url = `${cfg.rutas.agenda}?desde=${claveFecha(dias[0])}&hasta=${claveFecha(dias[dias.length - 1])}`;
      items = (await api(url)).items;
      recordar(items);
    } catch (error) {
      items = [];
      avisar.error(error.message);
    }
    pintar();
  }

  function celdaHtml(dia, lista) {
    const clave = claveFecha(dia);
    const esSeleccionado = clave === claveFecha(seleccionado);
    const clases = ['cal-celda'];
    if (modo === 'month' && dia.getMonth() !== cursor.getMonth()) clases.push('fuera-mes');
    if (esSeleccionado) clases.push('seleccionada');
    if (clave === hoyClave()) clases.push('es-hoy');

    const limite = modo === 'day' ? 30 : 2;
    const marcas = lista.slice(0, limite)
      .map((item) => `<span class="cal-marca ${item.tipo === 'evento' ? 'cal-marca-evento' : 'cal-marca-tarea'}">${esc(item.titulo)}</span>`)
      .join('');
    const mas = lista.length > limite ? `<span class="cal-mas">+${lista.length - limite} más</span>` : '';
    const descripcion = fechaLarga(dia) + (lista.length ? `, ${lista.length} elemento${lista.length === 1 ? '' : 's'}` : '');

    return `
      <button type="button" class="${clases.join(' ')}" data-fecha="${clave}" aria-pressed="${esSeleccionado}" aria-label="${esc(descripcion)}">
        <span class="cal-num">${dia.getDate()}</span>
        <span class="cal-marcas">${marcas}${mas}</span>
      </button>`;
  }

  function pintar() {
    const columnas = modo === 'day' ? 1 : 7;
    encabezadoDias.style.setProperty('--cal-cols', columnas);
    grilla.style.setProperty('--cal-cols', columnas);

    encabezadoDias.innerHTML = (modo === 'day' ? [NOMBRES_DIA[indiceLunes(cursor)]] : NOMBRES_DIA)
      .map((nombre) => `<div class="cal-nombre-dia">${nombre}</div>`).join('');

    // Agrupamos los elementos por día: { "2026-12-05": [...] }
    const porDia = {};
    items.forEach((item) => {
      const clave = item.fecha.slice(0, 10);
      (porDia[clave] ||= []).push(item);
    });
    grilla.innerHTML = diasVisibles().map((dia) => celdaHtml(dia, porDia[claveFecha(dia)] || [])).join('');

    tituloMes.textContent = mayuscula(new Intl.DateTimeFormat('es-PE', { month: 'long', year: 'numeric' }).format(cursor));
    document.querySelectorAll('[data-modo]').forEach((boton) => boton.setAttribute('aria-pressed', boton.dataset.modo === modo));
    pintarDia(porDia);
  }

  function pintarDia(porDia) {
    const lista = porDia[claveFecha(seleccionado)] || [];
    tituloDia.textContent = mayuscula(fechaLarga(seleccionado));
    listaDia.innerHTML = lista.length
      ? lista.map((item) => filaHtml(item)).join('')
      : '<p class="small text-muted-memento py-4 mb-0">No hay elementos para este día.</p>';
    window.Memento.diaSeleccionado = claveFecha(seleccionado); // el modal lo usa como fecha sugerida
  }

  // Cambiar de periodo con las flechas
  function mover(direccion) {
    if (modo === 'month') cursor = new Date(cursor.getFullYear(), cursor.getMonth() + direccion, 1);
    else cursor = sumarDias(cursor, (modo === 'week' ? 7 : 1) * direccion);
    seleccionado = new Date(cursor);
    cargar();
  }

  document.getElementById('cal-anterior').addEventListener('click', () => mover(-1));
  document.getElementById('cal-siguiente').addEventListener('click', () => mover(1));
  document.getElementById('cal-hoy').addEventListener('click', () => {
    cursor = fechaDesdeClave(hoyClave());
    seleccionado = new Date(cursor);
    cargar();
  });

  document.querySelectorAll('[data-modo]').forEach((boton) => {
    boton.addEventListener('click', () => {
      modo = boton.dataset.modo;
      cargar();
    });
  });

  // Clic en un día: lo marcamos y, si pertenece a otro mes, cargamos ese mes
  grilla.addEventListener('click', (evento) => {
    const celda = evento.target.closest('[data-fecha]');
    if (!celda) return;

    const rangoAntes = claveRango();
    seleccionado = fechaDesdeClave(celda.dataset.fecha);
    cursor = new Date(seleccionado);
    if (claveRango() !== rangoAntes) cargar();
    else pintar();
  });

  document.addEventListener('memento:cambio', cargar);
  cargar();
})();
