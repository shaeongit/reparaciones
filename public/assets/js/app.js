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
  addLinea();
})();
