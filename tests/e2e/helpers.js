const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');

/** Runs the website against an empty storage folder. */
async function start(port) {
  const storage = fs.mkdtempSync(path.join(os.tmpdir(), 'skybug-e2e-'));
  const php = spawn('php', ['-d', 'upload_max_filesize=2M', '-S', `127.0.0.1:${port}`, '-t', 'public_html', 'public_html/index.php'], { cwd: ROOT, env: { ...process.env, SKYBUG_STORAGE: storage, PHP_CLI_SERVER_WORKERS: '4' }, stdio: ['ignore', 'ignore', 'pipe'], detached: true });
  let log = '';
  php.stderr.on('data', d => { log += d; });
  const base = `http://127.0.0.1:${port}`;
  for (let i = 0; ; i++) {
    try { await fetch(base + '/robots.txt'); break; } catch (e) { if (i > 50) throw e; await new Promise(r => setTimeout(r, 100)); }
  }
  const browser = await chromium.launch();
  return {
    base, storage, browser, log: () => log,
    /** A page that records every browser error. Other websites are blocked, so tests don't depend on them. */
    async page(options = {}) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, ...options });
      await context.route(u => u.hostname !== '127.0.0.1', r => r.fulfill({ status: 200, contentType: 'text/html', body: '' }));
      context.setDefaultTimeout(8000);
      const page = await context.newPage();
      page.problems = [];
      page.on('pageerror', e => page.problems.push(String(e)));
      page.on('console', m => { if (['error', 'warning'].includes(m.type()) && !/GPU stall|WebGL|GL Driver/.test(m.text())) page.problems.push(m.text()); });
      page.on('response', r => { if (r.status() >= 400) page.problems.push(`${r.status()} ${r.url()}`); });
      return page;
    },
    async stop() { await browser.close(); process.kill(-php.pid); fs.rmSync(storage, { recursive: true, force: true }); },
  };
}

/** Scrolls through the page so lazy images and animations all run. */
async function scrollThrough(page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); }
  });
  await page.waitForTimeout(300);
}
/** Loads every image, on screen or not, and measures sideways overflow. */
const layout = page => page.evaluate(async () => {
  const images = [...document.images].filter(i => !i.src.includes('ytimg'));
  const loaded = await Promise.all(images.map(i => { i.loading = 'eager'; return i.decode().then(() => null, () => i.src); }));
  return { overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth, broken: loaded.filter(Boolean) };
});

module.exports = { start, scrollThrough, layout };
