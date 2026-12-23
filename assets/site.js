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

  let timer;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-add]'); if (!b) return;
    const p = JSON.parse(b.dataset.add), l = list(), hit = l.find(x => x.b === p.b && x.n === p.n);
    hit ? hit.q++ : l.push({ ...p, q: 1 }); save(l);
    const t = $('.toast'); t.textContent = `${p.d.split(',')[0]} added to your list`; t.classList.add('on');
    clearTimeout(timer); timer = setTimeout(() => t.classList.remove('on'), 2500);
  });

  const carText = c => `${c.year} ${c.make} ${c.model}` + (c.engine ? `, ${c.engine}` : '');
  const remember = (c, vin) => { store.set('jp-vehicle', c); store.set('jp-car', carText(c) + (vin ? `, VIN ${vin}` : '')); };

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
    f.addEventListener('submit', () => remember({ year: year.value, make: make.value, model: model.value, engine: engine.value }));
    const car = store.get('jp-vehicle', null), last = $('.last', f);
    if (year.value) { if (!make.value) year.onchange(); return; }
    if (!car?.year) return;
    (async () => {
      const set = (sel, v) => { if (![...sel.options].some(o => o.value === v)) return false; sel.value = v; return true; };
      if (!set(year, String(car.year))) return;
      if (!await load(make, 'makes', { year: car.year }, 'Make') || !set(make, car.make)) return;
      if (!await load(model, 'models', { year: car.year, make: car.make }, 'Model')) return;
      if (!set(model, car.model)) return;
      await model.onchange(); if (car.engine) set(engine, car.engine);
      const b = el('button', 'Clear'); b.type = 'button';
      b.onclick = () => { store.set('jp-vehicle', null); store.set('jp-car', ''); last.hidden = true; year.value = ''; year.onchange(); year.focus(); };
      last.replaceChildren('This is the vehicle you chose last time. ', b); last.hidden = false;
      [year, make, model].forEach(s => s.addEventListener('change', () => last.hidden = true, { once: true }));
    })();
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
      const l = parseFloat(d.DisplacementL), eng = l ? `${l.toFixed(1)}L${d.EngineCylinders ? ` ${d.EngineCylinders}-cyl` : ''}` : '';
      remember({ year: d.ModelYear, make: mk, model: d.Model, engine: eng }, v);
      location.href = '/parts?' + new URLSearchParams({ year: d.ModelYear, make: mk, model: d.Model, ...(eng && { engine: eng }) });
    } catch { say('The VIN service does not answer. Choose your vehicle above, or call us.', true); }
  });

  /* photos from a phone are often 5 MB or more: make them smaller before sending */
  const shrink = async file => {
    try {
      const img = await createImageBitmap(file, { imageOrientation: 'from-image' }), k = Math.min(1, 1600 / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      return await new Promise(ok => c.toBlob(b => ok(b && b.size < file.size ? b : file), 'image/jpeg', .85));
    } catch { return file; }
  };
  let redraw = null;
  $$('[data-send]').forEach(f => {
    if (f.elements.car && !f.elements.car.value) f.elements.car.value = store.get('jp-car', '');
    f.addEventListener('input', e => e.target.removeAttribute('aria-invalid'));
    f.addEventListener('submit', async e => {
      e.preventDefault();
      const b = $('.btn:not(.plain)', f), label = b.textContent, err = $('.err', f), kind = f.elements.kind.value; if (b.disabled) return;
      $$('[aria-invalid]', f).forEach(x => x.removeAttribute('aria-invalid'));
      err.textContent = ''; b.disabled = true; b.textContent = 'Sending';
      if (kind !== 'quick' && f.elements.items) f.elements.items.value = JSON.stringify(list().map(x => ({ b: x.b, n: x.n, q: x.q })));
      const d = new FormData(f), file = f.elements.photo?.files[0];
      if (file) { const s = await shrink(file); d.set('photo', s, s === file ? file.name : 'photo.jpg'); }
      let a; try { a = await (await fetch('/send', { method: 'POST', body: d })).json(); } catch { a = { error: 'Your request did not go through. Check your connection, or call 416-398-5555.' }; }
      if (!a.ok) {
        err.textContent = a.error; b.disabled = false; b.textContent = label;
        const x = a.field && f.elements[a.field]; if (x) { x.setAttribute('aria-invalid', 'true'); x.focus(); } return;
      }
      if (kind === 'list' || kind === 'order') { save([]); redraw?.(); }
      const done = el('div', null, 'sent'), h = el('h2', a.order ? 'Order placed' : 'Request sent'); h.tabIndex = -1;
      done.append(h, el('p', 'Thank you. The sales desk checks it and contacts you.'), el('p', `Your reference: ${a.ref}`, 'ref'));
      if (a.mail) done.append(el('p', 'We also sent you a confirmation by email.'));
      if (a.order) { const v = el('p'), w = el('a', 'View your order'); w.href = a.order; v.append(w); done.append(v); }
      const call = el('p', 'Questions? Call '), t = el('a', '416-398-5555'); t.href = 'tel:+14163985555'; call.append(t); done.append(call);
      f.replaceChildren(done); h.focus();
    });
  });

  const ask = $('#ask'), askForm = ask.querySelector('form'), blank = [...askForm.childNodes];
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-ask]'); if (!b) return;
    const p = JSON.parse(b.dataset.ask); askForm.replaceChildren(...blank);
    const s = $('.btn', askForm); s.disabled = false; s.textContent = 'Send request'; $('.err', askForm).textContent = ''; askForm.elements.note.value = '';
    askForm.elements.part.value = `${p.b === 'Sample' ? '' : p.b + ' '}${p.n}, ${p.d}`; askForm.elements.items.value = JSON.stringify([{ b: p.b, n: p.n, q: 1 }]);
    askForm.elements.car.value = store.get('jp-car', '');
    $('.ask-part').replaceChildren(el('b', p.d), `${p.b === 'Sample' ? '' : p.b + ' '}${p.n}`); ask.showModal();
  });
  $('.close', ask).onclick = () => ask.close();
  ask.addEventListener('click', e => { if (e.target === ask) ask.close(); });

  $('[data-again]')?.addEventListener('click', e => {
    const l = list(); JSON.parse(e.target.dataset.again).forEach(p => { const h = l.find(x => x.b === p.b && x.n === p.n); h ? h.q = Math.min(999, h.q + p.q) : l.push(p); });
    save(l); location.href = '/request';
  });
  $('[data-fill]')?.addEventListener('click', () => { const v = $('#all').value; $$('[data-pct]').forEach(x => x.value = v); });
  $('#pricelist')?.addEventListener('submit', async e => {
    e.preventDefault(); const f = e.target, file = f.elements.file.files[0], out = $('.err', f), b = $('.btn', f); if (!file) { out.textContent = 'Choose a file first.'; return; }
    b.disabled = true; const step = 900000;
    try {
      for (let at = 0; at < file.size; at += step) {
        out.textContent = at + step < file.size ? `Uploading, ${Math.round(at / file.size * 100)}%` : 'Reading the price list. This can take a minute.';
        const a = await (await fetch(`/admin/upload?at=${at}&total=${file.size}`, { method: 'POST', headers: { 'X-CSRF': f.elements.csrf.value, 'Content-Type': 'application/octet-stream' }, body: file.slice(at, at + step) })).json();
        if (!a.ok) throw a.error; if (a.done) { location.href = '/admin/prices?ok=prices'; return; }
      }
    } catch (x) { out.textContent = typeof x === 'string' ? x : 'The upload was interrupted. Try again.'; b.disabled = false; }
  });

  const box = $('#lines'); if (!box) return;
  const total = l => l.reduce((t, x) => t + (x.p || 0) * x.q, 0);
  const draw = redraw = () => {
    const l = list(); box.replaceChildren();
    if (!l.length) {
      const p = el('p', 'Your list is empty. '), a = el('a', 'Browse parts'); a.href = '/parts';
      p.append(a, ', paste part numbers below, or describe what you need in the form.'); box.append(p);
    } else {
      l.forEach((x, i) => {
        const name = `${x.b && x.b !== 'Sample' ? x.b + ' ' : ''}${x.n}`, r = el('div', null, 'line'), d = el('div'), q = el('input'), rm = el('button', 'Remove');
        d.append(el('strong', x.d), name);
        q.type = 'number'; q.min = 1; q.max = 999; q.value = x.q; q.setAttribute('aria-label', `Quantity of ${name}`);
        q.onchange = () => { l[i].q = Math.min(999, Math.max(1, parseInt(q.value) || 1)); save(l); draw(); };
        rm.type = 'button'; rm.setAttribute('aria-label', `Remove ${name}`); rm.onclick = () => { l.splice(i, 1); save(l); draw(); };
        r.append(d, q, el('span', x.p == null ? 'On request' : money(x.p * x.q), 'price'), rm); box.append(r);
      });
      const s = el('p', null, 'sum'); s.append(el('span', l.some(x => x.p == null) ? 'Total before tax, without the parts on request' : 'Total before tax'), el('span', money(total(l)))); box.append(s);
    }
    if ($('#wa')) $('#wa').href = 'https://wa.me/12896374422' + (l.length ? '?text=' + encodeURIComponent(['Parts request for JP Auto Parts', '', ...l.map(x => `${x.q} x ${x.b} ${x.n}, ${x.d}`)].join('\n').slice(0, 1800)) : '');
  };
  draw();
  /* prices can differ since the part was added, for example after logging in */
  if (list().some(x => x.b)) fetch('/api/prices', { method: 'POST', body: JSON.stringify(list().map(x => ({ b: x.b, n: x.n }))) }).then(r => r.json()).then(p => { const l = list(); if (p.length !== l.length) return; l.forEach((x, i) => { if (p[i] != null) x.p = p[i]; }); save(l); draw(); }).catch(() => {});

  /* "1355076R 4", "4 x 1355076R", "1355076R;4" or two columns from Excel */
  const parse = t => t.split(/\r?\n/).map(s => s.trim()).filter(Boolean).map(s => {
    let m;
    if ((m = s.match(/^(\d{1,3})\s*(?:x|×|pcs?)\s+(.+)$/i))) return { n: m[2].trim(), q: +m[1] };
    if ((m = s.match(/^(.*?\S)(?:\s*[\t;,]\s*|\s+(?:x|×)?\s*|\s*×\s*)(\d{1,3})\s*(?:x|pcs?)?$/i))) return { n: m[1].trim(), q: +m[2] };
    return { n: s, q: 1 };
  }).map(x => ({ n: x.n.slice(0, 40), q: Math.max(1, x.q) })).slice(0, 200);
  const put = p => { const l = list(), hit = l.find(x => x.b === p.b && x.n === p.n); hit ? hit.q = Math.min(999, hit.q + p.q) : l.push(p); save(l); draw(); };
  $('#check').onclick = async () => {
    const t = $('#bulk'), out = $('.found'), b = $('#check'); let want = parse(t.value);
    if (!want.length) { out.replaceChildren(el('p', 'Paste at least one part number.')); t.focus(); return; }
    b.disabled = true;
    const ask = async w => (await fetch('/api/match', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(w) })).json();
    let hits;
    try {
      hits = await ask(want);
      /* "AB 12" can be one number instead of a number and a quantity */
      const whole = want.map((x, i) => ({ n: hits[i].length || x.q === 1 ? '' : `${x.n} ${x.q}`, q: 1 }));
      if (whole.some(x => x.n)) (await ask(whole)).forEach((h, i) => { if (h.length) { hits[i] = h; want[i] = whole[i]; } });
    } catch { out.replaceChildren(el('p', 'The part numbers could not be checked. Try again, or put them in the form.')); b.disabled = false; return; }
    let ok = 0; const open = [], none = [];
    want.forEach((x, i) => { const h = hits[i]; if (h.length === 1) { put({ ...h[0], q: x.q }); ok++; } else if (h.length) open.push([x, h]); else { put({ b: '', n: x.n, d: 'Part number we check for you', p: null, q: x.q }); none.push(x.n); } });
    out.replaceChildren(); b.disabled = false; t.value = '';
    if (ok) out.append(el('p', `${ok} part ${ok === 1 ? 'number' : 'numbers'} added to your list.`));
    if (none.length) out.append(el('p', `Not in our price list: ${none.join(', ')}. They are on your list and the sales desk checks them for you.`));
    open.forEach(([x, h]) => {
      const g = el('div', null, 'choice'); g.append(el('p', `${x.n} is available from ${h.length} brands. Which one do you want?`));
      h.forEach(p => { const c = el('button', `${p.b}, ${p.d}, ${money(p.p)}`, 'btn plain small'); c.type = 'button'; c.onclick = () => { put({ ...p, q: x.q }); g.replaceChildren(el('p', `${p.b} ${p.n} added to your list.`)); }; g.append(c); });
      out.append(g);
    });
  };
})();
