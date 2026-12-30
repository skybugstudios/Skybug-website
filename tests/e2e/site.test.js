const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const { start, scrollThrough, layout } = require('./helpers');

let s;
before(async () => { s = await start(8611); });
after(() => s.stop());

const PAGES = ['/', '/work', '/services', '/skybug-ai', '/about', '/contact'];
for (const [name, viewport] of [['desktop', { width: 1440, height: 900 }], ['tablet', { width: 820, height: 1100 }], ['phone', { width: 375, height: 740 }]]) {
  test(`every page is clean on ${name}`, async () => {
    const page = await s.page({ viewport });
    for (const p of PAGES) {
      await page.goto(s.base + p);
      await scrollThrough(page);
      assert.deepEqual(await layout(page), { overflow: 0, broken: [] }, p);
      assert.equal(await page.locator('.rv:not(.in)').count() < 6, true, `${p} reveals its content`);
    }
    assert.deepEqual(page.problems, []);
    await page.context().close();
  });
}

test('the menu moves between pages', async () => {
  const page = await s.page();
  await page.goto(s.base);
  await page.click('nav >> text=Services');
  await page.waitForURL('**/services');
  assert.equal(await page.locator('nav [aria-current=page]').innerText(), 'SERVICES');
  await page.waitForFunction(() => getComputedStyle(document.querySelector('#curtain')).opacity === '0');
  await page.goBack();
  await page.waitForURL(s.base + '/');
  await page.waitForFunction(() => getComputedStyle(document.querySelector('#curtain')).opacity === '0');
  await page.context().close();
});

test('links from the old one-page website still arrive', async () => {
  const page = await s.page();
  for (const [from, to] of [['#work', '/work'], ['#skybug-ai', '/skybug-ai'], ['#music-videos', '/work#music-videos'], ['#films', '/work'], ['#ai-showcase', '/skybug-ai#ai-showcase']]) {
    await page.goto('about:blank');
    await page.goto(`${s.base}/${from}`);
    await page.waitForURL(s.base + to);
  }
  await page.context().close();
});

test('the case slider moves with its buttons, dots and keys', async () => {
  const page = await s.page({ reducedMotion: 'reduce' });
  await page.goto(s.base);
  const current = () => page.locator('#cdots button').evaluateAll(d => d.findIndex(b => b.getAttribute('aria-current') === 'true'));
  const reaches = n => page.waitForFunction(i => document.querySelectorAll('#cdots button')[i].getAttribute('aria-current') === 'true', n);
  await page.click('#cnext'); await reaches(1);
  await page.click('#cprev'); await reaches(0);
  await page.click('#cprev'); await reaches(7);
  await page.locator('#cdots button').nth(3).click(); await reaches(3);
  await page.locator('#ctrack').focus(); await page.keyboard.press('ArrowRight'); await reaches(4);
  assert.equal(await current(), 4);
  await page.context().close();
});

test('the showreel loads the real YouTube film when it comes near', async () => {
  const page = await s.page();
  await page.goto(s.base);
  await page.locator('#reel').scrollIntoViewIfNeeded();
  assert.match(await page.locator('#reelBox iframe').getAttribute('src'), /youtube-nocookie\.com\/embed\/Zp5-TKsk9n4/);
  await page.context().close();
});

test('the brief is written into the WhatsApp link', async () => {
  const page = await s.page();
  await page.goto(s.base + '/contact');
  await page.fill('#nm', 'Asha & Co');
  await page.click('#pills >> text="Ad Films"');
  await page.click('#pills >> text="Music Videos"');
  await page.click('#pills >> text="Music Videos"');
  await page.click('#budget >> text="Just exploring"');
  await page.click('#budget >> text="Ready to shoot"');
  await page.fill('#msg', 'By Diwali?');
  const u = new URL(await page.getAttribute('#send', 'href'));
  assert.equal(u.origin + u.pathname, 'https://wa.me/918320338296');
  assert.equal(u.searchParams.get('text'), 'Hi Skybug! Let’s create something.\nName: Asha & Co\nNeed: Ad Films\nStage: Ready to shoot\nNotes: By Diwali?');
  await page.context().close();
});

test('the website reads fully with motion turned off', async () => {
  const page = await s.page({ reducedMotion: 'reduce' });
  await page.goto(s.base);
  assert.equal(await page.locator('.stat b').first().innerText(), '10+');
  assert.equal(await page.locator('main h2').last().evaluate(e => getComputedStyle(e).opacity), '1');
  await page.context().close();
});

test('the phone menu stays on one line under the logo', async () => {
  const page = await s.page({ viewport: { width: 360, height: 740 } });
  await page.goto(s.base + '/work');
  const tops = await page.locator('nav ul li a:visible').evaluateAll(a => a.map(x => Math.round(x.getBoundingClientRect().top)));
  assert.equal(tops.length, 5);
  assert.equal(new Set(tops).size, 1);
  assert.equal((await layout(page)).overflow, 0);
  await page.context().close();
});

test('film stills stay up until the showreel has loaded', async () => {
  const page = await s.page();
  let release;
  await page.route('**/embed/**', async r => { await new Promise(ok => { release = ok; }); await r.fulfill({ status: 200, contentType: 'text/html', body: '' }); });
  await page.goto(s.base, { waitUntil: 'domcontentloaded' });
  await page.locator('#reel').scrollIntoViewIfNeeded();
  const seen = () => page.locator('#reelBox iframe').evaluate(f => getComputedStyle(f).opacity);
  assert.equal(await seen(), '0');
  while (!release) await page.waitForTimeout(20);
  release();
  await page.waitForFunction(() => getComputedStyle(document.querySelector('#reelBox iframe')).opacity === '1');
  await page.context().close();
});

for (const [name, viewport] of [['desktop', { width: 1440, height: 900 }], ['a phone', { width: 375, height: 740 }], ['a phone on its side', { width: 740, height: 360 }]]) {
  test(`films open in a player that fits ${name}`, async () => {
    const page = await s.page({ viewport });
    await page.goto(s.base + '/work');
    const card = page.locator('.wcard[data-play]').first();
    for (const [shape, ratio] of [['wide', 16 / 9], ['tall', 9 / 16], ['square', 1]]) {
      await card.evaluate((c, v) => { c.dataset.shape = v; }, shape);
      await card.click();
      const frame = page.locator('.player iframe');
      assert.match(await frame.getAttribute('src'), /^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]{11}\?/);
      const r = await frame.boundingBox();
      assert.equal(Math.abs(r.width / r.height - ratio) < 0.02, true, `${shape} is ${r.width}x${r.height}`);
      assert.equal(r.x >= 0 && r.y >= 0 && r.x + r.width <= viewport.width && r.y + r.height <= viewport.height, true, `${shape} fits`);
      assert.equal(r.width > viewport.width * .9 || r.height > viewport.height * .6, true, `${shape} is as big as it can be`);
      const link = await page.locator('.player a').boundingBox();
      assert.equal(link.y + link.height <= viewport.height && link.y >= r.y + r.height, true, 'the link under the video is on screen');
      await page.keyboard.press('Escape');
      await page.locator('.player').waitFor({ state: 'detached' });
    }
    assert.equal(await card.evaluate(c => c === document.activeElement), true);
    assert.equal(page.url(), s.base + '/work');
    assert.deepEqual(page.problems, []);
    await page.context().close();
  });
}

test('Google Drive videos and uploaded clips use the same player', async () => {
  const page = await s.page();
  await page.goto(s.base + '/work');
  const card = page.locator('.wcard[data-play]').first();
  const drive = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/preview';
  await card.evaluate((c, u) => { c.dataset.kind = 'drive'; c.dataset.play = u; }, drive);
  await card.click();
  assert.equal(await page.locator('.player iframe').getAttribute('src'), drive);
  assert.match(await page.locator('.player a').innerText(), /Google Drive/);
  await page.click('.player [aria-label="Close"]');
  await card.evaluate(c => { c.dataset.kind = 'file'; c.dataset.play = '/uploads/none-1a2b3c4d.mp4'; });
  await card.click();
  assert.equal(await page.locator('.player video[controls]').count(), 1);
  await page.context().close();
});

test('the showreel can be played with sound', async () => {
  const page = await s.page();
  await page.goto(s.base);
  await page.locator('#reel').scrollIntoViewIfNeeded();
  await page.click('#reelPlay');
  assert.match(await page.locator('.player iframe').getAttribute('src'), /Zp5-TKsk9n4\?autoplay=1(?!.*mute)/);
  await page.context().close();
});

test('YouTube pictures are shown without their black bars', async () => {
  const page = await s.page();
  await page.goto(s.base + '/work');
  const [img, frame] = await page.locator('.wcard .th').first().evaluate(t => {
    const i = t.querySelector('img'); i.src = 'https://i.ytimg.com/vi/x/hqdefault.jpg'; i.style.transition = 'none';
    return [i, t].map(e => { const r = e.getBoundingClientRect(); return [r.top, r.height]; });
  });
  assert.equal(img[1] / frame[1] > 1.32, true);
  assert.equal(Math.abs((img[0] + img[1] / 2) - (frame[0] + frame[1] / 2)) < 1, true);
  await page.context().close();
});

test('a picture that does not load gives way to the film’s colours', async () => {
  const page = await s.page();
  await page.route('**/assets/films/waff.webp*', r => r.fulfill({ status: 200, contentType: 'text/html', body: '' }));
  await page.goto(s.base + '/work');
  await page.locator('.wcard:has(h3:text("WAFF"))').scrollIntoViewIfNeeded();
  await page.locator('.wcard:has(h3:text("WAFF")) img').waitFor({ state: 'hidden' });
  await page.context().close();
});
