const { execFileSync, spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');

/** Runs the Docker image the way Vercel does, against the empty database in SKYBUG_TEST_DB. */
function container(port) {
  const db = process.env.SKYBUG_TEST_DB, owner = { email: 'owner@example.com', password: 'a long password' };
  execFileSync('psql', [db, '-qc', 'DROP TABLE IF EXISTS skybug_docs, skybug_files, skybug_sessions'], { stdio: 'ignore' });
  const docker = (...args) => execFileSync('docker', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
  // --read-only: Vercel keeps nothing that is written, so writing anywhere but /tmp must never be needed.
  const id = docker('run', '-d', '--rm', '--read-only', '--tmpfs', '/tmp', '--tmpfs', '/run', '--network', 'host', '-e', `DATABASE_URL=${db}`, '-e', `ADMIN_EMAIL=${owner.email}`, '-e', `ADMIN_PASSWORD=${owner.password}`, '-e', 'HTTPS_PROXY=http://127.0.0.1:9',
    process.env.SKYBUG_E2E_IMAGE, 'sh', '-c', `mkdir -p /run/apache2 /run/lock && sed 's/Listen 80/Listen ${port}/' /etc/apache2/ports.conf > /tmp/ports.conf && sed -e 's#^Include ports.conf#Include /tmp/ports.conf#' /etc/apache2/apache2.conf > /tmp/apache2.conf && sed 's/:80>/:${port}>/' /etc/apache2/sites-available/000-default.conf > /tmp/site.conf && sed -i 's#^IncludeOptional sites-enabled.*#Include /tmp/site.conf#' /tmp/apache2.conf && exec apache2-foreground -d /etc/apache2 -f /tmp/apache2.conf`);
  return { owner, log: () => execFileSync('sh', ['-c', `docker logs ${id} 2>&1`], { encoding: 'utf8' }), stop: () => docker('kill', id) };
}

/** Runs the website with PHP's own server against an empty storage folder. */
function local(port) {
  const storage = fs.mkdtempSync(path.join(os.tmpdir(), 'skybug-e2e-'));
  const php = spawn('php', ['-d', 'upload_max_filesize=2M', '-S', `127.0.0.1:${port}`, '-t', 'public_html', 'public_html/index.php'], { cwd: ROOT, env: { ...process.env, SKYBUG_STORAGE: storage, HTTPS_PROXY: 'http://127.0.0.1:9', https_proxy: 'http://127.0.0.1:9', PHP_CLI_SERVER_WORKERS: '4' }, stdio: ['ignore', 'ignore', 'pipe'], detached: true });
  let log = '';
  php.stderr.on('data', d => { log += d; });
  return {
    key: () => fs.readFileSync(path.join(storage, 'setup-key.txt'), 'utf8'), log: () => log,
    stop: () => { process.kill(-php.pid); fs.rmSync(storage, { recursive: true, force: true }); },
  };
}

async function start(port) {
  if (process.env.SKYBUG_E2E_IMAGE) port += 100; // so both kinds can run side by side
  const server = process.env.SKYBUG_E2E_IMAGE ? container(port) : local(port);
  const base = `http://127.0.0.1:${port}`;
  for (let i = 0; ; i++) {
    try { await fetch(base + '/robots.txt'); break; } catch (e) { if (i > 50) throw e; await new Promise(r => setTimeout(r, 100)); }
  }
  const browser = await chromium.launch();
  return {
    base, browser, log: server.log, setupKey: server.key, owner: server.owner,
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
    async stop() { await browser.close(); server.stop(); },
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
  const images = [...document.images].filter(i => i.src.startsWith(location.origin));
  const loaded = await Promise.all(images.map(i => { i.loading = 'eager'; return i.decode().then(() => null, () => i.src); }));
  return { overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth, broken: loaded.filter(Boolean) };
});

module.exports = { start, scrollThrough, layout };
