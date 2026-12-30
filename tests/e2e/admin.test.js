const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { start, layout } = require('./helpers');

let s, page;
const uploads = [];
const toast = t => page.locator('.toast', { hasText: t }).waitFor();
const save = async () => { await page.click('#save'); await toast(/^Saved\. (Your changes are live|Visitors see it within 15 minutes)\.$/); await page.locator('.toast').evaluateAll(t => t.forEach(x => x.remove())); };
const siteText = async p => (await fetch(s.base + p)).text();

before(async () => { s = await start(8612); page = await s.page(); });
after(async () => { uploads.forEach(u => fs.rmSync(path.resolve(__dirname, '../../public_html' + u), { force: true })); await s.stop(); });

test('the first sign-in', async () => {
  await page.goto(s.base + '/admin');
  if (s.owner) { // on Vercel the account comes from the settings
    assert.match(page.url(), /\/admin\/login$/);
    await page.fill('[name=email]', s.owner.email);
    await page.fill('[name=password]', s.owner.password);
    await page.click('button:text("Sign in")');
    await page.waitForURL('**/admin');
    assert.equal(await page.locator('.welcome h2').innerText(), 'Welcome back, Admin');
    return;
  }
  assert.match(page.url(), /\/admin\/setup$/);
  await page.fill('[name=key]', s.setupKey());
  await page.fill('[name=name]', 'Het Patel');
  await page.fill('[name=email]', 'owner@example.com');
  await page.fill('[name=password]', 'a long password');
  await page.click('text=Create account');
  await page.waitForURL('**/admin');
  assert.equal(await page.locator('.welcome h2').innerText(), 'Welcome back, Het');
});

test('a password can be shown and hidden', async () => {
  const visitor = await s.page({ viewport: { width: 375, height: 740 } });
  await visitor.goto(s.base + '/admin/login');
  const box = visitor.locator('[name=password]');
  await box.fill('a long password');
  await visitor.click('button:text("Show")');
  assert.equal(await box.getAttribute('type'), 'text');
  assert.equal(await box.inputValue(), 'a long password');
  await visitor.click('button:text("Hide")');
  assert.equal(await box.getAttribute('type'), 'password');
  if (process.env.SHOT) { await visitor.click('button:text("Show")'); await visitor.screenshot({ path: process.env.SHOT }); }
  assert.deepEqual(visitor.problems, []);
  await visitor.context().close();
});

test('every panel page is clean on desktop and phone, in both themes', async () => {
  const sections = await page.locator('.side a[href^="/admin"]').evaluateAll(a => [...new Set(a.map(x => x.getAttribute('href')))]);
  assert.equal(sections.length > 15, true);
  for (const viewport of [{ width: 1440, height: 900 }, { width: 375, height: 740 }]) {
    await page.setViewportSize(viewport);
    for (const u of sections) {
      await page.goto(s.base + u);
      for (const b of await page.locator('#editor .items:not(.item .items)>.item:first-child>header .open').all()) await b.click();
      const l = await layout(page);
      assert.equal(l.overflow, 0, `${u} at ${viewport.width}`);
      assert.deepEqual(l.broken, [], u);
      if (await page.locator('.pcard .open').count()) {
        await page.locator('.pcard .open').first().click();
        const sheet = await page.locator('dialog.sheet').evaluate(async d => { await Promise.all(d.getAnimations().map(a => a.finished)); const b = d.querySelector('.sheet-body'), r = d.getBoundingClientRect(); return { sideways: b.scrollWidth - b.clientWidth, fits: r.left >= 0 && r.right <= innerWidth && r.bottom <= innerHeight }; });
        assert.deepEqual(sheet, { sideways: 0, fits: true }, `${u} sheet at ${viewport.width}`);
      }
    }
  }
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(s.base + '/admin');
  const before = await page.evaluate(() => document.documentElement.dataset.theme);
  await page.click('#theme');
  await page.reload();
  assert.notEqual(await page.evaluate(() => document.documentElement.dataset.theme), before);
  await page.click('#theme');
  assert.deepEqual(page.problems, []);
});

test('a preview picture that does not load is hidden', async () => {
  await page.goto(s.base + '/admin');
  await page.locator('[data-place="Showreel"] img').waitFor({ state: 'hidden' });
});

test('a checkbox lines up with its label', async () => {
  await page.goto(s.base + '/admin/edit/films');
  const middle = q => page.locator(q).first().evaluate(e => { const r = e.getBoundingClientRect(); return r.top + r.height / 2; });
  assert.equal(Math.abs(await middle('.check input') - await middle('.check span')) <= 2, true);
});

const box = p => page.locator(`[data-path="${p}"] :is(input,textarea)`).first();
const DRIVE = '1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123';

test('the dashboard leads straight to an empty category, where a film can be added', async () => {
  await page.goto(s.base + '/admin');
  await page.click('[data-place="Documentaries & CSR"]');
  assert.equal(await page.locator('[role=tab][aria-selected=true] .name').innerText(), 'Documentaries & CSR');
  assert.equal(await page.locator('.pcard').count(), 0);
  await page.click('.addcard');
  const f = k => box(`categories.1.films.0.${k}`);
  await f('video').fill('https://www.youtube.com/watch?v=GgMIiwjEbcA&t=5s');
  await page.locator('.sheet iframe[src^="https://www.youtube-nocookie.com/embed/GgMIiwjEbcA"]').waitFor();
  assert.match(await page.locator('.sheet .vnote').innerText(), /YouTube/);
  await f('title').fill('River <People>');
  await f('format').fill('Documentary');
  await f('line').fill('A year on the Sabarmati.');
  await page.click('.sheet >> text=Done');
  await page.locator('.sheet').waitFor({ state: 'detached' });
  assert.equal(await page.locator('#state').innerText(), 'You have unsaved changes');
  assert.equal(await page.locator('.pcard .name').innerText(), 'River <People>');
  await save();
  assert.equal(await page.locator('[role=tab][aria-selected=true] .name').innerText(), 'Documentaries & CSR', 'saving stays in the same category');
  await page.click('.pcard .open');
  assert.equal(await f('video').inputValue(), 'https://youtu.be/GgMIiwjEbcA');
  await page.keyboard.press('Escape');
  const html = await siteText('/work');
  assert.match(html, /River &lt;People&gt;/);
  assert.match(html, /data-play="https:\/\/www\.youtube-nocookie\.com\/embed\/GgMIiwjEbcA"/);
});

test('a Google Drive video can be added and saved from the side sheet', async () => {
  await page.goto(s.base + '/admin/edit/ai-films');
  await page.click('.addcard');
  await box('showcase.0.video').fill(`https://drive.google.com/file/d/${DRIVE}/view?usp=sharing`);
  await page.locator(`.sheet iframe[src="https://drive.google.com/file/d/${DRIVE}/preview"]`).waitFor();
  assert.match(await page.locator('.sheet .vnote').innerText(), /Anyone with the link/);
  await box('showcase.0.title').fill('Dream');
  await box('showcase.0.format').fill('AI film');
  await box('showcase.0.line').fill('Made with AI.');
  await page.click('.sheet >> text=Save changes');
  await toast(/^Saved\. (Your changes are live|Visitors see it within 15 minutes)\.$/);
  await page.locator('.sheet').waitFor({ state: 'detached' });
  assert.match(await siteText('/skybug-ai'), new RegExp(`data-play="https://drive.google.com/file/d/${DRIVE}/preview"`));
});

test('a YouTube Short is set to vertical, and a wrong link is explained', async () => {
  await page.goto(s.base + '/admin/edit/films#music-videos');
  await page.click('.pcard .open');
  const v = box('categories.3.films.0.video');
  await v.fill('https://drive.google.com/drive/folders/' + DRIVE);
  await page.locator('.sheet .vnote.bad', { hasText: 'folder' }).waitFor();
  assert.equal(await page.locator('.sheet iframe').count(), 0);
  await v.fill('https://www.youtube.com/shorts/uD_TIbJluYM');
  await page.locator('.sheet iframe').waitFor();
  assert.equal(await page.locator('[data-path="categories.3.films.0.shape"] select').inputValue(), 'tall');
  const r = await page.locator('.sheet iframe').boundingBox();
  assert.equal(Math.abs(r.width / r.height - 9 / 16) < 0.02, true);
  page.once('dialog', d => d.accept());
});

test('an added film that was never filled in goes away again', async () => {
  await page.goto(s.base + '/admin/edit/films');
  const n = await page.locator('.pcard').count();
  await page.click('.addcard');
  await page.keyboard.press('Escape');
  await page.locator('.sheet').waitFor({ state: 'detached' });
  assert.equal(await page.locator('.pcard').count(), n);
  assert.equal(await page.locator('#state').innerText(), await page.locator('#savebar').getAttribute('data-live'));
});

test('mistakes open the film they are in and nothing goes live', async () => {
  await page.goto(s.base + '/admin/edit/films');
  await page.click('.pcard .open');
  await box('categories.0.films.0.title').fill('');
  await page.click('.sheet >> text=Done');
  await page.locator('.sheet').waitFor({ state: 'detached' });
  await page.click('[role=tab]:has-text("Corporate films")');
  await page.click('#save');
  await toast('Some fields need another look.');
  const field = page.locator('.sheet [data-path="categories.0.films.0.title"]');
  assert.equal(await field.locator('.err').innerText(), 'Film or client name is needed.');
  assert.equal(await field.locator('input').evaluate(i => i === document.activeElement), true);
  assert.match(await siteText('/work'), /AISSHPRA Jewels/);
  page.problems = page.problems.filter(p => !p.includes('422'));
  page.once('dialog', d => d.accept());
});

test('categories can be renamed, moved and added', async () => {
  await page.goto(s.base + '/admin/edit/films');
  const tabs = () => page.locator('[role=tab] .name').allInnerTexts();
  await page.click('text=Category settings');
  await box('categories.0.name').fill('Ads');
  assert.equal((await tabs())[0], 'Ads');
  await page.click('text=Move later');
  assert.equal((await tabs())[1], 'Ads');
  assert.equal(await page.locator('[role=tab][aria-selected=true] .name').innerText(), 'Ads');
  await page.click('text=Add category');
  await page.locator('[data-path="categories.10.name"] input').fill('Reels & Shorts');
  assert.equal(await box('categories.10.slug').inputValue(), 'reels-shorts');
  await box('categories.10.line').fill('Short and vertical.');
  await save();
  assert.match(await siteText('/work'), /id="reels-shorts"/);
  await page.locator('[role=tab][aria-selected=true]').press('Home');
  assert.equal(await page.locator('[role=tab]').first().getAttribute('aria-selected'), 'true');
});

test('cards can be moved, removed and brought back', async () => {
  await page.goto(s.base + '/admin/edit/clients');
  const names = () => page.locator('.pcard .name').allInnerTexts();
  const first = await names();
  await page.click('[aria-label="Move Zydus later"]');
  assert.deepEqual((await names()).slice(0, 2), [first[1], 'Zydus']);
  await page.locator('.pcard .open').nth(1).click();
  await page.click('.sheet >> text=Remove client');
  await page.locator('.sheet').waitFor({ state: 'detached' });
  assert.equal((await names()).includes('Zydus'), false);
  await page.click('.toast >> text=Undo');
  assert.deepEqual((await names()).slice(0, 2), [first[1], 'Zydus']);
  await page.locator('.pcard').nth(1).dragTo(page.locator('.pcard').nth(3));
  assert.equal((await names())[3], 'Zydus');
  await save();
  const html = await siteText('/about');
  assert.equal(html.indexOf('alt="Torrent Pharma"') < html.indexOf('alt="Zydus"'), true);
});

test('several photos can be added to a section at once', async () => {
  await page.goto(s.base + '/admin/edit/bts');
  const buffer = fs.readFileSync(path.resolve(__dirname, '../../public_html/assets/team/dev.webp'));
  await page.setInputFiles('.bulk input[type=file]', ['Shoot day.webp', 'Second_unit.webp'].map(name => ({ name, mimeType: 'image/webp', buffer })));
  await page.locator('.pcard').nth(1).waitFor();
  assert.deepEqual(await page.locator('.pcard .name').allInnerTexts(), ['Shoot day', 'Second unit']);
  await page.click('.addcard');
  await box('items.2.media').fill('https://youtu.be/uD_TIbJluYM');
  await page.locator('.sheet iframe').waitFor();
  await box('items.2.caption').fill('Making of');
  await page.click('.sheet >> text=Done');
  await page.locator('.sheet').waitFor({ state: 'detached' });
  await save();
  const urls = (await siteText('/')).match(/\/uploads\/[\w-]+\.webp/g);
  uploads.push(...urls);
  assert.equal(new Set(urls).size, 2);
  assert.equal((await fetch(s.base + urls[0])).status, 200);
  await page.goto(s.base + '/admin/media');
  await page.click('.filters >> text=Behind the scenes');
  assert.equal(await page.locator('#media li:visible').count(), 2);
  await page.fill('#find', 'second');
  assert.equal(await page.locator('#media li:visible').count(), 1);
  await page.fill('#find', '');
  await page.locator(`[data-url="${urls[0]}"] [data-delete]`).click();
  await page.click('dialog button:text("Delete file")');
  await toast('still used in Behind the scenes');
  page.problems = page.problems.filter(p => !p.includes('409'));
});

test('a team photo can be uploaded from the side sheet', async () => {
  await page.goto(s.base + '/admin/edit/team');
  await page.click('.pcard .open');
  await page.click('.sheet [data-path="members.0.photo"] button');
  await page.setInputFiles('dialog:not(.sheet) input[type=file]', { name: 'New face.webp', mimeType: 'image/webp', buffer: fs.readFileSync(path.resolve(__dirname, '../../public_html/assets/team/het.webp')) });
  await page.locator('dialog:not(.sheet)').waitFor({ state: 'detached' });
  await page.click('.sheet >> text=Save changes');
  await toast(/^Saved\. (Your changes are live|Visitors see it within 15 minutes)\.$/);
  const url = (await siteText('/about')).match(/\/uploads\/new-face-[0-9a-f]+\.webp/)[0];
  uploads.push(url);
  await page.goto(s.base + '/admin/media');
});

test('a file that is not allowed is explained', async () => {
  await page.setInputFiles('#files', { name: 'x.png', mimeType: 'image/png', buffer: Buffer.from('<?php phpinfo();') });
  await toast('Use a JPG, PNG, WebP, GIF, MP4 or WebM file.');
  page.problems = page.problems.filter(p => !p.includes('422'));
});

test('a photo that is too big is shrunk before it is sent, and keeps its shape', async () => {
  await page.goto(s.base + '/admin/media');
  const limit = Number(await page.locator('body').getAttribute('data-upload-limit'));
  const photo = await page.evaluate(async () => {
    const c = Object.assign(document.createElement('canvas'), { width: 4000, height: 3000 }), g = c.getContext('2d'), d = g.createImageData(4000, 3000);
    for (let i = 0; i < d.data.length; i += 4) { const n = Math.random() * 90; d.data[i] = 80 + n; d.data[i + 1] = 90 + n; d.data[i + 2] = 60 + n; d.data[i + 3] = 255; }
    g.putImageData(d, 0, 0);
    const b = await new Promise(r => c.toBlob(r, 'image/jpeg', .95));
    return new Promise(r => { const f = new FileReader(); f.onload = () => r(f.result.split(',')[1]); f.readAsDataURL(b); });
  });
  const buffer = Buffer.from(photo, 'base64');
  assert.equal(buffer.length > limit, true);
  await Promise.all([page.waitForEvent('load'), page.setInputFiles('#files', { name: 'Big day.jpg', mimeType: 'image/jpeg', buffer })]);
  const url = await page.locator('[data-url^="/uploads/big-day-"]').getAttribute('data-url');
  uploads.push(url);
  const r = await fetch(s.base + url);
  assert.equal((await r.arrayBuffer()).byteLength <= limit, true);
  const [w, h] = await page.evaluate(async u => { const i = new Image(); i.src = u; await i.decode(); return [i.naturalWidth, i.naturalHeight]; }, url);
  assert.equal(w >= 1200, true);
  assert.equal(Math.abs(w / h - 4 / 3) < 0.01, true);
});

test('a video that is too big is explained without sending it', async () => {
  let sent = false;
  page.on('request', r => { sent ||= r.url().endsWith('/media/upload'); });
  await page.setInputFiles('#files', { name: 'long.mp4', mimeType: 'video/mp4', buffer: Buffer.alloc(9 * 1024 * 1024) });
  await toast('long.mp4: This file is too big');
  assert.equal(sent, false);
});

test('two open tabs cannot overwrite each other', async () => {
  const other = await page.context().newPage();
  await page.goto(s.base + '/admin/edit/home');
  await other.goto(s.base + '/admin/edit/home');
  await page.locator('[data-path=hero_hint] input').fill('From tab one');
  await save();
  await other.locator('[data-path=hero_hint] input').fill('From tab two');
  await other.click('#save');
  await other.locator('.toast', { hasText: 'Someone else saved this page' }).waitFor();
  assert.match(await siteText('/'), /From tab one/);
  await other.close();
});

test('SEO changes reach the page and the SEO check', async () => {
  await page.goto(s.base + '/admin/edit/seo');
  await page.click('[data-item="pages.4"]>header .open');
  await page.locator('[data-path="pages.4.title"] input').fill('Crew');
  await save();
  assert.match(await siteText('/about'), /<title>Crew<\/title>/);
  await page.goto(s.base + '/admin/seo');
  assert.equal(await page.locator('[data-check="about-title-length"]').getAttribute('data-ok'), '0');
});

test('an earlier version can be restored', async () => {
  await page.goto(s.base + '/admin/history');
  await page.locator('button', { hasText: 'Restore' }).first().click();
  await page.click('dialog button:text("Restore")');
  await page.locator('.notice', { hasText: 'back to that version' }).waitFor();
  assert.doesNotMatch(await siteText('/about'), /<title>Crew<\/title>/);
});

test('the phone menu opens and closes with the keyboard', async () => {
  await page.setViewportSize({ width: 375, height: 740 });
  await page.goto(s.base + '/admin');
  await page.click('#menu');
  await page.locator('.side a', { hasText: 'Client logos' }).waitFor({ state: 'visible' });
  await page.keyboard.press('Escape');
  await page.locator('.side a', { hasText: 'Client logos' }).waitFor({ state: 'hidden' });
  await page.setViewportSize({ width: 1440, height: 900 });
});

test('signing out closes the panel, and there were no errors along the way', async () => {
  await page.click('[aria-label="Sign out"]');
  await page.waitForURL('**/admin/login');
  await page.goto(s.base + '/admin/edit/home');
  assert.match(page.url(), /\/admin\/login$/);
  assert.deepEqual(page.problems, []);
  assert.doesNotMatch(s.log(), /PHP (Warning|Notice|Deprecated|Fatal)|Uncaught|Exception/);
});
