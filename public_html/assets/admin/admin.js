/* Skybug panel. The editor draws itself from config/schema.php. */
const $ = (s, el = document) => el.querySelector(s);
const csrf = document.body.dataset.csrf;

/* Show and hide passwords. Hidden again before sending, so browsers still offer to save them. */
document.querySelectorAll('[data-peek]').forEach(b => {
  const box = b.previousElementSibling, name = b.getAttribute('aria-label').slice(5);
  const show = on => { box.type = on ? 'text' : 'password'; b.textContent = on ? 'Hide' : 'Show'; b.setAttribute('aria-label', `${b.textContent} ${name}`); };
  b.hidden = false;
  b.addEventListener('click', () => show(box.type === 'password'));
  box.form.addEventListener('submit', () => show(false));
});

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
  /* Everything behind an open dialog is out of reach, so messages move into it. */
  ([...document.querySelectorAll('dialog[open]')].pop() || document.body).append($('#toasts'));
  $('#toasts').append(t);
  if (!stay) setTimeout(() => t.remove(), action ? 8000 : 4000);
}
document.addEventListener('close', () => document.body.append($('#toasts')), true);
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
    toast(`${original.name}: This file is too big. The limit is ${Math.floor(uploadLimit / 1048576)} MB.${original.type.startsWith('video/') ? ' Put longer videos on YouTube or Google Drive and paste the link.' : ''}`, { bad: true });
    return null;
  }
  const r = await send('/admin/media/upload', { body: form({ file }) });
  if (!r.ok) toast(`${file.name}: ${r.data.error}`, { bad: true });
  return r.ok ? r.data.file : null;
}
const preview = url => /\.(mp4|webm)$/i.test(url) ? el('video', { src: url, muted: true, preload: 'metadata' }) : el('img', { src: url, alt: '', loading: 'lazy', draggable: 'false', referrerpolicy: 'no-referrer' });

/* YouTube or Drive may have no picture yet; an empty frame is better than a broken one. */
const lost = i => { if (i.closest('.strip,.frame')) i.style.visibility = 'hidden'; };
document.addEventListener('error', e => { if (e.target.tagName === 'IMG') lost(e.target); }, true);
for (const i of document.images) if (i.complete && i.currentSrc && !i.naturalWidth) lost(i);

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
  let show = '';
  const narrow = () => {
    const word = $('#find').value.trim().toLowerCase();
    let n = 0;
    for (const li of $('#media').children) {
      const used = li.dataset.used.split(' ').filter(Boolean);
      li.hidden = !((!show || (show === '-' ? !used.length : used.includes(show))) && $('b', li).textContent.toLowerCase().includes(word));
      if (!li.hidden) n++;
    }
    $('#none').hidden = n > 0;
  };
  $('.filters').addEventListener('click', e => {
    const b = e.target.closest('button');
    if (!b) return;
    show = b.dataset.show;
    for (const x of $('.filters').children) x.setAttribute('aria-pressed', x === b);
    narrow();
  });
  $('#find').addEventListener('input', narrow);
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
    const find = el('input', { type: 'search', placeholder: 'Find a file', 'aria-label': 'Find a file by name' });
    find.addEventListener('input', () => { for (const b of d.querySelectorAll('.pick button')) b.hidden = !b.title.toLowerCase().includes(find.value.trim().toLowerCase()); });
    const d = el('dialog', { 'aria-label': 'Choose a file' },
      el('header', {}, el('h2', {}, 'Choose a file'), el('div.search', {}, find), el('label.btn.main', {}, icon('upload'), el('span', {}, 'Upload new'), input), iconButton('x', 'Close', () => d.close())),
      el('div.pick', {}, ...r.files.filter(f => videos || f.kind === 'image').map(f => el('button', { type: 'button', 'aria-pressed': String(f.url === current), title: f.name, onclick: () => { chosen = f.url; d.close(); } }, el('div.thumb', {}, preview(f.url)), el('span', {}, f.name)))));
    d.addEventListener('close', () => { d.remove(); done(chosen); });
    document.body.append(d); d.showModal();
  });
}

/* ---------- editor ---------- */
const source = $('#editor-data');
if (source) {
  const E = JSON.parse(source.textContent), root = $('#editor'), bar = $('#savebar'), state = $('#state'), saveBtn = $('#save');
  const videos = E.videos, views = {}, tabAt = {};
  let problems = {};
  let data = E.data, revision = E.revision, saved = JSON.stringify(data), ids = 0;
  const dirty = () => JSON.stringify(data) !== saved;
  const changed = () => { root.querySelector('.tabpanel')?.dispatchEvent(new Event('changed')); const d = dirty(); bar.classList.toggle('dirty', d); state.textContent = d ? 'You have unsaved changes' : bar.dataset.live; };
  const blank = fields => Object.fromEntries(Object.entries(fields).map(([k, f]) => [k,
    f.type === 'list' || f.type === 'tags' ? [] : f.type === 'bool' ? false : f.type === 'number' ? 0 : f.type === 'gradient' ? '#2a2a2a,#c99a00' : f.type === 'select' ? Object.keys(f.options)[0] : '']));
  const slug = t => t.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

  const hasProblem = p => Object.keys(problems).some(k => k.startsWith(p + '.'));
  const showProblem = (wrap, message) => {
    wrap.classList.add('bad'); wrap.querySelector(':scope>.err').textContent = message;
    wrap.querySelector('input,textarea,select,button')?.setAttribute('aria-invalid', 'true');
  };
  const label = f => f.label + (f.required || f.type === 'tags' ? '' : ' (optional)');
  /** Fields in a grid, with the rarely needed ones folded away. */
  function fields(all, box, path) {
    const draw = ([k, f]) => field(f, box, k, path ? `${path}.${k}` : k), list = Object.entries(all), more = list.filter(([, f]) => f.more);
    const out = list.filter(([, f]) => !f.more).map(draw);
    if (more.length) {
      const d = el('details.wide.fold', {}, el('summary', {}, 'More options'), el('div.grid2', {}, ...more.map(draw)));
      d.open = more.some(([k]) => problems[`${path}.${k}`]);
      out.push(d);
    }
    return out;
  }

  /* ---- videos ---- */
  const SITE = { youtube: 'YouTube video', drive: 'Google Drive video', file: 'Uploaded clip' };
  /** Asks the server what a link is, once per link. */
  async function identify(link) {
    if (videos[link]) return videos[link];
    const r = await fetch('/admin/video?link=' + encodeURIComponent(link)).then(r => r.ok ? r.json() : null).catch(() => null);
    if (r?.kind && !r.problem) videos[link] = videos[r.url] = r;
    return r;
  }
  /** The box where a video link is pasted, with the video playing under it. */
  function videoBox(f, box, key, about, set) {
    const photos = f.type === 'media';
    const input = el('input', { ...about, type: 'text', inputmode: 'url', autocomplete: 'off', placeholder: photos ? 'Paste a YouTube or Google Drive link, or choose a file' : 'Paste a YouTube or Google Drive link' });
    const view = el('div.vbox', { 'data-shape': box.shape || 'wide' }), note = el('p.vnote', { role: 'status' });
    const file = el('input', { type: 'file', accept: 'video/mp4,video/webm' });
    const isPhoto = v => photos && /^\/.*\.(png|jpe?g|webp|gif|svg)$/i.test(v);
    let turn = 0, timer;
    const say = (text, bad = false) => { note.textContent = text; note.classList.toggle('bad', bad); };
    const show = async pasted => {
      const mine = ++turn, link = input.value.trim();
      view.replaceChildren(); view.hidden = true; say('');
      if (!link) return;
      if (isPhoto(link)) { view.hidden = false; view.append(preview(link)); return; }
      if (!videos[link]) say('Checking the link…');
      const v = await identify(link);
      if (mine !== turn) return;
      if (!v) { say('This link couldn’t be checked. You can still save it.'); return; }
      if (!v.kind || (v.kind === 'link' && !f.elsewhere)) { say(/drive\.google\.com\/drive/.test(link) ? 'This is a Drive folder. Open the video in Drive and copy the link to that one file.' : 'This isn’t a link to one YouTube or Google Drive video.', true); return; }
      if (pasted && v.shape && 'shape' in box) {
        box.shape = view.dataset.shape = v.shape;
        const s = view.closest('.sheet,form')?.querySelector('[data-path$=".shape"] select');
        if (s) s.value = v.shape;
        changed();
      }
      if (v.problem) { say(v.problem, true); return; }
      if (v.kind === 'link') { say('Opens on that website in a new tab. YouTube and Google Drive videos play here on your website.'); return; }
      view.hidden = false;
      view.append(v.kind === 'file' ? el('video', { src: v.embed, controls: true, preload: 'metadata' }) : el('iframe', { src: v.embed, title: 'Video preview', allow: 'encrypted-media; fullscreen; picture-in-picture', referrerpolicy: 'strict-origin-when-cross-origin' }));
      say(v.kind === 'drive' ? 'Google Drive video. Keep its sharing on “Anyone with the link”, or visitors won’t see it.' : SITE[v.kind] + '. This is how visitors will see it.');
    };
    const put = v => { input.value = v; set(v); show(true); };
    input.value = box[key];
    input.addEventListener('input', () => { set(input.value.trim()); clearTimeout(timer); timer = setTimeout(() => show(true), 350); });
    file.addEventListener('change', async () => { const u = file.files[0] && await upload(file.files[0]); file.value = ''; if (u) put(u.url); });
    show(false);
    return [el('div.row.vrow', {}, input, photos
      ? el('button.btn', { type: 'button', onclick: async () => { const u = await pick(box[key], true); if (u) put(u); } }, icon('image'), el('span', {}, 'Choose file'))
      : el('label.btn', {}, icon('upload'), el('span', {}, 'Upload a short clip'), file)), note, view];
  }

  /** Draws one field. `box` is the object that holds the value under `key`. */
  function field(f, box, key, path) {
    const id = 'f' + (++ids), set = v => { box[key] = v; delete problems[path]; changed(); };
    const wrap = el('div.f', { 'data-path': path });
    const note = el('small', { id: id + 'n' }, f.help || '');
    const err = el('small.err', { id: id + 'e' });
    const about = { id, 'aria-describedby': `${id}n ${id}e` };
    const wide = ['textarea', 'list', 'tags', 'image', 'media', 'video', 'bool'].includes(f.type);
    if (wide) wrap.classList.add('wide');
    if (f.type === 'list') return ({ cards, tabs }[f.look?.type] || list)(f, box, key, path, wrap, note, err);
    if (f.type === 'bool') {
      const i = el('input', { type: 'checkbox', ...about, onchange: e => set(e.target.checked) });
      i.checked = box[key];
      wrap.append(el('label.check', {}, i, el('span', {}, f.label)), note, err);
      if (problems[path]) showProblem(wrap, problems[path]);
      return wrap;
    }
    const name = el('label', { for: id }, label(f));
    wrap.append(name);
    let input;
    if (f.type === 'select') {
      input = el('select', { ...about, onchange: e => { set(e.target.value); if (key === 'shape') wrap.parentElement.querySelectorAll('.vbox').forEach(v => { v.dataset.shape = e.target.value; }); } }, ...Object.entries(f.options).map(([v, t]) => el('option', { value: v }, t)));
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
    } else if (f.type === 'video' || f.type === 'media') {
      input = videoBox(f, box, key, about, set);
    } else if (f.type === 'image') {
      const view = el('div.pv');
      const show = () => { view.replaceChildren(box[key] ? preview(box[key]) : 'None'); choose.lastChild.textContent = box[key] ? 'Change' : 'Choose file'; clear.hidden = !box[key]; };
      const choose = el('button.btn', { type: 'button', ...about, onclick: async () => { const u = await pick(box[key], false); if (u) { set(u); show(); } } }, icon('image'), el('span'));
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
        n(); name.prepend(c); input.addEventListener('input', n);
      }
      input.addEventListener('input', () => { set(input.value); wrap.classList.remove('bad'); input.removeAttribute('aria-invalid'); err.textContent = ''; });
    }
    wrap.append(...[input].flat(), note, err);
    if (problems[path]) showProblem(wrap, problems[path]);
    return wrap;
  }
  const slugKey = f => Object.keys(f.fields).find(k => f.fields[k].type === 'slug');
  function copyOf(f, row) {
    const c = structuredClone(row), sk = slugKey(f);
    if (sk) c[sk] = `${c[sk]}-copy`;
    return c;
  }
  /** A new item's link name follows its name until someone types their own. */
  function linkSlug(f, row, body) {
    const sk = slugKey(f);
    if (!sk || row[sk] !== '') return;
    body.addEventListener('input', e => {
      const s = body.querySelector(`[data-path$=".${sk}"] input`), n = body.querySelector(`[data-path$=".${f.item_label}"] input`);
      if (e.target === s) s.dataset.own = '1';
      if (e.target === n && !s.dataset.own) { s.value = row[sk] = slug(n.value); changed(); }
    });
  }
  /** Adding, moving and removing, the same way for every kind of list. */
  function rowsOf(f, box, key, draw) {
    const rows = box[key], done = at => { problems = {}; draw(at); changed(); };
    return {
      rows, full: () => rows.length >= (f.max || 200), least: () => rows.length <= (f.min || 0),
      name: r => f.fields[f.item_label]?.options?.[r[f.item_label]] || String(r[f.item_label] || `New ${f.item}`),
      add: r => { rows.push(r); done(rows.length - 1); },
      move: (from, to) => { rows.splice(to, 0, ...rows.splice(from, 1)); done(to); },
      copy: i => { rows.splice(i + 1, 0, copyOf(f, rows[i])); done(i + 1); },
      remove(i) {
        const [row] = rows.splice(i, 1);
        done(Math.min(i, rows.length - 1));
        toast(`Removed ${this.name(row)}`, { action: 'Undo', run: () => { rows.splice(Math.min(i, rows.length), 0, row); done(i); } });
      },
    };
  }

  /* ---- a list as picture cards, each edited in a side sheet ---- */
  let sheet = null;
  function cards(f, box, key, path, wrap, note, err) {
    const L = f.look, holder = el('ul.pcards', { style: `--ratio:${L.ratio}` }), R = rowsOf(f, box, key, () => draw());
    if (L.fit) holder.classList.add('contain');
    const card = i => holder.children[i]?.querySelector('.open');
    function draw() {
      holder.replaceChildren(...R.rows.map((row, i) => {
        const name = R.name(row), video = videos[L.video ? row[L.video] : row[L.picture]];
        const still = row[L.picture] && !(video && !L.video && video.kind !== 'file') ? row[L.picture] : video?.kind === 'file' ? video.url : video?.still;
        const frame = el('span.frame', row.gradient ? { style: `background:linear-gradient(135deg,${row.gradient})` } : {}, still ? preview(still) : L.video || row.gradient ? null : el('i', {}, name));
        if (video) frame.append(el('span.badge', {}, icon('video'), { youtube: 'YouTube', drive: 'Google Drive', file: 'Clip' }[video.kind]));
        else if (L.video) frame.append(el('span.badge.none', {}, row[L.video] ? 'Opens elsewhere' : 'No video yet'));
        const side = (to, text, cls) => { const b = iconButton('up', `Move ${name} ${text}`, () => { R.move(i, to); (holder.children[to].querySelector(cls + ':not(:disabled)') || card(to)).focus(); }, cls); b.disabled = to < 0 || to >= R.rows.length; return b; };
        const li = el('li.pcard' + (hasProblem(`${path}.${i}`) ? '.bad' : ''), { 'data-item': `${path}.${i}`, draggable: 'true' },
          el('button.open', { type: 'button', onclick: () => open(i) }, frame, el('span.name', {}, name), el('span.line', {}, row[L.line] || '')),
          el('span.moves', {}, side(i - 1, 'earlier', '.before'), side(i + 1, 'later', '.after')));
        li.addEventListener('dragstart', e => { e.dataTransfer.setData('text/plain', ''); e.dataTransfer.effectAllowed = 'move'; holder.from = i; li.classList.add('held'); });
        li.addEventListener('dragend', () => { holder.from = null; li.classList.remove('held'); });
        li.addEventListener('dragover', e => { if (holder.from != null) { e.preventDefault(); li.classList.toggle('over', holder.from !== i); } });
        li.addEventListener('dragleave', () => li.classList.remove('over'));
        li.addEventListener('drop', e => { if (holder.from != null) { e.preventDefault(); if (holder.from !== i) R.move(holder.from, i); else li.classList.remove('over'); } });
        return li;
      }));
      add.hidden = R.full(); if (many) many.hidden = R.full();
    }
    function open(i, fresh = false) {
      const row = R.rows[i], title = el('h2', {}, R.name(row)), start = JSON.stringify(row), body = el('div.sheet-body.grid2');
      let after = null;
      const shut = next => { after = next; d.close(); };
      const remove = el('button.btn.danger', { type: 'button', onclick: () => shut(() => R.remove(R.rows.indexOf(row))) }, icon('trash'), el('span', {}, `Remove ${f.item}`));
      remove.disabled = R.least();
      const copy = el('button.btn', { type: 'button', onclick: () => shut(() => { R.copy(R.rows.indexOf(row)); open(R.rows.indexOf(row) + 1); }) }, icon('copy'), el('span', {}, 'Duplicate'));
      copy.disabled = R.full();
      const d = sheet = el('dialog.sheet', { 'aria-label': `Edit ${f.item}` },
        el('header', {}, title, iconButton('x', 'Close', () => d.close())), body,
        el('footer', {}, remove, copy, el('span.gap'), el('button.btn', { type: 'button', onclick: () => d.close() }, 'Done'),
          el('button.btn.main', { type: 'button', onclick: () => shut(save) }, icon('check'), el('span', {}, 'Save changes'))));
      body.addEventListener('input', () => { title.textContent = R.name(row); });
      d.addEventListener('click', e => { if (e.target === d) d.close(); });
      d.addEventListener('close', () => {
        d.remove(); sheet = null;
        const at = R.rows.indexOf(row);
        if (fresh && at >= 0 && JSON.stringify(row) === start) { R.rows.splice(at, 1); changed(); }
        draw(); (card(at) || add).focus();
        after?.();
      });
      document.body.append(d); d.showModal();
      body.append(...fields(f.fields, row, `${path}.${i}`));
      (body.querySelector('[aria-invalid=true]') || (fresh ? body.querySelector('input,textarea,select,button') : null))?.focus();
    }
    const add = el('button.btn.main.addcard', { type: 'button', onclick: () => { R.add(blank(f.fields)); open(R.rows.length - 1, true); } }, icon('plus'), el('span', {}, `Add ${f.item}`));
    let many = null;
    if (L.bulk) {
      const clips = f.fields[L.picture].type === 'media';
      const input = el('input', { type: 'file', multiple: true, accept: 'image/jpeg,image/png,image/webp,image/gif' + (clips ? ',video/mp4,video/webm' : '') });
      input.addEventListener('change', async () => {
        const files = [...input.files]; input.value = '';
        let n = 0;
        for (const file of files) {
          if (R.full()) break;
          if (files.length > 1) toast(`Uploading ${++n} of ${files.length}…`);
          const u = await upload(file);
          if (!u) continue;
          if (u.kind === 'video') await identify(u.url);
          R.add({ ...blank(f.fields), [L.picture]: u.url, [f.item_label]: file.name.replace(/\.[^.]+$/, '').replace(/[-_\s]+/g, ' ').trim().slice(0, f.fields[f.item_label].max) });
        }
      });
      many = el('label.btn.bulk', {}, icon('upload'), el('span', {}, 'Upload several'), input);
    }
    wrap.append(el('div.cardbar', {}, el('span.lb', {}, f.label), many, add), holder, note, err);
    views[path] = { reveal: i => open(i) };
    draw();
    return wrap;
  }

  /* ---- a list as tabs, for categories that hold films ---- */
  function tabs(f, box, key, path, wrap, note, err) {
    const L = f.look, bar = el('div.tabs', { role: 'tablist', 'aria-label': f.label, 'aria-orientation': 'vertical' }), panel = el('div.tabpanel', { role: 'tabpanel', id: 'tabpanel', tabindex: '-1' });
    const R = rowsOf(f, box, key, at => select(at)), sk = slugKey(f);
    if (!(path in tabAt)) tabAt[path] = Math.max(0, R.rows.findIndex(r => sk && r[sk] === decodeURIComponent(location.hash.slice(1))));
    const paint = () => {
      const at = tabAt[path];
      bar.replaceChildren(...R.rows.map((row, i) => el('button' + (hasProblem(`${path}.${i}`) ? '.bad' : ''), { type: 'button', role: 'tab', id: `tab${i}`, 'aria-selected': String(i === at), 'aria-controls': 'tabpanel', tabindex: i === at ? '0' : '-1', onclick: () => select(i, true) }, el('span.name', {}, R.name(row)), el('em', {}, String(row[L.list].length)))));
      add.hidden = R.full();
    };
    function select(i, focus = false) {
      i = tabAt[path] = Math.max(0, Math.min(i, R.rows.length - 1));
      paint();
      const row = R.rows[i];
      if (!row) { panel.replaceChildren(el('p.empty', {}, `Add a ${f.item} to start.`)); return; }
      if (sk && row[sk]) history.replaceState(null, '', '#' + row[sk]);
      const p = `${path}.${i}`, rest = Object.fromEntries(Object.entries(f.fields).filter(([k]) => k !== L.list));
      const move = (to, text) => { const b = el('button.btn', { type: 'button', onclick: () => { keepOpen = true; R.move(i, to); } }, text); b.disabled = to < 0 || to >= R.rows.length; return b; };
      const remove = el('button.btn.danger', { type: 'button', onclick: () => R.remove(i) }, icon('trash'), el('span', {}, `Remove ${f.item}`));
      remove.disabled = R.least();
      const settings = el('details.fold', {}, el('summary', {}, `${f.item[0].toUpperCase()}${f.item.slice(1)} settings`), el('div.grid2', {}, ...fields(rest, row, p)), el('div.row.wrap', {}, move(i - 1, 'Move earlier'), move(i + 1, 'Move later'), remove));
      settings.open = keepOpen || !row[f.item_label] || Object.keys(problems).some(k => k.startsWith(p + '.') && !k.startsWith(`${p}.${L.list}.`));
      keepOpen = false;
      settings.addEventListener('input', paint);
      linkSlug(f, row, settings);
      panel.setAttribute('aria-labelledby', `tab${i}`);
      panel.replaceChildren(el('h3', {}, R.name(row)), field(f.fields[L.list], row, L.list, `${p}.${L.list}`), settings);
      settings.addEventListener('input', () => { panel.firstChild.textContent = R.name(row); });
      if (focus) bar.children[i].focus();
    }
    let keepOpen = false;
    bar.addEventListener('keydown', e => {
      const at = tabAt[path], n = R.rows.length, to = { ArrowDown: at + 1, ArrowRight: at + 1, ArrowUp: at - 1, ArrowLeft: at - 1, Home: 0, End: n - 1 }[e.key];
      if (to === undefined) return;
      e.preventDefault(); select((to + n) % n, true);
    });
    const add = el('button.btn', { type: 'button', onclick: () => { R.add(blank(f.fields)); panel.querySelector('.fold input')?.focus(); } }, icon('plus'), el('span', {}, `Add ${f.item}`));
    addEventListener('hashchange', () => { const i = R.rows.findIndex(r => sk && r[sk] === decodeURIComponent(location.hash.slice(1))); if (i >= 0 && wrap.isConnected) select(i); });
    views[path] = { reveal: i => select(i) };
    wrap.append(el('div.tabbed', {}, el('div', {}, bar, add), panel), note, err);
    /* The number beside a category follows its films. */
    panel.addEventListener('changed', paint);
    select(tabAt[path]);
    return wrap;
  }

  /* ---- a list as rows that fold open ---- */
  function list(f, box, key, path, wrap, note, err) {
    const holder = el('div.items'), R = rowsOf(f, box, key, () => draw());
    const add = el('button.btn', { type: 'button' }, icon('plus'), el('span', {}, `Add ${f.item}`));
    const draw = (openAt = -1) => {
      const openRows = new Set([...holder.children].filter(c => c.classList.contains('on')).map(c => c.row));
      holder.replaceChildren(...R.rows.map((row, i) => {
        const bad = hasProblem(`${path}.${i}`), title = R.name(row), name = el('span', {}, title), on = openRows.has(row) || i === openAt || bad, body = el('div.body.grid2');
        const fill = () => { if (!body.childElementCount) body.append(...fields(f.fields, row, `${path}.${i}`)); };
        const open = el('button.open', { type: 'button', 'aria-expanded': String(on), onclick: () => { fill(); open.setAttribute('aria-expanded', item.classList.toggle('on')); } }, icon('down'), name);
        const item = el('div.item' + (on ? '.on' : '') + (bad ? '.bad' : ''), { 'data-item': `${path}.${i}` }, el('header', {}, open));
        if (!f.fixed) {
          const move = by => () => { R.move(i, i + by); const b = holder.children[i + by].querySelectorAll(':scope>header .iconbtn'); (b[by < 0 ? 0 : 1].disabled ? b[by < 0 ? 1 : 0] : b[by < 0 ? 0 : 1]).focus(); };
          const up = iconButton('up', `Move ${title} up`, move(-1)), down = iconButton('down', `Move ${title} down`, move(1));
          up.disabled = i === 0; down.disabled = i === R.rows.length - 1;
          const copy = iconButton('copy', `Copy ${title}`, () => { R.copy(i); draw(i + 1); });
          copy.disabled = R.full();
          const remove = iconButton('trash', `Remove ${title}`, () => { R.remove(i); add.focus(); }, '.danger');
          remove.disabled = R.least();
          item.firstChild.append(up, down, copy, remove);
        }
        item.append(body); item.row = row; item.fill = fill;
        body.addEventListener('input', () => { name.textContent = R.name(row); });
        linkSlug(f, row, body);
        if (on) fill();
        return item;
      }));
      add.disabled = R.full(); add.hidden = !!f.fixed;
    };
    add.addEventListener('click', () => { R.add(blank(f.fields)); draw(R.rows.length - 1); holder.lastChild.querySelector('.body input,.body textarea,.body button')?.focus(); });
    wrap.append(el('span.lb', {}, f.label), holder, add, note, err);
    draw();
    return wrap;
  }

  function build() {
    const groups = {};
    for (const [k, f] of Object.entries(E.fields)) (groups[f.group || ''] ??= []).push(field(f, data, k, k));
    const names = Object.keys(groups), jump = names.length > 2;
    root.replaceChildren(...names.map((name, i) => el('section.card', { id: `part${i}` }, names.length > 1 ? el('h2', {}, name) : null, el('div.grid2', {}, ...groups[name]))));
    if (jump) root.prepend(el('nav.jump', { 'aria-label': 'Parts of this page' }, ...names.map((name, i) => el('a', { href: `#part${i}` }, name))));
  }
  /** Redraws everything but keeps open rows, the scroll position and the focused field. */
  function rebuild() {
    const open = [...root.querySelectorAll('.item.on')].map(i => i.dataset.item), y = scrollY, at = document.activeElement?.closest?.('[data-path]')?.dataset.path;
    build();
    open.forEach(p => { const i = root.querySelector(`[data-item="${p}"]`); if (i) { i.fill(); i.classList.add('on'); i.querySelector('.open').setAttribute('aria-expanded', 'true'); } });
    if (at) root.querySelector(`[data-path="${at}"]`)?.querySelector('input,textarea,select')?.focus({ preventScroll: true });
    scrollTo(0, y);
  }
  function showErrors(errors) {
    problems = errors;
    rebuild();
    const first = Object.keys(errors)[0], bits = first.split('.');
    for (let i = 1; i + 1 < bits.length; i += 2) views[bits.slice(0, i).join('.')]?.reveal(Number(bits[i]));
    const input = document.querySelector(`[data-path="${first}"]`)?.querySelector('input,textarea,select,button');
    input?.focus(); input?.scrollIntoView({ block: 'center' });
  }
  let busy = false;
  async function save() {
    if (busy) return;
    if (!dirty()) { toast('Nothing to save yet'); return; }
    busy = true; saveBtn.disabled = true; state.textContent = 'Saving…'; problems = {};
    const sent = JSON.stringify(data);
    const r = await send(`/admin/save/${E.section}`, { headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ revision, data }) });
    busy = false; saveBtn.disabled = false;
    if (r.ok) {
      revision = r.data.revision;
      if (JSON.stringify(data) === sent) {
        /* Show what was stored: a pasted link comes back tidied. */
        data = r.data.data; saved = JSON.stringify(data); rebuild();
      } else saved = sent;
      toast(bar.dataset.saved);
    } else {
      toast(r.data.error, { bad: true });
      if (r.data.errors) showErrors(r.data.errors);
      else if (!sheet) rebuild();
    }
    changed();
  }
  root.addEventListener('submit', e => { e.preventDefault(); save(); });
  addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (sheet) sheet.querySelector('footer .main').click(); else save(); } });
  addEventListener('beforeunload', e => { if (dirty()) e.preventDefault(); });
  build(); changed();
}
