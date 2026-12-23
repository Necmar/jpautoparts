(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const store = {
    get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} }
  };
  const list = () => store.get('jp-list', []);
  const money = c => '$' + (c / 100).toLocaleString('en-CA', { minimumFractionDigits: 2 });
  const el = (tag, text, cls) => { const n = document.createElement(tag); if (text != null) n.textContent = text; if (cls) n.className = cls; return n; };
  const count = () => $$('[data-count]').forEach(n => n.textContent = list().reduce((t, x) => t + x.q, 0));
  const save = l => { store.set('jp-list', l); count(); };
  count();

  const menu = $('.menu');
  const mega = $('.mega'), openMenu = on => { $('#nav').classList.toggle('open', on); menu.setAttribute('aria-expanded', on); menu.textContent = on ? 'Close' : 'Menu'; };
  menu.onclick = () => openMenu(menu.getAttribute('aria-expanded') !== 'true');
  document.addEventListener('click', e => { if (mega.open && !mega.contains(e.target)) mega.open = false; });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (mega.open) { mega.open = false; $('summary', mega).focus(); } else if (menu.getAttribute('aria-expanded') === 'true') { openMenu(false); menu.focus(); }
  });
  const slides = $$('.slide'), dots = $$('[data-go]'), hold = $('.hold');
  if (slides.length) {
    let at = 0, run = !matchMedia('(prefers-reduced-motion:reduce)').matches;
    const go = i => { at = i % slides.length; slides.forEach((s, k) => s.classList.toggle('on', k === at)); dots.forEach((d, k) => k === at ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current')); };
    const stop = () => { run = false; hold.textContent = 'Play'; };
    if (!run) hold.textContent = 'Play';
    dots.forEach((d, i) => d.onclick = () => { stop(); go(i); });
    hold.onclick = () => { run = !run; hold.textContent = run ? 'Pause' : 'Play'; };
    $('.lookup').addEventListener('focusin', stop);
    setInterval(() => run && !document.hidden && go(at + 1), 7000);
  }

  const tabs = $$('[role=tab]');
  const pick = t => tabs.forEach(x => { const on = x === t; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !on; });
  tabs.forEach((t, i) => {
    t.onclick = () => pick(t);
    t.onkeydown = e => { const d = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (!d) return; const n = tabs[(i + d + tabs.length) % tabs.length]; pick(n); n.focus(); };
  });
  if (matchMedia('(max-width:980px)').matches) $('aside details')?.removeAttribute('open');
  $('#sort')?.addEventListener('change', e => e.target.form.submit());

  $$('.dept').forEach(d => {
    const i = $('.shot img', d), first = i.src;
    d.addEventListener('mouseover', e => { const a = e.target.closest('[data-shot]'); if (a) i.src = a.dataset.shot; });
    d.addEventListener('mouseleave', () => i.src = first);
  });

  let timer;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-add]'); if (!b) return;
    const p = JSON.parse(b.dataset.add), l = list(), hit = l.find(x => x.b === p.b && x.n === p.n);
    hit ? hit.q++ : l.push({ ...p, q: 1 }); save(l);
    const t = $('.toast'); t.textContent = `${p.b === 'Sample' ? p.d : p.b + ' ' + p.n} added to your list`; t.classList.add('on');
    clearTimeout(timer); timer = setTimeout(() => t.classList.remove('on'), 2500);
  });

  $$('.finder').forEach(f => {
    const { year, make, model, engine } = f.elements; let job = 0;
    const ask = async (what, q) => { try { return await (await fetch(`/api/${what}?` + new URLSearchParams(q))).json(); } catch { return []; } };
    const clear = (sel, text) => { sel.replaceChildren(new Option(text, '')); sel.disabled = true; };
    const load = async (sel, what, q, label) => {
      const n = ++job; clear(sel, 'Loading');
      const v = await ask(what, q); if (n !== job) return false;
      v.forEach(x => sel.add(new Option(x, x))); sel.options[0].text = v.length ? label : 'Not available, please call'; sel.disabled = !v.length;
      return true;
    };
    year.onchange = async () => {
      const was = make.value; clear(model, 'Model'); clear(engine, 'Engine');
      if (!year.value) { job++; return clear(make, 'Make'); }
      if (await load(make, 'makes', { year: year.value }, 'Make') && was && [...make.options].some(o => o.value === was)) { make.value = was; make.onchange(); }
    };
    make.onchange = () => { clear(engine, 'Engine'); if (make.value) load(model, 'models', { year: year.value, make: make.value }, 'Model'); else { job++; clear(model, 'Model'); } };
    model.onchange = async () => {
      const n = ++job; clear(engine, 'Engine'); if (!model.value) return;
      const v = await ask('engines', { year: year.value, make: make.value, model: model.value }); if (n !== job) return;
      const g = Object.entries(v); engine.options[0].text = g.length ? 'Any engine' : 'Tell us when you order'; engine.disabled = !g.length;
      g.forEach(([fuel, l]) => { const o = document.createElement('optgroup'); o.label = fuel; l.forEach(([t, r]) => o.append(new Option(`${t}, ${r}`, t))); engine.append(o); });
    };
    f.addEventListener('submit', () => store.set('jp-car', `${year.value} ${make.value} ${model.value}` + (engine.value ? `, ${engine.value}` : '')));
    if (year.value && !make.value) year.onchange();
  });

  $('.vin')?.addEventListener('submit', async e => {
    e.preventDefault();
    const i = $('#vin'), h = $('.hint'), v = i.value.toUpperCase().replace(/[\s-]/g, ''); i.value = v;
    const say = (t, bad) => { h.textContent = t; h.classList.toggle('bad', !!bad); };
    if (!/^[A-HJ-NPR-Z0-9]{17}$/.test(v)) return say('A VIN has 17 letters and numbers, without I, O or Q.', true);
    say('Looking up your VIN');
    try {
      const d = (await (await fetch(`https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValues/${v}?format=json`)).json()).Results[0];
      if (!d.Make || !d.ModelYear || !d.Model) return say('We could not read this VIN. Check it, or choose your vehicle above.', true);
      const mk = { BMW: 'BMW', GMC: 'GMC', MINI: 'MINI' }[d.Make] || d.Make.toLowerCase().replace(/(^|[ -])\w/g, c => c.toUpperCase());
      store.set('jp-car', `${d.ModelYear} ${mk} ${d.Model}, VIN ${v}`);
      const l = parseFloat(d.DisplacementL), eng = l ? `${l.toFixed(1)}L${d.EngineCylinders ? ` ${d.EngineCylinders}-cyl` : ''}` : '';
      location.href = '/parts?' + new URLSearchParams({ year: d.ModelYear, make: mk, model: d.Model, ...(eng && { engine: eng }) });
    } catch { say('The VIN service does not answer. Choose your vehicle above, or call us.', true); }
  });

  const deliver = (e, subject, text) => {
    if (e.submitter?.value === 'mail') location.href = `mailto:info@jpparts.ca?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(text)}`;
    else window.open('https://wa.me/12896374422?text=' + encodeURIComponent(text), '_blank', 'noopener');
  };
  $('#trade')?.addEventListener('submit', e => {
    e.preventDefault();
    const v = id => $('#t-' + id).value.trim(), err = $('.err'), miss = ['biz', 'name', 'phone'].find(k => !v(k)); err.textContent = '';
    if (miss) { err.textContent = 'Fill in your business name, your name and a phone number.'; $('#t-' + miss).focus(); return; }
    deliver(e, 'Trade pricing request from ' + v('biz'), ['Trade pricing request for JP Auto Parts', '', 'Business: ' + v('biz'), 'Type: ' + v('type'), 'Name: ' + v('name'), 'Phone: ' + v('phone'), v('note') && '\nWe buy most: ' + v('note')].filter(x => x || x === '').join('\n').trim());
  });

  const box = $('#lines'); if (!box) return;
  const draw = () => {
    const l = list(); box.replaceChildren();
    if (!l.length) {
      const p = el('p', 'Your list is empty. '), a = el('a', 'Browse parts'); a.href = '/parts';
      p.append(a, ', or describe what you need in the form.'); box.append(p); return;
    }
    l.forEach((x, i) => {
      const r = el('div', null, 'line'), d = el('div'), q = el('input'), rm = el('button', 'Remove');
      d.append(el('strong', x.d), `${x.b} ${x.n}`);
      q.type = 'number'; q.min = 1; q.max = 99; q.value = x.q; q.setAttribute('aria-label', `Quantity of ${x.b} ${x.n}`);
      q.onchange = () => { l[i].q = Math.min(99, Math.max(1, parseInt(q.value) || 1)); save(l); draw(); };
      rm.type = 'button'; rm.setAttribute('aria-label', `Remove ${x.b} ${x.n}`); rm.onclick = () => { l.splice(i, 1); save(l); draw(); };
      r.append(d, q, el('span', money(x.p * x.q), 'price'), rm); box.append(r);
    });
    const s = el('p', null, 'sum'); s.append(el('span', 'Total before tax'), el('span', money(l.reduce((t, x) => t + x.p * x.q, 0)))); box.append(s);
  };
  draw();
  const f = $('#send'), val = id => $('#r-' + id).value.trim(); $('#r-car').value = store.get('jp-car', '');
  f.addEventListener('submit', e => {
    e.preventDefault();
    const l = list(), err = $('.err'); err.textContent = '';
    if (!val('name') || !val('phone')) { err.textContent = 'Fill in your name and phone number so we can answer.'; $(val('name') ? '#r-phone' : '#r-name').focus(); return; }
    if (!l.length && !val('note')) { err.textContent = 'Add a part, or describe what you need.'; $('#r-note').focus(); return; }
    const t = ['Parts request for JP Auto Parts', '', val('biz') && 'Business: ' + val('biz'), 'Name: ' + val('name'), 'Phone: ' + val('phone'), val('car') && 'Vehicle: ' + val('car'), val('get'), '',
      ...l.map(x => `${x.q} x ${x.b} ${x.n}, ${x.d}, ${money(x.p)} each`), l.length ? 'Total before tax: ' + money(l.reduce((s, x) => s + x.p * x.q, 0)) : null, val('note') ? '\n' + val('note') : null].filter(x => x || x === '').join('\n');
    deliver(e, 'Parts request from ' + (val('biz') || val('name')), t);
  });
})();
