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
    try { localStorage.setItem('ls-last-div', c.dataset.id); } catch (e) {}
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

  // keyboard: arrows move between divisions, Enter opens, last visited stays marked
  const vis = () => $$('.chip').filter(c => !c.hidden && !c.closest('[hidden]'));
  const goto = c => { c.focus(); c.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); };
  document.addEventListener('keydown', e => {
    if (dlg.open || e.altKey || e.ctrlKey || e.metaKey) return;
    const k = e.key, ae = document.activeElement, list = vis();
    if (!list.length) return;
    if (ae === $('#search') && k === 'ArrowDown') { e.preventDefault(); goto($('.chip.last:not([hidden])') || list[0]); return; }
    if (!ae.classList.contains('chip')) return;
    const i = list.indexOf(ae); let n = null;
    if (k === 'ArrowRight') n = list[(i + 1) % list.length];
    else if (k === 'ArrowLeft') n = list[(i - 1 + list.length) % list.length];
    else if (k === 'Home') n = list[0];
    else if (k === 'End') n = list[list.length - 1];
    else if (k === 'ArrowDown' || k === 'ArrowUp') {
      const cr = ae.getBoundingClientRect(), cx = cr.left + cr.width / 2, dir = k === 'ArrowDown' ? 1 : -1;
      let best = 1e12;
      list.forEach(c => { const r = c.getBoundingClientRect(), dy = (r.top - cr.top) * dir; if (dy < 10) return; const sc = dy * 1000 + Math.abs(r.left + r.width / 2 - cx); if (sc < best) { best = sc; n = c; } });
      if (!n && k === 'ArrowUp') { $('#search').focus(); e.preventDefault(); return; }
    } else return;
    if (n) { e.preventDefault(); goto(n); }
  });
  try {
    const last = localStorage.getItem('ls-last-div'), lc = last && $('.chip[data-id="' + last + '"]');
    if (lc && !(+dlg.dataset.reopen)) {
      lc.classList.add('last');
      lc.append(Object.assign(document.createElement('em'), { className: 'lastpill', textContent: (window.T && T.last_visited) || '' }));
      lc.focus({ preventScroll: true }); lc.scrollIntoView({ block: 'center' });
    }
  } catch (e) {}
  const go = $('#goSearch'); if (go) go.onclick = () => { const f = $('#search'); f.dispatchEvent(new Event('input')); const first = $('.chip:not([hidden])'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' }); };
  const again = $('.chip[data-id="' + dlg.dataset.reopen + '"]');
  if (again) open(again);
}

try { const m = /division\.php/.test(location.pathname) && location.search.match(/id=(\d+)/); if (m) localStorage.setItem('ls-last-div', m[1]); } catch (e) {}
const burger = $('.burger');
if (burger) {
  const shut = () => { document.body.classList.remove('navopen'); burger.setAttribute('aria-expanded', 'false'); };
  burger.onclick = e => { e.stopPropagation(); burger.setAttribute('aria-expanded', document.body.classList.toggle('navopen')); };
  document.addEventListener('click', e => { if (!e.target.closest('header nav')) shut(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') shut(); });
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

// Data sheet (read-only): search + objection dialog
const rs = $('#rowSearch');
if (rs) rs.oninput = () => { const q = rs.value.trim().toLowerCase(); $$('#rows tr').forEach(tr => tr.hidden = !!q && !tr.textContent.toLowerCase().includes(q)); };
const od = $('#objDlg');
if (od) $$('[data-obj]').forEach(b => b.onclick = () => { $('#objLand').value = b.dataset.obj; $('#objName').textContent = b.dataset.name; od.querySelectorAll('select').forEach(s => s.selectedIndex = 0); od.showModal(); });

// live countdown in the division banner
(() => {
  const b = $('.days b[data-end]'); if (!b) return;
  const tick = () => { let s = Math.max(0, b.dataset.end - Date.now() / 1000), v = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60)], i = 0; b.textContent = b.dataset.tpl.replace(/%d/g, () => v[i++]); };
  tick(); setInterval(tick, 30000);
})();

// Help page: filter questions
const fq = $('#faqSearch');
if (fq) fq.oninput = () => {
  const q = fq.value.trim().toLowerCase(); let n = 0;
  $$('#faq details').forEach(d => { const ok = !q || d.textContent.toLowerCase().includes(q); d.hidden = !ok; if (ok) n++; if (q && ok) d.open = true; });
  $('#faqNone').hidden = n > 0;
};

// Login: show / hide password
$$('[data-eye]').forEach(b => b.onclick = () => { const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; b.classList.toggle('on', i.type === 'text'); });

// Regional lands: select all / delete with confirmation
(() => {
  const f = $('#delForm'); if (!f) return;
  const all = $('#selAll'), one = () => $$('.selOne', f);
  if (all) all.onchange = () => one().forEach(c => c.checked = all.checked);
  $$('[data-del]', f).forEach(b => b.onclick = () => {
    if (b.dataset.del === 'sel' && !one().some(c => c.checked)) return alert(T.del_none);
    if (!confirm(f.dataset.confirm)) return;
    $('#delScope').value = b.dataset.del; f.submit();
  });
})();
