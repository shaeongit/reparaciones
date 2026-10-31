/* JavaScript propio: formulario dinámico de líneas de presupuesto. */
(function () {
  'use strict';
  var form = document.getElementById('form-presupuesto');
  if (!form) { return; }

  var iva = parseFloat(form.dataset.iva || '21');
  var tbody = form.querySelector('#lineas tbody');
  var tpl = document.getElementById('tpl-linea').innerHTML;
  var contador = 0;

  function euros(n) {
    return n.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
  }

  function recalcular() {
    var base = 0;
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var cant = parseFloat(tr.querySelector('.cantidad').value) || 0;
      var precio = parseFloat(tr.querySelector('.precio').value) || 0;
      var importe = Math.round(cant * precio * 100) / 100;
      tr.querySelector('.importe').textContent = euros(importe);
      base += importe;
    });
    base = Math.round(base * 100) / 100;
    var cuota = Math.round(base * iva) / 100;
    document.getElementById('base').textContent = euros(base);
    document.getElementById('iva').textContent = euros(cuota);
    document.getElementById('total').textContent = euros(Math.round((base + cuota) * 100) / 100);
  }

  function addLinea(datos) {
    var tr = document.createElement('tbody');
    tr.innerHTML = tpl.replace(/__i__/g, String(contador++));
    var fila = tr.firstElementChild;
    if (datos) {
      fila.querySelector('select').value = datos.tipo;
      fila.querySelector('input[name$="[concepto]"]').value = datos.concepto;
      fila.querySelector('.cantidad').value = datos.cantidad;
      fila.querySelector('.precio').value = datos.precio_unitario;
    }
    tbody.appendChild(fila);
    recalcular();
  }
  // Modo edición: líneas existentes precargadas desde data-lineas
  try { JSON.parse(form.dataset.lineas || '[]').forEach(addLinea); } catch (e) { /* sin líneas */ }

  document.getElementById('add-linea').addEventListener('click', function () { addLinea(null); });
  tbody.addEventListener('input', recalcular);
  tbody.addEventListener('click', function (ev) {
    if (ev.target.classList.contains('quitar')) {
      ev.target.closest('tr').remove();
      recalcular();
    }
  });
  if (!tbody.querySelector('tr')) { addLinea(null); }   // en alta, una línea vacía para empezar; en edición, ninguna
})();

/* Campanita de avisos (R12): consulta /avisos/json cada 60 s y al abrir el menú. */
(function () {
  'use strict';
  var campana = document.getElementById('campana');
  if (!campana) { return; }
  var num = document.getElementById('campana-num');
  var lista = document.getElementById('campana-lista');
  var urlAvisos = campana.querySelector('a').getAttribute('href');

  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  function refrescar() {
    fetch(campana.dataset.url, { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) { return; }
        num.textContent = d.pendientes;
        num.classList.toggle('d-none', d.pendientes === 0);
        var html = d.avisos.map(function (a) {
          return '<li><a class="dropdown-item small" href="' + (a.url || urlAvisos) + '">' +
                 (a.codigo ? '<strong>' + esc(a.codigo) + '</strong> · ' : '') + esc(a.mensaje) +
                 '<br><span class="text-muted">' + esc(a.fecha) + '</span></a></li>';
        }).join('');
        html += '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item small" href="' + urlAvisos + '">Ver todos los avisos</a></li>';
        lista.innerHTML = html || '<li class="dropdown-item text-muted small">Sin avisos pendientes.</li>';
      })
      .catch(function () {});
  }
  function marcarLeidos() {
    var csrf = document.querySelector('meta[name="csrf"]');
    if (!csrf || num.classList.contains('d-none')) { return; }
    var datos = new URLSearchParams(); datos.append('_csrf', csrf.content);
    fetch(campana.dataset.urlLeer, { method: 'POST', credentials: 'same-origin', body: datos, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d) { num.textContent = d.pendientes; num.classList.toggle('d-none', d.pendientes === 0); } })
      .catch(function () {});
  }
  refrescar();
  setInterval(refrescar, 60000);
  // Al abrir: se cargan los pendientes y, una vez mostrados, se marcan como leídos (el listado abierto no cambia)
  campana.addEventListener('show.bs.dropdown', refrescar);
  campana.addEventListener('shown.bs.dropdown', function () { setTimeout(marcarLeidos, 400); });
})();

/* Gráfico del panel (R14F02) con Chart.js local. */
(function () {
  'use strict';
  var canvas = document.getElementById('grafico-estados');
  if (!canvas || typeof Chart === 'undefined') { return; }
  var d = JSON.parse(canvas.dataset.grafico);
  var colores = { RECIBIDO: '#6c757d', DIAGNOSTICO: '#0dcaf0', PTE_PRESUP: '#fd7e14', PTE_APROB: '#ffc107', PTE_REPUESTO: '#6f42c1', REPARACION: '#0d6efd', LISTO: '#198754', ENTREGADO: '#20c997', ABANDONADO: '#dc3545' };
  new Chart(canvas, {
    type: 'bar',
    data: { labels: d.etiquetas, datasets: [{ label: 'Reparaciones', data: d.valores, backgroundColor: d.codigos.map(function (c) { return colores[c] || '#999'; }) }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
})();
