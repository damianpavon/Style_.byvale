/* Style by Vale · reserva de horas.
   Flujo: tratamiento → profesional → fecha → hora → datos.
   Las horas salen de /api/availability.php, que usa la agenda propia de cada profesional. */
(() => {
  const root = document.getElementById('booking');
  const dataEl = document.getElementById('booking-data');
  if (!root || !dataEl) return;

  const data = JSON.parse(dataEl.textContent);
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const $ = (id) => document.getElementById(id);
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const form = $('booking-form');
  const elCategory = $('bk-category');
  const elService = $('bk-service');
  const elPros = $('bk-pros');
  const elCal = $('bk-cal');
  const elCalDays = $('cal-days');
  const elCalTitle = $('cal-title');
  const elCalNote = $('cal-note');
  const btnPrev = $('cal-prev');
  const btnNext = $('cal-next');
  const elSlots = $('bk-slots');
  const elMsg = $('bk-msg');
  const btnSubmit = $('bk-submit');
  const elDone = $('bk-done');
  const elSummary = $('bk-summary');
  const steps = { pro: $('step-pro'), date: $('step-date'), time: $('step-time'), data: $('step-data'), service: $('step-service') };
  const sum = { service: $('sum-service'), duration: $('sum-duration'), price: $('sum-price'), pro: $('sum-pro'), when: $('sum-when') };

  const state = { serviceId: null, professionalId: null, preferredPro: null, date: null, time: null, y: 0, m: 0, days: {} };
  const seq = { month: 0, slots: 0 };

  const servicesById = new Map();
  data.categories.forEach((c) => c.services.forEach((s) => servicesById.set(s.id, { ...s, categoryId: c.id })));

  // ----- utilidades -----
  const pad = (n) => String(n).padStart(2, '0');
  const ymd = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
  const parseYmd = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
  const money = (n) => (n == null ? 'Consultar' : '$' + n.toLocaleString('es-CL'));
  const duration = (min) => {
    const h = Math.floor(min / 60), r = min % 60;
    return h && r ? `${h} h ${r} min` : h ? `${h} h` : `${r} min`;
  };
  const monthTitle = (y, m) => new Intl.DateTimeFormat('es-CL', { month: 'long', year: 'numeric' }).format(new Date(y, m, 1));
  const dayTitle = (s) => new Intl.DateTimeFormat('es-CL', { weekday: 'long', day: 'numeric', month: 'long' }).format(parseYmd(s));

  const el = (tag, attrs = {}, ...kids) => {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v === false || v == null) continue;
      if (k === 'class') node.className = v;
      else if (k === 'text') node.textContent = v;
      else node.setAttribute(k, v === true ? '' : v);
    }
    node.append(...kids);
    return node;
  };

  const say = (text, kind) => {
    elMsg.textContent = text;
    elMsg.className = 'form-msg' + (kind ? ' is-' + kind : '');
  };

  const api = async (path, params) => {
    const res = await fetch(`${path}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } });
    const json = await res.json().catch(() => ({}));
    if (!res.ok || !json.ok) throw new Error(json.error || 'No pudimos cargar la disponibilidad.');
    return json;
  };

  const today = parseYmd(data.today);
  const last = parseYmd(data.lastDate);
  const monthIndex = (y, m) => y * 12 + m;

  // ----- estado visual de los pasos -----
  function paint() {
    const s = servicesById.get(state.serviceId);
    const p = data.professionals[state.professionalId];

    steps.pro.classList.toggle('is-locked', !s);
    steps.date.classList.toggle('is-locked', !p);
    steps.time.classList.toggle('is-locked', !state.date);
    steps.data.classList.toggle('is-locked', !state.time);

    steps.service.classList.toggle('is-done', !!s);
    steps.pro.classList.toggle('is-done', !!p);
    steps.date.classList.toggle('is-done', !!state.date);
    steps.time.classList.toggle('is-done', !!state.time);

    elCal.hidden = !p;

    sum.service.textContent = s ? s.name : 'Sin elegir';
    sum.duration.textContent = s ? duration(s.duration) : '—';
    sum.price.textContent = s ? money(s.price) : '—';
    sum.pro.textContent = p ? p.name : 'Sin elegir';
    sum.when.textContent = state.date
      ? cap(dayTitle(state.date)) + (state.time ? `, ${state.time}` : '')
      : 'Sin elegir';
  }

  // ----- 1. Servicio -----
  elCategory.append(
    el('option', { value: '', text: 'Elige una categoría' }),
    ...data.categories.map((c) => el('option', { value: c.id, text: c.name }))
  );

  function fillServices() {
    const cat = data.categories.find((c) => String(c.id) === elCategory.value);
    elService.replaceChildren(el('option', { value: '', text: cat ? 'Elige un tratamiento' : 'Primero elige una categoría' }));
    elService.disabled = !cat;
    if (!cat) return;
    const groups = new Map();
    cat.services.forEach((s) => {
      const key = s.group || '';
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push(s);
    });
    groups.forEach((list, name) => {
      const options = list.map((s) => el('option', { value: s.id, text: s.name }));
      elService.append(...(name ? [el('optgroup', { label: name }, ...options)] : options));
    });
  }

  function setService(id) {
    state.serviceId = id || null;
    state.professionalId = null;
    state.date = null;
    state.time = null;
    renderPros();
    clearDateAndTime();
    paint();
  }

  // ----- 2. Profesional -----
  function renderPros() {
    elPros.replaceChildren();
    if (!state.serviceId) return;
    const list = Object.values(data.professionals).filter((p) => p.services.includes(state.serviceId));
    if (!list.length) {
      elPros.append(el('p', { class: 'step__hint', text: 'Por ahora ninguna profesional atiende este tratamiento. Escríbenos por WhatsApp y lo coordinamos.' }));
      return;
    }
    list.forEach((p) => {
      const avatar = el('span', { class: 'pro-pick__avatar' });
      if (p.photo) avatar.append(el('img', { src: p.photo, alt: '' }));
      else avatar.textContent = p.name.trim().charAt(0).toUpperCase();

      const rating = el('span', { class: 'pro-pick__rating' });
      if (p.count > 0) {
        rating.append(el('span', { class: 'stars', style: `--rating:${p.avg}`, role: 'img', 'aria-label': `${p.avg} de 5` }), ` ${String(p.avg).replace('.', ',')} (${p.count})`);
      } else {
        rating.textContent = 'Aún sin opiniones';
      }

      const input = el('input', { type: 'radio', name: 'professional', value: p.id });
      input.addEventListener('change', () => setProfessional(p.id));
      elPros.append(el('label', { class: 'pro-pick' }, input,
        el('span', { class: 'pro-pick__body' }, avatar,
          el('span', { class: 'pro-pick__text' }, el('span', { class: 'pro-pick__name', text: p.name }), rating))));
    });

    const wanted = list.find((p) => p.id === state.preferredPro) || (list.length === 1 ? list[0] : null);
    if (wanted) {
      elPros.querySelector(`input[value="${wanted.id}"]`).checked = true;
      setProfessional(wanted.id);
    }
  }

  async function setProfessional(id) {
    state.professionalId = id;
    state.date = null;
    state.time = null;
    clearDateAndTime();
    state.y = today.getFullYear();
    state.m = today.getMonth();
    paint();
    await loadMonth(true);
  }

  // ----- 3. Fecha -----
  function clearDateAndTime() {
    elSlots.replaceChildren();
    elCalDays.replaceChildren();
    state.days = {};
  }

  async function loadMonth(autoAdvance = false) {
    const token = ++seq.month;
    elCalTitle.textContent = cap(monthTitle(state.y, state.m));
    elCalDays.setAttribute('aria-busy', 'true');
    try {
      const json = await api('/api/availability.php', {
        professional_id: state.professionalId,
        service_id: state.serviceId,
        month: `${state.y}-${pad(state.m + 1)}`,
      });
      if (token !== seq.month) return;
      state.days = json.days || {};
      // Si este mes no tiene horas, salta al siguiente que sí tenga (hasta el límite de reservas).
      if (autoAdvance && !Object.keys(state.days).length && monthIndex(state.y, state.m) < monthIndex(last.getFullYear(), last.getMonth())) {
        state.m += 1;
        if (state.m > 11) { state.m = 0; state.y += 1; }
        return loadMonth(true);
      }
    } catch (err) {
      if (token !== seq.month) return;
      state.days = {};
      elCalNote.textContent = err.message;
      elCalDays.removeAttribute('aria-busy');
      renderCalendar(err.message);
      return;
    }
    elCalDays.removeAttribute('aria-busy');
    renderCalendar();
  }

  function renderCalendar(errorText = '') {
    elCalTitle.textContent = cap(monthTitle(state.y, state.m));
    const lead = (new Date(state.y, state.m, 1).getDay() + 6) % 7; // semana desde el lunes
    const total = new Date(state.y, state.m + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < lead; i++) cells.push(el('span'));
    for (let d = 1; d <= total; d++) {
      const key = ymd(state.y, state.m, d);
      const count = state.days[key] || 0;
      const btn = el('button', {
        type: 'button',
        class: 'cal__day' + (count ? ' has-slots' : ''),
        'aria-pressed': state.date === key ? 'true' : 'false',
        'aria-label': count ? `${dayTitle(key)}, ${count} horas libres` : `${dayTitle(key)}, sin horas`,
        text: String(d),
        disabled: !count,
      });
      btn.addEventListener('click', () => selectDate(key));
      cells.push(btn);
    }
    elCalDays.replaceChildren(...cells);
    btnPrev.disabled = monthIndex(state.y, state.m) <= monthIndex(today.getFullYear(), today.getMonth());
    btnNext.disabled = monthIndex(state.y, state.m) >= monthIndex(last.getFullYear(), last.getMonth());
    elCalNote.textContent = errorText || (Object.keys(state.days).length
      ? ''
      : 'No hay horas libres en este mes. Prueba con otro mes u otra profesional.');
  }

  function shiftMonth(delta) {
    const d = new Date(state.y, state.m + delta, 1);
    state.y = d.getFullYear();
    state.m = d.getMonth();
    loadMonth(false);
  }
  btnPrev.addEventListener('click', () => shiftMonth(-1));
  btnNext.addEventListener('click', () => shiftMonth(1));

  // ----- 4. Hora -----
  async function selectDate(key) {
    state.date = key;
    state.time = null;
    paint();
    renderCalendar();
    const token = ++seq.slots;
    elSlots.replaceChildren(el('p', { class: 'slots__empty', text: 'Buscando horas…' }));
    try {
      const json = await api('/api/availability.php', {
        professional_id: state.professionalId,
        service_id: state.serviceId,
        date: key,
      });
      if (token !== seq.slots) return;
      renderSlots(json.slots || []);
    } catch (err) {
      if (token !== seq.slots) return;
      elSlots.replaceChildren(el('p', { class: 'slots__empty', text: err.message }));
    }
  }

  function renderSlots(slots) {
    if (!slots.length) {
      elSlots.replaceChildren(el('p', { class: 'slots__empty', text: 'Ese día ya no tiene horas libres. Elige otra fecha.' }));
      return;
    }
    elSlots.replaceChildren(...slots.map((t) => {
      const input = el('input', { type: 'radio', name: 'time', value: t });
      input.addEventListener('change', () => {
        state.time = t;
        say('', '');
        paint();
      });
      return el('label', { class: 'slot' }, input, el('span', { text: t }));
    }));
  }

  // ----- 5. Datos y envío -----
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    say('', '');
    if (!state.serviceId || !state.professionalId || !state.date || !state.time) {
      return say('Elige tratamiento, profesional, fecha y hora.', 'error');
    }
    const fd = new FormData(form);
    const name = String(fd.get('name') || '').trim();
    const phone = String(fd.get('phone') || '');
    const email = String(fd.get('email') || '').trim();
    if (name.length < 2) return say('Escribe tu nombre.', 'error');
    if (phone.replace(/\D/g, '').length < 8) return say('Ingresa un teléfono válido, por ejemplo +56 9 1234 5678.', 'error');
    if (!/^\S+@\S+\.\S+$/.test(email)) return say('Ingresa un correo válido.', 'error');

    fd.set('service_id', state.serviceId);
    fd.set('professional_id', state.professionalId);
    fd.set('date', state.date);
    fd.set('time', state.time);

    btnSubmit.disabled = true;
    say('Enviando tu solicitud…', '');
    try {
      const res = await fetch('/api/book.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
      });
      const json = await res.json().catch(() => ({}));
      if (res.status === 409) {
        say(json.error || 'Esa hora ya no está disponible. Elige otra.', 'error');
        state.time = null;
        await loadMonth(false);
        await selectDate(state.date);
        return;
      }
      if (!res.ok || !json.ok) throw new Error(json.error || 'No pudimos registrar tu reserva. Inténtalo de nuevo.');
      showDone(json);
    } catch (err) {
      say(err.message, 'error');
    } finally {
      btnSubmit.disabled = false;
    }
  });

  function showDone(json) {
    $('done-code').textContent = json.code;
    $('done-detail').textContent = `${json.service} con ${json.professional}, ${json.date_label} a las ${json.time}.`;
    const wa = $('done-wa');
    wa.href = json.whatsapp_url || '#';
    wa.hidden = !json.whatsapp_url;
    form.hidden = true;
    elSummary.hidden = true;
    elDone.hidden = false;
    elDone.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
    elDone.focus({ preventScroll: true });
  }

  $('done-again').addEventListener('click', () => {
    form.reset();
    elCategory.value = '';
    fillServices();
    state.preferredPro = null;
    setService(null);
    say('', '');
    elDone.hidden = true;
    form.hidden = false;
    elSummary.hidden = false;
    elCategory.focus();
  });

  elCategory.addEventListener('change', () => {
    fillServices();
    setService(null);
  });
  elService.addEventListener('change', () => setService(Number(elService.value) || null));

  // ----- Entradas desde el catálogo y el equipo -----
  const goToBooking = () => {
    const target = $('agenda');
    target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
  };

  function chooseService(id) {
    const s = servicesById.get(id);
    if (!s) return;
    elCategory.value = String(s.categoryId);
    fillServices();
    elService.value = String(id);
    setService(id);
  }

  document.addEventListener('click', (e) => {
    const svcBtn = e.target.closest('[data-book-service]');
    if (svcBtn) {
      chooseService(Number(svcBtn.dataset.bookService));
      goToBooking();
      return;
    }
    const proBtn = e.target.closest('[data-book-pro]');
    if (proBtn) {
      state.preferredPro = Number(proBtn.dataset.bookPro);
      // Si ya hay un tratamiento elegido que ella realiza, queda seleccionada de inmediato.
      if (state.serviceId) renderPros();
      goToBooking();
    }
  });

  fillServices();
  paint();
})();
