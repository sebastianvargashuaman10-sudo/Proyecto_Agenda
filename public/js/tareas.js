/* tareas.js · tabla de tareas con DataTables (jQuery solo lo pide esta librería) */
(() => {
  'use strict';
  const { api, cfg, esc, recordar, avisar, actualizarContadores, fechaCorta, hora, botonesFila, casillaTarea, etiquetaPrioridad } = window.MEMENTO;

  let filtro = 'all'; // 'all' | 'open' | 'done'

  // DataTables consulta esta función en cada dibujado: aquí aplicamos los botones Todas / Pendientes / Completadas
  DataTable.ext.search.push((ajustes, datosBusqueda, indice, fila) => {
    if (ajustes.nTable.id !== 'tabla-tareas') return true;
    if (filtro === 'open') return !fila.completado;
    if (filtro === 'done') return fila.completado;
    return true;
  });

  const ORDEN_PRIORIDAD = { alta: 0, normal: 1, baja: 2 };

  const tabla = new DataTable('#tabla-tareas', {
    data: [],
    order: [],       // respetamos el orden que manda el servidor
    pageLength: 10,
    autoWidth: false,
    columns: [
      { // Casilla
        data: null, orderable: false, searchable: false,
        render: (dato, tipo, fila) => (tipo === 'display' ? casillaTarea(fila) : fila.completado),
      },
      { // Título + notas (en móvil también muestra fecha y categoría)
        data: 'titulo',
        render: (dato, tipo, fila) => {
          if (tipo !== 'display') return `${fila.titulo} ${fila.descripcion || ''}`;
          const categoria = cfg.categorias[fila.categoria] || fila.categoria;
          return `
            <div class="${fila.completado ? 'fila-completa' : ''}">
              <span class="fila-titulo">${esc(fila.titulo)}</span>
              ${fila.descripcion ? `<div class="fila-meta">${esc(fila.descripcion)}</div>` : ''}
              <div class="fila-meta d-sm-none">${esc(fila.vence_en ? fechaCorta(fila.vence_en) : 'Sin fecha')} · ${esc(categoria)}</div>
            </div>`;
        },
      },
      { // Categoría
        data: 'categoria', className: 'd-none d-md-table-cell',
        render: (dato) => esc(cfg.categorias[dato] || dato),
      },
      { // Prioridad
        data: 'prioridad', className: 'd-none d-sm-table-cell',
        render: (dato, tipo) => {
          if (tipo === 'sort') return ORDEN_PRIORIDAD[dato];
          return tipo === 'display' ? etiquetaPrioridad(dato) || '<span class="text-muted-memento small">Normal</span>' : dato;
        },
      },
      { // Fecha límite
        data: 'vence_en', className: 'd-none d-sm-table-cell',
        render: (dato, tipo) => {
          if (tipo === 'sort') return dato || '9999';
          return tipo === 'display' ? (dato ? `${esc(fechaCorta(dato))} · ${esc(hora(dato))}` : '<span class="text-muted-memento">Sin fecha</span>') : dato || '';
        },
      },
      { // Editar / eliminar
        data: null, orderable: false, searchable: false, className: 'text-end',
        render: (dato, tipo, fila) => (tipo === 'display' ? `<div class="fila-acciones justify-content-end">${botonesFila(fila)}</div>` : ''),
      },
    ],
    layout: { topStart: null, topEnd: null, bottomStart: 'info', bottomEnd: 'paging' },
    language: {
      emptyTable: 'Aún no tienes tareas. ¡Agrega la primera!',
      zeroRecords: 'No hay tareas en esta lista.',
      info: 'Mostrando _START_ a _END_ de _TOTAL_ tareas',
      infoEmpty: 'Sin tareas para mostrar',
      infoFiltered: '(filtradas de _MAX_)',
      aria: { paginate: { first: 'Primera página', previous: 'Página anterior', next: 'Página siguiente', last: 'Última página' } },
      paginate: { first: '«', previous: '‹', next: '›', last: '»' },
    },
  });

  function pintarResumen(tareas) {
    const pendientes = tareas.filter((t) => !t.completado).length;
    document.getElementById('tareas-resumen').textContent = `${pendientes} pendientes · ${tareas.length - pendientes} completadas`;
  }

  async function cargar() {
    try {
      const respuesta = await api(cfg.rutas.tareas);
      const items = respuesta.data.items;
      recordar(items);
      actualizarContadores(respuesta.data.contadores);
      pintarResumen(items);
      tabla.clear().rows.add(items).draw(false); // draw(false) = se queda en la misma página
    } catch (error) {
      avisar.error(error.message);
    }
  }

  /* ----- Filtros (Todas / Pendientes / Completadas) ----- */
  document.querySelectorAll('[data-filtro]').forEach((boton) => {
    boton.addEventListener('click', () => {
      filtro = boton.dataset.filtro;
      document.querySelectorAll('[data-filtro]').forEach((b) => b.setAttribute('aria-pressed', b === boton));
      tabla.draw();
    });
  });

  /* ----- Buscador: el de la barra superior (escritorio) y el de móvil ----- */
  const buscadores = [document.getElementById('buscar-global'), document.getElementById('buscar-tareas')].filter(Boolean);
  const buscar = (texto) => {
    buscadores.forEach((input) => { if (input.value !== texto) input.value = texto; });
    tabla.search(texto).draw();
  };
  buscadores.forEach((input) => input.addEventListener('input', () => buscar(input.value)));
  document.getElementById('form-buscar').addEventListener('submit', (evento) => evento.preventDefault());
  if (cfg.buscarInicial) buscar(cfg.buscarInicial);

  document.addEventListener('memento:cambio', cargar);
  cargar();
})();
