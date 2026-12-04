/* Interacciones ligeras - SABIMEDIC JESUS */
(function () {
  'use strict';

  function toast(text, type) {
    var stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    var el = document.createElement('div');
    el.className = 'toast' + (type ? ' ' + type : '');
    el.textContent = text;
    stack.appendChild(el);
    setTimeout(function () { el.remove(); }, 4200);
  }

  /* Mensajes del servidor -> avisos discretos */
  document.querySelectorAll('.msg, .ok, .bad, .err').forEach(function (el) {
    if (!el.textContent.trim()) return;
    setTimeout(function () { el.style.transition = 'opacity .3s'; el.style.opacity = '.55'; }, 5000);
  });

  /* Buscador en tablas: admite mayúsculas, acentos y varias palabras. */
  function normalizarBusqueda(valor) {
    var texto = String(valor || '').toLocaleLowerCase('es').trim();
    if (texto.normalize) texto = texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    return texto.replace(/\s+/g, ' ');
  }

  document.querySelectorAll('[data-filter-table]').forEach(function (input) {
    var table = document.getElementById(input.getAttribute('data-filter-table'));
    if (!table) return;

    function aplicarFiltro() {
      var consulta = normalizarBusqueda(input.value);
      var terminos = consulta ? consulta.split(' ') : [];
      var shown = 0;
      table.querySelectorAll('tbody tr').forEach(function (row) {
        if (row.classList.contains('detail-row') || row.classList.contains('filter-empty-row')) return;
        var texto = normalizarBusqueda(row.textContent);
        var ok = terminos.every(function (termino) { return texto.indexOf(termino) !== -1; });
        row.style.display = ok ? '' : 'none';
        var detalle = row.nextElementSibling;
        if (detalle && detalle.classList.contains('detail-row')) {
          detalle.style.display = ok && row.classList.contains('open') ? '' : 'none';
        }
        if (ok) shown++;
      });

      var tbody = table.querySelector('tbody');
      var empty = tbody.querySelector('.filter-empty-row');
      if (consulta && shown === 0) {
        if (!empty) {
          empty = document.createElement('tr');
          empty.className = 'filter-empty-row';
          var cell = document.createElement('td');
          cell.colSpan = Math.max(1, table.querySelectorAll('thead th').length);
          cell.textContent = 'No se encontraron insumos que coincidan con la búsqueda.';
          cell.style.textAlign = 'center';
          cell.style.padding = '18px';
          empty.appendChild(cell);
          tbody.appendChild(empty);
        }
        empty.style.display = '';
      } else if (empty) {
        empty.style.display = 'none';
      }

      var counter = document.querySelector('[data-filter-count]');
      if (counter) counter.textContent = shown;
      input.setAttribute('aria-label', 'Buscar en el catálogo; ' + shown + ' registros encontrados');
    }

    input.addEventListener('input', aplicarFiltro);
    aplicarFiltro();
  });
  /* Ordenar columnas */
  document.querySelectorAll('th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var table = this.closest('table');
      var tbody = table.querySelector('tbody');
      var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (r) { return !r.classList.contains('detail-row'); });
      var idx = Array.prototype.indexOf.call(this.parentNode.children, this);
      var asc = !this.classList.contains('sorted-asc');
      table.querySelectorAll('th').forEach(function (h) { h.classList.remove('sorted-asc', 'sorted-desc'); });
      this.classList.add(asc ? 'sorted-asc' : 'sorted-desc');
      rows.sort(function (a, b) {
        var x = a.children[idx] ? a.children[idx].textContent.trim() : '';
        var y = b.children[idx] ? b.children[idx].textContent.trim() : '';
        var nx = parseFloat(x.replace(/[^\d.-]/g, '')), ny = parseFloat(y.replace(/[^\d.-]/g, ''));
        if (!isNaN(nx) && !isNaN(ny)) return asc ? nx - ny : ny - nx;
        return asc ? x.localeCompare(y, 'es') : y.localeCompare(x, 'es');
      });
      rows.forEach(function (r) {
        var det = r.nextElementSibling;
        tbody.appendChild(r);
        if (det && det.classList.contains('detail-row')) tbody.appendChild(det);
      });
    });
  });

  /* Filas desplegables */
  document.querySelectorAll('tr[data-detail]').forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (e.target.closest('a,button,input,select')) return;
      var det = this.nextElementSibling;
      if (!det || !det.classList.contains('detail-row')) return;
      var open = this.classList.toggle('open');
      det.style.display = open ? '' : 'none';
    });
  });

  /* Confirmacion antes de acciones sensibles */
  document.querySelectorAll('[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (this.dataset.confirmed) return;
      if (!window.confirm(this.getAttribute('data-confirm'))) e.preventDefault();
      else this.dataset.confirmed = '1';
    });
  });

  /* Menu lateral en pantallas pequenas */
  var toggle = document.querySelector('.sidebar-toggle');
  var sidebar = document.querySelector('nav.sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', function () {
    var open = sidebar.classList.toggle('open');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
  });
  if (sidebar) sidebar.addEventListener('click', function (e) {
    if (e.target.closest('a') && window.matchMedia('(max-width: 850px)').matches) {
      sidebar.classList.remove('open');
      if (toggle) { toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Abrir menú'); }
    }
  });

  /* Exportar tabla a CSV */
  document.querySelectorAll('[data-export]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var table = document.getElementById(this.getAttribute('data-export'));
      if (!table) return;
      var lines = [];
      table.querySelectorAll('tr').forEach(function (row) {
        if (row.style.display === 'none') return;
        var cells = Array.prototype.slice.call(row.children).map(function (c) {
          return '"' + c.textContent.trim().replace(/"/g, '""').replace(/\s+/g, ' ') + '"';
        });
        lines.push(cells.join(';'));
      });
      var blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = (this.getAttribute('data-export-name') || 'tabla') + '.csv';
      a.click();
      URL.revokeObjectURL(a.href);
      toast('Archivo CSV generado', 'ok');
    });
  });

  /* Actualiza la hora del encabezado cada minuto */
  var clock = document.querySelector('[data-clock]');
  if (clock) {
    var pintar = function () {
      var d = new Date();
      clock.textContent = d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' }) + ' · ' + d.toLocaleTimeString('es-BO', { hour: '2-digit', minute: '2-digit' });
    };
    pintar();
    setInterval(pintar, 60000);
  }

  /* Atajo: / enfoca el buscador */
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
      var search = document.querySelector('input[type="search"],[data-filter-table]');
      if (search) { e.preventDefault(); search.focus(); }
    }
  });

  /* Filtros rapidos sobre tablas */
  document.querySelectorAll('.qf[data-filter-value]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var value = this.getAttribute('data-filter-value').toLowerCase();
      var tableId = this.getAttribute('data-filter-target');
      var table = document.getElementById(tableId);
      if (!table) return;
      document.querySelectorAll('.qf[data-filter-target="' + tableId + '"]').forEach(function (c) { c.classList.remove('active'); });
      this.classList.add('active');
      var input = document.querySelector('[data-filter-table="' + tableId + '"]');
      if (input) { input.value = value === 'todos' ? '' : value; input.dispatchEvent(new Event('input')); }
    });
  });

  /* Imprimir */
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });

  window.simbamedToast = toast;
})();
