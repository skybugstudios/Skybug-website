/* Skybug panel. The editor draws itself from config/schema.php. */
const $ = (s, el = document) => el.querySelector(s);
const csrf = document.body.dataset.csrf;

/** el('a.btn', {href: '/'}, 'text', node) */
function el(spec, props = {}, ...kids) {
  const [tag, ...classes] = spec.split('.');
  const n = document.createElement(tag || 'div');
  if (classes.length) n.className = classes.join(' ');
  for (const [k, v] of Object.entries(props)) {
    if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
    else if (v === true) n.setAttribute(k, '');
    else if (v !== false && v != null) n.setAttribute(k, v);
  }
  n.append(...kids.filter(k => k != null));
  return n;
}
function icon(name) {
  const t = document.createElement('template');
  t.innerHTML = `<svg class="ic" aria-hidden="true"><use href="/assets/admin/icons.svg#${name}"></use></svg>`;
  return t.content.firstChild;
}
const iconButton = (name, label, onclick, cls = '') => el('button.iconbtn' + cls, { type: 'button', title: label, 'aria-label': label, onclick }, icon(name));

function toast(message, { bad = false, action, run, stay = bad } = {}) {
  const t = el(bad ? 'div.toast.bad' : 'div.toast', {}, el('span', {}, message));
  if (action) t.append(el('button', { type: 'button', onclick: () => { t.remove(); run(); } }, action));
  if (stay) t.append(el('button', { type: 'button', onclick: () => t.remove() }, 'Close'));
  $('#toasts').append(t);
  if (!stay) setTimeout(() => t.remove(), action ? 8000 : 4000);
}
function ask(question, yes) {
  return new Promise(done => {
    const d = el('dialog.small', { 'aria-label': question }, el('h2', {}, question), el('div.row', {},
      el('button.btn', { type: 'button', onclick: () => d.close() }, 'Cancel'),
      el('button.btn.main', { type: 'button', onclick: () => d.close('yes') }, yes)));
    d.addEventListener('close', () => { d.remove(); done(d.returnValue === 'yes'); });
    document.body.append(d); d.showModal();
  });
}
async function send(url, options) {
  let r;
  try { r = await fetch(url, { method: 'POST', ...options, headers: { 'X-CSRF-Token': csrf, ...options.headers } }); }
  catch { return { ok: false, status: 0, data: { error: 'No connection. Check your internet, then try again.' } }; }
  const data = await r.json().catch(() => ({ error: 'The server sent an unexpected answer. Try again in a minute.' }));
  return { ok: r.ok, status: r.status, data };
}
const form = fields => { const f = new FormData(); for (const [k, v] of Object.entries(fields)) f.append(k, v); return f; };
const uploadLimit = Number(document.body.dataset.uploadLimit) || Infinity;
/** Makes a photo small enough to send. Gives back null if that can't be done, as with videos. */
async function fit(file) {
  if (file.size <= uploadLimit) return file;
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return null;
  const photo = await createImageBitmap(file).catch(() => null);
  if (!photo) return null;
  const type = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp';
  for (const side of [2560, 1920, 1280]) {
    const scale = Math.min(1, side / Math.max(photo.width, photo.height));
    const c = document.createElement('canvas');
    c.width = Math.max(1, Math.round(photo.width * scale)); c.height = Math.max(1, Math.round(photo.height * scale));
    c.getContext('2d').drawImage(photo, 0, 0, c.width, c.height);
    const blob = await new Promise(done => c.toBlob(done, type, .86));
    if (blob && blob.size <= uploadLimit) return new File([blob], file.name, { type: blob.type });
  }
  return null;
}
async function upload(original) {
  const file = await fit(original);
  if (!file) {
    toast(`${original.name}: This file is too big. The limit is ${Math.floor(uploadLimit / 1048576)} MB.${original.type.startsWith('video/') ? ' Put longer videos on YouTube and paste the link.' : ''}`, { bad: true });
    return null;
  }
  const r = await send('/admin/media/upload', { body: form({ file }) });
  if (!r.ok) toast(`${file.name}: ${r.data.error}`, { bad: true });
  return r.ok ? r.data.file : null;
}
const preview = url => /\.(mp4|webm)$/i.test(url) ? el('video', { src: url, muted: true, preload: 'metadata' }) : el('img', { src: url, alt: '', loading: 'lazy' });

/* ---------- menu, theme, confirmations ---------- */
const menu = $('#menu');
if (menu) {
  const open = on => { document.body.classList.toggle('menu-on', on); menu.setAttribute('aria-expanded', on); if (on) $('#side a').focus(); else menu.focus(); };
  menu.addEventListener('click', () => open(true));
  $('#scrim').addEventListener('click', () => open(false));
  addEventListener('keydown', e => { if (e.key === 'Escape' && document.body.classList.contains('menu-on')) open(false); });
}
$('#theme')?.addEventListener('click', () => {
  const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = t;
  try { localStorage.setItem('panel-theme', t); } catch {}
});
document.addEventListener('submit', async e => {
  const f = e.target;
  if (!f.dataset.confirm) return;
  e.preventDefault();
  if (await ask(f.dataset.confirm, $('button', f).textContent.trim())) f.submit();
});

/* ---------- media library page ---------- */
const drop = $('#drop');
if (drop) {
  const add = async files => {
    let done = 0;
    for (const file of files) { toast(`Uploading ${file.name}…`); if (await upload(file)) done++; }
    if (done) location.reload();
  };
  $('#files').addEventListener('change', e => add([...e.target.files]));
  drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
  drop.addEventListener('dragleave', () => drop.classList.remove('over'));
  drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('over'); add([...e.dataTransfer.files]); });
  $('#media').addEventListener('click', async e => {
    const b = e.target.closest('[data-delete]');
    if (!b) return;
    const li = b.closest('li');
    if (!await ask(`Delete ${$('b', li).textContent}? This can’t be undone.`, 'Delete file')) return;
    const r = await send('/admin/media/delete', { body: form({ url: li.dataset.url }) });
    if (r.ok) { li.remove(); toast('File deleted'); } else toast(r.data.error, { bad: true });
  });
}

/* ---------- picking a file ---------- */
async function pick(current, videos) {
  const r = await fetch('/admin/media/list').then(r => r.json()).catch(() => null);
  if (!r) { toast('The media library didn’t load. Reload the page and try again.', { bad: true }); return null; }
  return new Promise(done => {
    let chosen = null;
    const input = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif' + (videos ? ',video/mp4,video/webm' : '') });
    input.addEventListener('change', async () => { const f = input.files[0] && await upload(input.files[0]); if (f) { chosen = f.url; d.close(); } });
    const d = el('dialog', { 'aria-label': 'Choose a file' },
      el('header', {}, el('h2', {}, 'Choose a file'), el('label.btn.main', {}, icon('upload'), el('span', {}, 'Upload new'), input), iconButton('x', 'Close', () => d.close())),
      el('div.pick', {}, ...r.files.filter(f => videos || f.kind === 'image').map(f => el('button', { type: 'button', 'aria-pressed': String(f.url === current), title: f.name, onclick: () => { chosen = f.url; d.close(); } }, el('div.thumb', {}, preview(f.url)), el('span', {}, f.name)))));
    d.addEventListener('close', () => { d.remove(); done(chosen); });
    document.body.append(d); d.showModal();
  });
}

/* ---------- editor ---------- */
const source = $('#editor-data');
if (source) {
  const E = JSON.parse(source.textContent), root = $('#editor'), bar = $('#savebar'), state = $('#state'), saveBtn = $('#save');
  let data = E.data, revision = E.revision, saved = JSON.stringify(data), ids = 0;
  const dirty = () => JSON.stringify(data) !== saved;
  const changed = () => { const d = dirty(); bar.classList.toggle('dirty', d); state.textContent = d ? 'You have unsaved changes' : 'All changes are live'; };
  const blank = fields => Object.fromEntries(Object.entries(fields).map(([k, f]) => [k,
    f.type === 'list' || f.type === 'tags' ? [] : f.type === 'bool' ? false : f.type === 'number' ? 0 : f.type === 'gradient' ? '#2a2a2a,#c99a00' : f.type === 'select' ? Object.keys(f.options)[0] : '']));
  const slug = t => t.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

  /** Draws one field. `box` is the object that holds the value under `key`. */
  function field(f, box, key, path) {
    const id = 'f' + (++ids), set = v => { box[key] = v; changed(); };
    const wrap = el('div.f', { 'data-path': path });
    const note = el('small', { id: id + 'n' }, f.help || '');
    const err = el('small.err', { id: id + 'e' });
    const about = { id, 'aria-describedby': `${id}n ${id}e` };
    const wide = ['textarea', 'list', 'tags', 'image', 'media', 'bool'].includes(f.type);
    if (wide) wrap.classList.add('wide');
    if (f.type === 'list') return list(f, box, key, path, wrap, note, err);
    if (f.type === 'bool') {
      const i = el('input', { type: 'checkbox', ...about, onchange: e => set(e.target.checked) });
      i.checked = box[key];
      wrap.append(el('label.check', {}, i, el('span', {}, f.label)), note, err);
      return wrap;
    }
    const label = el('label', { for: id }, f.label + (f.required || ['tags'].includes(f.type) ? '' : ' (optional)'));
    wrap.append(label);
    let input;
    if (f.type === 'select') {
      input = el('select', { ...about, onchange: e => set(e.target.value) }, ...Object.entries(f.options).map(([v, t]) => el('option', { value: v }, t)));
      input.value = box[key];
    } else if (f.type === 'tags') {
      input = el('textarea', { ...about, rows: 3, oninput: e => set(e.target.value.split('\n').map(t => t.trim()).filter(Boolean)) });
      input.value = box[key].join('\n');
      note.textContent = [f.help, 'One per line.'].filter(Boolean).join(' ');
    } else if (f.type === 'gradient') {
      const parts = box[key].split(','), show = el('i');
      const paint = () => { show.style.background = `linear-gradient(135deg,${parts})`; };
      const one = (n, name, more = {}) => { const c = el('input', { type: 'color', 'aria-label': `${f.label}: ${name}`, ...more, oninput: e => { parts[n] = e.target.value; paint(); set(parts.join(',')); } }); c.value = parts[n]; return c; };
      input = el('div.colours', {}, one(0, 'start', { id }), one(1, 'end'), show);
      paint();
    } else if (f.type === 'image' || f.type === 'media') {
      const view = el('div.pv');
      const show = () => { view.replaceChildren(box[key] ? preview(box[key]) : 'None'); choose.lastChild.textContent = box[key] ? 'Change' : 'Choose file'; clear.hidden = !box[key]; };
      const choose = el('button.btn', { type: 'button', ...about, onclick: async () => { const u = await pick(box[key], f.type === 'media'); if (u) { set(u); show(); } } }, icon('image'), el('span'));
      const clear = el('button.btn', { type: 'button', onclick: () => { set(''); show(); } }, 'Remove');
      input = el('div.pic', {}, view, choose, clear);
      show();
    } else {
      const area = f.type === 'textarea';
      const type = { email: 'email', url: 'url', number: 'number' }[f.type] || 'text';
      input = el(area ? 'textarea' : 'input', { ...about, type: area ? null : type, min: type === 'number' ? 0 : null });
      input.value = box[key];
      const max = f.max;
      if (max && f.type !== 'number') {
        const c = el('span.count', { 'aria-hidden': 'true' });
        const n = () => { const l = [...input.value].length; c.textContent = `${l}/${max}`; c.classList.toggle('over', l > max); };
        n(); label.prepend(c); input.addEventListener('input', n);
      }
      input.addEventListener('input', () => { set(input.value); wrap.classList.remove('bad'); input.removeAttribute('aria-invalid'); err.textContent = ''; });
    }
    wrap.append(input, note, err);
    return wrap;
  }

  function list(f, box, key, path, wrap, note, err) {
    const rows = box[key], holder = el('div.items'), max = f.max || 200;
    const heading = el('span.lb', {}, f.label);
    const add = el('button.btn', { type: 'button' }, icon('plus'), el('span', {}, `Add ${f.item}`));
    const say = r => String(r[f.item_label] || `New ${f.item}`);
    const optionName = r => f.fields[f.item_label]?.options?.[r[f.item_label]] || say(r);
    const draw = (openAt = -1) => {
      const openRows = new Set([...holder.children].filter(c => c.classList.contains('on')).map(c => c.row));
      holder.replaceChildren(...rows.map((row, i) => {
        const name = el('span', {}, optionName(row)), on = openRows.has(row) || i === openAt;
        const inner = Object.entries(f.fields).find(([, x]) => x.type === 'list');
        const body = el('div.body.grid2');
        const fill = () => { if (!body.childElementCount) body.append(...Object.entries(f.fields).map(([k, x]) => field(x, row, k, `${path}.${i}.${k}`))); };
        const open = el('button.open', { type: 'button', 'aria-expanded': String(on), onclick: () => { fill(); const s = item.classList.toggle('on'); open.setAttribute('aria-expanded', s); } }, icon('down'), name, inner ? el('em', {}, `${row[inner[0]].length} ${row[inner[0]].length === 1 ? inner[1].item : inner[1].label.toLowerCase()}`) : null);
        const move = by => () => { rows.splice(i + by, 0, ...rows.splice(i, 1)); draw(); changed(); const b = holder.children[i + by].querySelectorAll(':scope>header .iconbtn'); (b[by < 0 ? 0 : 1].disabled ? b[by < 0 ? 1 : 0] : b[by < 0 ? 0 : 1]).focus(); };
        const item = el(on ? 'div.item.on' : 'div.item', { 'data-item': `${path}.${i}` }, el('header', {}, open));
        if (!f.fixed) {
          const up = iconButton('up', `Move ${optionName(row)} up`, move(-1)), down = iconButton('down', `Move ${optionName(row)} down`, move(1));
          up.disabled = i === 0; down.disabled = i === rows.length - 1;
          const copy = iconButton('copy', `Copy ${optionName(row)}`, () => {
            const c = structuredClone(row);
            for (const [k, x] of Object.entries(f.fields)) if (x.type === 'slug') c[k] = `${c[k]}-copy`;
            rows.splice(i + 1, 0, c); draw(i + 1); changed();
          });
          copy.disabled = rows.length >= max;
          const remove = iconButton('trash', `Remove ${optionName(row)}`, () => {
            rows.splice(i, 1); draw(); changed(); add.focus();
            toast(`Removed ${optionName(row)}`, { action: 'Undo', run: () => { rows.splice(Math.min(i, rows.length), 0, row); draw(); changed(); } });
          }, '.danger');
          remove.disabled = rows.length <= (f.min || 0);
          item.firstChild.append(up, down, copy, remove);
        }
        item.append(body); item.row = row; item.fill = fill;
        body.addEventListener('input', () => { name.textContent = optionName(row); });
        /* A new item's link name follows its name until someone types their own. */
        const sk = Object.keys(f.fields).find(k => f.fields[k].type === 'slug');
        if (sk && row[sk] === '') body.addEventListener('input', e => {
          const s = body.querySelector(`[data-path$=".${sk}"] input`), n = body.querySelector(`[data-path$=".${f.item_label}"] input`);
          if (e.target === s) s.dataset.own = '1';
          if (e.target === n && !s.dataset.own) { s.value = row[sk] = slug(n.value); changed(); }
        });
        if (on) fill();
        return item;
      }));
      add.disabled = rows.length >= max; add.hidden = !!f.fixed;
    };
    add.addEventListener('click', () => { rows.push(blank(f.fields)); draw(rows.length - 1); changed(); holder.lastChild.querySelector('.body input,.body textarea,.body button')?.focus(); });
    wrap.append(heading, holder, add, note, err);
    draw();
    return wrap;
  }

  function build() {
    const groups = {};
    for (const [k, f] of Object.entries(E.fields)) (groups[f.group || ''] ??= []).push(field(f, data, k, k));
    root.replaceChildren(...Object.entries(groups).map(([name, fields]) => el('section.card', {}, el('h2', {}, name || E.title), el('div.grid2', {}, ...fields))));
  }
  function clearErrors() {
    root.querySelectorAll('.bad').forEach(n => n.classList.remove('bad'));
    root.querySelectorAll('.err').forEach(n => { n.textContent = ''; });
    root.querySelectorAll('[aria-invalid]').forEach(n => n.removeAttribute('aria-invalid'));
  }
  function showErrors(errors) {
    let first;
    for (const [path, message] of Object.entries(errors)) {
      const bits = path.split('.');
      for (let i = 2; i < bits.length; i += 2) {
        const item = root.querySelector(`[data-item="${bits.slice(0, i).join('.')}"]`);
        if (item) { item.fill(); item.classList.add('on', 'bad'); item.querySelector('.open').setAttribute('aria-expanded', 'true'); }
      }
      const w = root.querySelector(`[data-path="${path}"]`);
      if (!w) continue;
      w.classList.add('bad'); w.querySelector(':scope>.err').textContent = message;
      const input = w.querySelector('input,textarea,select,button');
      input?.setAttribute('aria-invalid', 'true');
      first ??= input;
    }
    first?.focus(); first?.scrollIntoView({ block: 'center' });
  }
  let busy = false;
  async function save() {
    if (busy) return;
    if (!dirty()) { toast('Nothing to save yet'); return; }
    busy = true; saveBtn.disabled = true; state.textContent = 'Saving…'; clearErrors();
    const sent = JSON.stringify(data);
    const r = await send(`/admin/save/${E.section}`, { headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ revision, data }) });
    busy = false; saveBtn.disabled = false;
    if (r.ok) {
      revision = r.data.revision;
      if (JSON.stringify(data) === sent) {
        /* Show what was stored (a YouTube link becomes its ID) without closing open items. */
        const open = [...root.querySelectorAll('.item.on')].map(i => i.dataset.item), y = scrollY, at = document.activeElement?.closest?.('[data-path]')?.dataset.path;
        data = r.data.data; saved = JSON.stringify(data); build();
        open.forEach(p => { const i = root.querySelector(`[data-item="${p}"]`); if (i) { i.fill(); i.classList.add('on'); i.querySelector('.open').setAttribute('aria-expanded', 'true'); } });
        if (at) root.querySelector(`[data-path="${at}"]`)?.querySelector('input,textarea,select')?.focus({ preventScroll: true });
        scrollTo(0, y);
      } else saved = sent;
      toast('Saved. Your changes are live.');
    } else {
      toast(r.data.error, { bad: true });
      if (r.data.errors) showErrors(r.data.errors);
    }
    changed();
  }
  root.addEventListener('submit', e => { e.preventDefault(); save(); });
  addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
  addEventListener('beforeunload', e => { if (dirty()) e.preventDefault(); });
  build(); changed();
}
