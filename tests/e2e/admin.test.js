const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { start, layout } = require('./helpers');

let s, page;
const uploads = [];
const toast = t => page.locator('.toast', { hasText: t }).waitFor();
const save = async () => { await page.click('#save'); await toast('Saved. Your changes are live.'); await page.locator('.toast').evaluateAll(t => t.forEach(x => x.remove())); };
const siteText = async p => (await fetch(s.base + p)).text();

before(async () => { s = await start(8612); page = await s.page(); });
after(async () => { uploads.forEach(u => fs.rmSync(path.resolve(__dirname, '../../public_html' + u), { force: true })); await s.stop(); });

test('first-time setup with the key from the server', async () => {
  await page.goto(s.base + '/admin');
  assert.match(page.url(), /\/admin\/setup$/);
  await page.fill('[name=key]', s.setupKey());
  await page.fill('[name=name]', 'Het Patel');
  await page.fill('[name=email]', 'owner@example.com');
  await page.fill('[name=password]', 'a long password');
  await page.click('text=Create account');
  await page.waitForURL('**/admin');
  assert.equal(await page.locator('.welcome h2').innerText(), 'Welcome back, Het');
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
    }
  }
  await page.setViewportSize({ width: 1440, height: 900 });
  const before = await page.evaluate(() => document.documentElement.dataset.theme);
  await page.click('#theme');
  await page.reload();
  assert.notEqual(await page.evaluate(() => document.documentElement.dataset.theme), before);
  await page.click('#theme');
  assert.deepEqual(page.problems, []);
});

test('a checkbox lines up with its label', async () => {
  await page.goto(s.base + '/admin/edit/work');
  const middle = q => page.locator(q).first().evaluate(e => { const r = e.getBoundingClientRect(); return r.top + r.height / 2; });
  assert.equal(Math.abs(await middle('.check input') - await middle('.check span')) <= 2, true);
});

test('adding a film with a pasted YouTube link puts it on the website', async () => {
  await page.goto(s.base + '/admin/edit/work');
  await page.click('[data-item="categories.1"]>header .open');
  await page.click('[data-path="categories.1.films"]>.btn');
  const f = k => page.locator(`[data-path="categories.1.films.0.${k}"] input`).first();
  await f('title').fill('River <People>');
  await f('format').fill('Documentary');
  await f('line').fill('A year on the Sabarmati.');
  await f('youtube').fill('https://www.youtube.com/watch?v=GgMIiwjEbcA&t=5s');
  assert.equal(await page.locator('#state').innerText(), 'You have unsaved changes');
  await save();
  assert.equal(await f('youtube').inputValue(), 'GgMIiwjEbcA');
  const html = await siteText('/work');
  assert.match(html, /River &lt;People&gt;/);
  assert.match(html, /https:\/\/youtu\.be\/GgMIiwjEbcA/);
});

test('mistakes are shown next to the field and nothing goes live', async () => {
  await page.goto(s.base + '/admin/edit/work');
  await page.click('[data-item="categories.0"]>header .open');
  await page.click('[data-item="categories.0.films.0"]>header .open');
  await page.locator('[data-path="categories.0.films.0.title"] input').fill('');
  await page.click('[data-item="categories.0"]>header .open');
  await page.click('#save');
  await toast('Some fields need another look.');
  const field = page.locator('[data-path="categories.0.films.0.title"]');
  assert.equal(await field.locator('.err').innerText(), 'Film or client name is needed.');
  assert.equal(await field.locator('input').evaluate(i => i === document.activeElement), true);
  assert.match(await siteText('/work'), /AISSHPRA Jewels/);
  page.problems = page.problems.filter(p => !p.includes('422'));
  page.once('dialog', d => d.accept());
});

test('list items can be added, moved, removed and brought back', async () => {
  await page.goto(s.base + '/admin/edit/clients');
  const names = () => page.locator('.item .open span').allInnerTexts();
  const first = await names();
  await page.click('[aria-label="Move Zydus down"]');
  assert.deepEqual((await names()).slice(0, 2), [first[1], 'Zydus']);
  await page.click('[aria-label="Remove Zydus"]');
  assert.equal((await names()).includes('Zydus'), false);
  await page.click('.toast >> text=Undo');
  assert.deepEqual((await names()).slice(0, 2), [first[1], 'Zydus']);
  await save();
  const html = await siteText('/about');
  assert.equal(html.indexOf('alt="Torrent Pharma"') < html.indexOf('alt="Zydus"'), true);
});

test('a photo can be uploaded from the editor and shows on the website', async () => {
  await page.goto(s.base + '/admin/edit/bts');
  await page.click('text=Add photo or clip');
  await page.locator('[data-path="items.0.media"] button').first().click();
  await page.setInputFiles('dialog input[type=file]', { name: 'Shoot day.webp', mimeType: 'image/webp', buffer: fs.readFileSync(path.resolve(__dirname, '../../public_html/assets/team/dev.webp')) });
  await page.locator('dialog').waitFor({ state: 'detached' });
  await page.locator('[data-path="items.0.caption"] input').fill('Shoot day');
  await save();
  const url = (await siteText('/')).match(/\/uploads\/shoot-day-[0-9a-f]+\.webp/)[0];
  uploads.push(url);
  assert.equal((await fetch(s.base + url)).status, 200);
  await page.goto(s.base + '/admin/media');
  await page.locator(`[data-url="${url}"] [data-delete]`).click();
  await page.click('dialog button:text("Delete file")');
  await toast('still used in Behind the scenes');
  page.problems = page.problems.filter(p => !p.includes('409'));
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
  await page.locator('.side a', { hasText: 'Team' }).waitFor({ state: 'visible' });
  await page.keyboard.press('Escape');
  await page.locator('.side a', { hasText: 'Team' }).waitFor({ state: 'hidden' });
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
