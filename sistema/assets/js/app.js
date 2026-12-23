// Interacciones simples sin dependencias
document.addEventListener('DOMContentLoaded', () => {
  // Confirmaciones
  document.querySelectorAll('[data-confirm]').forEach(el =>
    el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); }));

  // Filtrar sedes según cliente: <select data-sedes='[...]' data-cliente="#idSelectCliente">
  document.querySelectorAll('select[data-sedes]').forEach(sel => {
    const all = JSON.parse(sel.dataset.sedes);
    const cli = document.querySelector(sel.dataset.cliente);
    const keep = sel.value;
    const fill = () => {
      const c = cli.value;
      sel.innerHTML = '';
      if (sel.dataset.empty !== undefined) sel.add(new Option(sel.dataset.empty, ''));
      all.filter(s => String(s.cliente_id) === c).forEach(s => sel.add(new Option(s.nombre, s.id, false, String(s.id) === keep)));
    };
    cli.addEventListener('change', fill); fill();
  });

  // Buscador en tablas: <input data-filter="#tabla">
  document.querySelectorAll('input[data-filter]').forEach(inp => {
    const t = document.querySelector(inp.dataset.filter);
    inp.addEventListener('input', () => {
      const v = inp.value.toLowerCase();
      t.querySelectorAll('tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(v) ? '' : 'none'; });
    });
  });

  // Total de prendas y peso calculado en vivo: inputs .qty con data-peso
  const qtys = document.querySelectorAll('input.qty[data-peso]');
  const tp = document.getElementById('tot-prendas'), tk = document.getElementById('tot-kg');
  const recalc = () => {
    let p = 0, k = 0;
    qtys.forEach(i => {
      const n = parseFloat(i.value) || 0, kg = n * parseFloat(i.dataset.peso);
      p += n; k += kg;
      const c = i.closest('tr')?.querySelector('.kg-fila');   // kg aproximado de la fila
      if (c) c.textContent = n ? kg.toFixed(2) : '—';
    });
    if (tp) tp.textContent = p.toLocaleString('es-PE');
    if (tk) tk.textContent = k.toFixed(2);
  };
  // Solo en guías editables: en una emitida no hay campos y se borraría el total del servidor
  if (qtys.length) { qtys.forEach(i => i.addEventListener('input', recalc)); recalc(); }

  // Enter pasa al siguiente campo de cantidad (más rápido al digitar)
  qtys.forEach((i, ix) => i.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); const n = qtys[ix + 1]; if (n) { n.focus(); n.select(); } }
  }));

  // Seleccionar todo
  document.querySelectorAll('input[data-checkall]').forEach(ca =>
    ca.addEventListener('change', () => document.querySelectorAll(ca.dataset.checkall).forEach(c => { c.checked = ca.checked; })));
});
