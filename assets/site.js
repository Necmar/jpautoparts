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
  menu.onclick = () => menu.setAttribute('aria-expanded', $('#nav').classList.toggle('open'));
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
    const t = $('.toast'); t.textContent = `${p.b === 'Sample' ? p.d : p.b + ' ' + p.n} added to your list`; t.classList.add('on');
    clearTimeout(timer); timer = setTimeout(() => t.classList.remove('on'), 2500);
  });

  $$('.finder').forEach(f => {
    const { year, make, model } = f.elements; let job = 0;
    const load = async (sel, url, label) => {
      const n = ++job; sel.length = 1; sel.disabled = true; sel.options[0].text = 'Loading';
      let v = []; try { v = await (await fetch(url)).json(); } catch {}
      if (!v.length && sel === model) try {
        const r = await (await fetch(`https://vpic.nhtsa.dot.gov/api/vehicles/GetModelsForMakeYear/make/${encodeURIComponent(make.value)}/modelyear/${year.value}?format=json`)).json();
        v = [...new Set(r.Results.filter(x => x.Make_Name.toLowerCase() === make.value.toLowerCase()).map(x => x.Model_Name))].sort();
      } catch {}
      if (n !== job) return;
      v.forEach(x => sel.add(new Option(x, x))); sel.options[0].text = v.length ? label : 'Not available, please call'; sel.disabled = !v.length;
    };
    year.onchange = async () => {
      const was = make.value; model.length = 1; model.disabled = true;
      if (!year.value) { make.length = 1; make.disabled = true; return; }
      await load(make, '/api/makes?year=' + year.value, 'Make');
      if (was && [...make.options].some(o => o.value === was)) { make.value = was; make.onchange(); }
    };
    make.onchange = () => { if (make.value) load(model, `/api/models?year=${year.value}&make=${encodeURIComponent(make.value)}`, 'Model'); else { model.length = 1; model.disabled = true; } };
    f.addEventListener('submit', () => store.set('jp-car', `${year.value} ${make.value} ${model.value}`));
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
      location.href = '/parts?' + new URLSearchParams({ year: d.ModelYear, make: mk, model: d.Model });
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
