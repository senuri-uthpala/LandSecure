const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
$$('[data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());
$$('[data-print]').forEach(b => b.onclick = () => print());

// Home: filters, hover pop-up, NIC pop-up
const dlg = $('#verify');
if (dlg) {
  const tip = $('#tip');
  const filter = () => {
    const d = $('#districtFilter').value, s = $('#search').value.trim().toLowerCase();
    $$('.district').forEach(sec => {
      let shown = 0;
      $$('.chip', sec).forEach(c => { const ok = !s || (c.dataset.si + ' ' + c.dataset.ta + ' ' + c.dataset.en).toLowerCase().includes(s); c.hidden = !ok; if (ok) shown++; });
      sec.hidden = !shown || (d && sec.dataset.district !== d);
    });
  };
  $('#districtFilter').onchange = filter; $('#search').oninput = filter;

  const open = c => {
    tip.hidden = true;
    if (dlg.dataset.logged === '1') { location.href = 'division.php?id=' + c.dataset.id; return; }
    $('#dsId').value = c.dataset.id;
    $('#dsName').textContent = c.dataset.name + ' (' + c.dataset.en + ') · ' + c.dataset.district;
    dlg.showModal();
  };
  const fill = (tpl, ...v) => v.reduce((a, x) => a.replace('%s', x), tpl);
  const show = c => {
    const d = c.dataset;
    tip.replaceChildren(...[['b', d.name + ' · ' + d.en], ['span', fill(dlg.dataset.tipdist, d.district)], ['span', d.branch],
      ['span', fill(dlg.dataset.tiplands, d.lands, d.obj)], ['i', dlg.dataset.tipopen]].map(([t, x]) => Object.assign(document.createElement(t), { textContent: x })));
    tip.hidden = false;
    const r = c.getBoundingClientRect();
    tip.style.left = Math.max(8, Math.min(r.left, innerWidth - tip.offsetWidth - 8)) + scrollX + 'px';
    tip.style.top = (r.bottom + tip.offsetHeight + 8 > innerHeight ? r.top - tip.offsetHeight - 8 : r.bottom + 8) + scrollY + 'px';
  };
  $$('.chip').forEach(c => {
    c.onclick = () => { $$('.chip.sel').forEach(x => x.classList.remove('sel')); c.classList.add('sel'); open(c); };
    c.onmouseenter = c.onfocus = () => show(c);
    c.onmouseleave = c.onblur = () => tip.hidden = true;
  });
  const go = $('#goSearch'); if (go) go.onclick = () => { const f = $('#search'); f.dispatchEvent(new Event('input')); const first = $('.chip:not([hidden])'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' }); };
  const again = $('.chip[data-id="' + dlg.dataset.reopen + '"]');
  if (again) open(again);
}

// Division page: tabs
document.addEventListener('click', e => { const d = e.target.closest('.langdd'); $$('.langdd[open]').forEach(x => { if (x !== d) x.removeAttribute('open'); }); });
$$('[data-dismiss]').forEach(b => b.onclick = () => b.parentElement.hidden = true);
const side = $$('.sidenav [data-tab]');
const tabs = $$('.tabs button');
if (tabs.length) {
  const select = id => {
    if (!tabs.some(t => t.dataset.tab === id)) id = 'sheet';
    tabs.forEach(t => t.classList.toggle('on', t.dataset.tab === id));
    side.forEach(t => t.classList.toggle('on', t.dataset.tab === id));
    $$('.panel').forEach(p => p.hidden = p.id !== id);
  };
  tabs.forEach(t => t.onclick = () => { history.replaceState(null, '', '#' + t.dataset.tab); select(t.dataset.tab); });
  side.forEach(a => a.onclick = e => { e.preventDefault(); history.replaceState(null, '', '#' + a.dataset.tab); select(a.dataset.tab); });
  select(location.hash.slice(1));
}

// The data sheet: rows, paste from Excel, drafts, preview before submit
const form = $('#sheetForm');
if (form) {
  const body = $('#rows'), reason = $('#reason'), key = form.dataset.draft;
  const inputs = tr => $$('input[data-col]', tr);
  const values = tr => Object.fromEntries(inputs(tr).map(i => [i.dataset.col, i.value.trim()]));
  const filled = tr => inputs(tr).some(i => i.value.trim());
  const rows = () => [...body.children];
  const save = () => { try { localStorage.setItem(key, JSON.stringify({ rows: rows().filter(filled).map(values), reason: reason.value })); } catch (e) {} };
  const number = () => {
    rows().forEach((tr, n) => { $('.num', tr).textContent = n + 1; inputs(tr).forEach(i => i.name = 'r[' + n + '][' + i.dataset.col + ']'); });
    $('#count').textContent = T.rows_filled + rows().filter(filled).length;
  };
  const rs = $('#rowSearch');
  if (rs) rs.oninput = () => { const q = rs.value.trim().toLowerCase(); rows().forEach(tr => tr.hidden = !!q && !inputs(tr).some(i => i.value.toLowerCase().includes(q))); };
  const add = (data = {}) => {
    const tr = $('#rowTpl').content.firstElementChild.cloneNode(true);
    inputs(tr).forEach(i => i.value = data[i.dataset.col] || '');
    $('.del', tr).onclick = () => { tr.remove(); if (!rows().length) add(); number(); save(); };
    body.append(tr);
    return tr;
  };
  let draft = {};
  try {
    if (form.dataset.clear === '1') localStorage.removeItem(key);
    draft = JSON.parse(localStorage.getItem(key)) || {};
  } catch (e) {}
  const kept = JSON.parse(body.dataset.keep);
  (kept.length ? kept : draft.rows || []).forEach(add);
  if (!reason.value) reason.value = draft.reason || '';
  while (rows().length < 5) add();
  number();

  form.addEventListener('input', () => { number(); save(); });
  $('#addRow').onclick = () => { inputs(add())[0].focus(); number(); };
  const pick = $('#pick');
  if (pick) pick.onchange = () => {
    if (!pick.value) return;
    const tr = rows().find(r => !filled(r)) || add(), data = JSON.parse(pick.selectedOptions[0].dataset.row);
    inputs(tr).forEach(i => i.value = data[i.dataset.col] || '');
    pick.selectedIndex = 0; number(); save();
  };
  body.addEventListener('paste', e => {
    const text = e.clipboardData.getData('text').replace(/\r/g, '').replace(/\n$/, '');
    if (!e.target.dataset.col || !/[\t\n]/.test(text)) return;
    e.preventDefault();
    let tr = e.target.closest('tr');
    const start = inputs(tr).indexOf(e.target);
    text.split('\n').slice(0, 200).forEach((line, n) => {
      if (n) tr = tr.nextElementSibling || add();
      let cells = line.split('\t');
      // A whole Excel row (9 columns, or the older 11): drop district, ds_div and regional_branch.
      if (start === 0 && cells.length >= 9) cells = cells.slice(2, 8);
      cells.forEach((v, k) => { const i = inputs(tr)[start + k]; if (i) i.value = v.trim(); });
    });
    number(); save();
  });

  let ok = false;
  form.onsubmit = e => {
    if (ok) return;
    e.preventDefault();
    const used = rows().filter(filled);
    const bad = used.find(tr => !values(tr).gs_dv || !values(tr).land_name);
    if (!used.length) return alert(T.js_need_row);
    if (bad) return alert(T.js_row_req.replace('%n', $('.num', bad).textContent));
    $('#confirmList').replaceChildren(...used.map(tr => { const v = values(tr); return Object.assign(document.createElement('li'), { textContent: [v.gs_dv, v.village, v.land_name, v.address].filter(Boolean).join(' · ') }); }));
    $('#confirm').showModal();
  };
  $('#confirmOk').onclick = () => { ok = true; save(); form.requestSubmit(); };
}

// live countdown in the division banner
(() => {
  const b = $('.days b[data-end]'); if (!b) return;
  const tick = () => { let s = Math.max(0, b.dataset.end - Date.now() / 1000), v = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60)], i = 0; b.textContent = b.dataset.tpl.replace(/%d/g, () => v[i++]); };
  tick(); setInterval(tick, 30000);
})();
