import assert from 'node:assert/strict';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, describe, it } from 'node:test';
import { PNG } from 'pngjs';
import { EXIT_DIFFERENCES, EXIT_OK, main } from '../lib/cli.js';
import { parseConfig } from '../lib/config.js';
import { readManifest, shoot, visualDirectory } from '../lib/shoot.js';
import { noBrowser, pixel, solidPng } from './helpers/browser.js';
import { html, startServer } from './helpers/server.js';

const WHITE = [255, 255, 255];
const RED = [255, 0, 0];
const BLUE = [0, 0, 255];
const MAGENTA = [255, 0, 255];

// Home page: an endless animation, a changing date (masked), a banner (hidden), a video (hidden by default) under an
// overlay and a lazy image far below
const style = `<style>
  body { margin: 0; background: #fff; }
  .box { height: 100px; background: rgb(255, 0, 0); }
  .spin { width: 50px; height: 50px; background: #0f0; animation: spin 1s linear infinite; }
  @keyframes spin { to { transform: rotate(360deg); } }
  .date { display: block; height: 40px; font-size: 30px; }
  .banner { position: absolute; top: 300px; left: 0; width: 100px; height: 50px; background: rgb(255, 0, 0); }
  .lazy { display: block; margin-top: 2000px; width: 100px; height: 100px; }
  .clip { position: absolute; top: 400px; left: 200px; width: 100px; height: 50px; background: #000; }
  .overlay { position: absolute; z-index: 1; top: 400px; left: 200px; width: 50px; height: 50px; background: rgb(255, 0, 0); }
</style>`;

const homeBody = () =>
  `<div class="box"></div><div class="spin"></div><span class="date">${Date.now()}</span>` +
  '<div class="banner"></div><video class="clip"></video><div class="overlay"></div><img class="lazy" src="/blue.png" loading="lazy" alt="">';

const routes = {
  '/': () => ({ body: html(style, homeBody()) }),
  '/long/': { body: html('<style>body { margin: 0; }</style>', '<div style="height: 30000px; background: #fff"></div>') },
  '/blue.png': { headers: { 'content-type': 'image/png' }, body: solidPng(100, 100, BLUE) },
  '/secret/': (request) =>
    request.headers.authorization === `Basic ${Buffer.from('user:pass').toString('base64')}`
      ? { body: html('', 'secret') }
      : { status: 401, headers: { 'www-authenticate': 'Basic realm="test"' }, body: 'no' },
};

describe('shoot', { skip: noBrowser }, () => {
  let server;
  let root;
  let config;
  let raw;

  before(async () => {
    server = await startServer(routes);
    root = mkdtempSync(join(tmpdir(), 'site-audit-shoot-'));
    raw = {
      sites: [{ id: 'main', reference: server.url, test: server.url }],
      output: 'out',
      request: { delay: 0 },
      visual: {
        viewports: { small: { width: 400, height: 300 }, wide: { width: 800, height: 600 } },
        maxHeight: 5000,
        settle: 0,
        timeout: 10000,
        hide: ['.banner'],
        mask: ['.date'],
        pages: ['/', { path: '/long/', viewports: ['small'] }, { path: '/missing/', viewports: ['small'] }, { path: '/secret/', viewports: ['small'] }],
      },
    };
    config = parseConfig(raw, { root });
    writeFileSync(join(root, 'site-audit.json'), JSON.stringify(raw));
  });

  after(async () => {
    await server?.close();
    rmSync(root, { recursive: true, force: true });
  });

  const image = (shot) => PNG.sync.read(readFileSync(join(visualDirectory(config.output), shot.file)));

  it('takes a screenshot of every page and viewport', async () => {
    const manifest = await shoot(config, 'reference', { env: { SITE_AUDIT_AUTH_REFERENCE: 'user:pass' } });
    assert.match(manifest.browser, /^Chromium \d+/);
    const { shots } = manifest.sites.main;
    assert.deepEqual(Object.keys(shots), ['/ @small', '/ @wide', '/long/ @small', '/missing/ @small', '/secret/ @small']);

    const home = shots['/ @small'];
    assert.equal(home.status, 200);
    assert.equal(home.width, 400);
    assert.ok(home.height > 2000, 'full page, not only the viewport');
    assert.equal(shots['/ @wide'].width, 800);
    assert.deepEqual(readManifest(config.output, 'reference'), manifest);

    // Taller than maxHeight: cut off
    assert.equal(shots['/long/ @small'].truncated, true);
    assert.equal(shots['/long/ @small'].height, 5000);
    // Error pages are captured as well
    assert.equal(shots['/missing/ @small'].status, 404);
    assert.ok(existsSync(join(visualDirectory(config.output), shots['/missing/ @small'].file)));
    // Basic Auth from the environment
    assert.equal(shots['/secret/ @small'].status, 200);
    assert.equal(existsSync(join(visualDirectory(config.output), 'reference', 'main.partial')), false);
  });

  it('hides, masks and loads lazy images', () => {
    const manifest = readManifest(config.output, 'reference');
    const png = image(manifest.sites.main.shots['/ @small']);
    assert.deepEqual(pixel(png, 10, 10), RED, 'box at the top');
    assert.deepEqual(pixel(png, 50, 320), WHITE, 'banner hidden');
    assert.deepEqual(pixel(png, 10, 170), MAGENTA, 'date masked');
    assert.deepEqual(pixel(png, 275, 425), WHITE, 'video hidden by default');
    assert.deepEqual(pixel(png, 225, 425), RED, 'overlay above the hidden video stays visible');
    const lazyTop = png.height - 100;
    assert.deepEqual(pixel(png, 50, lazyTop + 50), BLUE, 'lazy image loaded');
  });

  it('takes the same image twice despite animation, date and lazy loading', async () => {
    const test = await shoot(config, 'test', { page: '/' });
    const reference = readManifest(config.output, 'reference');
    for (const id of ['/ @small', '/ @wide']) {
      const a = image(reference.sites.main.shots[id]);
      const b = image(test.sites.main.shots[id]);
      assert.equal(a.height, b.height);
      assert.ok(a.data.equals(b.data), `${id}: images differ`);
    }
  });

  it('compares the screenshots on the command line', async () => {
    const out = [];
    const run = (argv) => main([...argv, '--config', 'site-audit.json'], { root, stdout: (text) => out.push(text), stderr: (text) => out.push(text) });
    assert.equal(await run(['visual']), EXIT_OK, out.join('\n'));
    assert.match(out.join('\n'), /0 changed, 3 one side only, 2 matched/);
    assert.ok(existsSync(join(visualDirectory(config.output), 'report.html')));

    // A red box turns blue: "visual run" shoots the test side again and finds the difference
    routes['/'] = () => ({ body: html(style.replace('rgb(255, 0, 0); }', 'rgb(0, 0, 255); }'), homeBody()) });
    assert.equal(await run(['visual', 'run', '--page', '/']), EXIT_DIFFERENCES);
    const report = JSON.parse(readFileSync(join(visualDirectory(config.output), 'report.json'), 'utf8'));
    assert.deepEqual(
      report.sites[0].shots.filter((item) => item.category === 'changed').map((item) => item.id),
      ['/ @small', '/ @wide'],
    );
    routes['/'] = () => ({ body: html(style, homeBody()) });
  });

  it('adds to the earlier shots when shooting single pages or viewports', async () => {
    const before = readManifest(config.output, 'reference').sites.main.shots;
    const manifest = await shoot(config, 'reference', { viewport: 'wide', env: {} });
    const { shots } = manifest.sites.main;
    assert.deepEqual(Object.keys(shots), Object.keys(before));
    assert.equal(shots['/ @wide'].status, 200);
    assert.deepEqual(shots['/long/ @small'], before['/long/ @small']);
    assert.ok(existsSync(join(visualDirectory(config.output), shots['/long/ @small'].file)));
  });

  it('replaces the earlier shots on a full run', async () => {
    const long = readManifest(config.output, 'reference').sites.main.shots['/long/ @small'].file;
    const manifest = await shoot(config, 'reference', { limit: 1, env: {} });
    assert.deepEqual(Object.keys(manifest.sites.main.shots), ['/ @small', '/ @wide']);
    assert.equal(existsSync(join(visualDirectory(config.output), long)), false);
  });
});

describe('shoot with scenarios', { skip: noBrowser }, () => {
  let server;
  let root;
  let config;

  // Two buttons open the same panel (different markup per side), a toggle opens an off-canvas menu
  const widgets = html(
    `<style>
      body { margin: 0; background: #fff; }
      .panel { display: none; width: 200px; height: 100px; background: rgb(255, 0, 0); }
      .panel.is-open { display: block; }
      .menu { position: fixed; top: 0; left: 0; width: 200px; height: 100vh; background: rgb(0, 0, 255); transform: translateX(-100%); transition: transform 1s; }
      .menu.is-open { transform: none; }
      .tall { height: 3000px; }
      .sticky { position: sticky; top: 0; z-index: 2; height: 40px; background: rgb(0, 128, 0); }
      .far { height: 1200px; background: rgb(255, 255, 0); }
    </style>`,
    `<header class="sticky"></header><button class="open-a">A</button><button class="open-b">B</button><button class="menu-toggle">Menu</button>
    <div class="panel"></div><nav class="menu"></nav><div class="tall"></div><div class="far"></div>
    <script>
      const open = () => document.querySelector('.panel').classList.add('is-open');
      document.querySelector('.open-a').addEventListener('click', open);
      document.querySelector('.open-b').addEventListener('click', open);
      document.querySelector('.menu-toggle').addEventListener('click', () => document.querySelector('.menu').classList.add('is-open'));
    </script>`,
  );

  before(async () => {
    server = await startServer({ '/widgets/': { body: widgets } });
    root = mkdtempSync(join(tmpdir(), 'site-audit-scenarios-'));
    config = parseConfig(
      {
        sites: [{ id: 'main', reference: server.url, test: server.url }],
        output: 'out',
        request: { delay: 0 },
        visual: {
          viewports: { small: { width: 400, height: 300 } },
          settle: 0,
          timeout: 3000,
          scenarios: {
            panel: { steps: [{ click: { reference: '.open-a', test: '.open-b' } }], target: '.panel' },
            menu: { steps: [{ click: '.menu-toggle' }], target: 'viewport' },
            broken: { steps: [{ wait: 10 }, { click: '.missing' }] },
            far: { steps: [{ scroll: '.far' }], target: '.far' },
          },
          pages: [{ path: '/widgets/', scenarios: ['panel', 'menu', 'broken', 'far'] }],
        },
      },
      { root },
    );
  });

  after(async () => {
    await server?.close();
    rmSync(root, { recursive: true, force: true });
  });

  const image = (shot) => PNG.sync.read(readFileSync(join(visualDirectory(config.output), shot.file)));

  it('captures the states after the steps', async () => {
    const { shots } = (await shoot(config, 'reference', { env: {} })).sites.main;
    assert.deepEqual(Object.keys(shots), ['/widgets/ @small', '/widgets/ @small #broken', '/widgets/ @small #far', '/widgets/ @small #menu', '/widgets/ @small #panel']);

    const panel = shots['/widgets/ @small #panel'];
    assert.equal(panel.scenario, 'panel');
    assert.match(panel.file, /--panel\.png$/);
    assert.deepEqual([panel.width, panel.height], [200, 100]);
    assert.deepEqual(pixel(image(panel), 100, 50), RED);

    // An element taller than the viewport: no sticky header inside the image, whatever the scroll position
    const far = shots['/widgets/ @small #far'];
    assert.deepEqual([far.width, far.height], [400, 1200]);
    const farImage = image(far);
    for (let y = 0; y < farImage.height; y += 10) {
      assert.deepEqual(pixel(farImage, 10, y), [255, 255, 0], `row ${y}`);
    }

    // Viewport only, menu open without waiting for its transition
    const menu = shots['/widgets/ @small #menu'];
    assert.deepEqual([menu.width, menu.height], [400, 300]);
    assert.deepEqual(pixel(image(menu), 10, 150), BLUE);
    assert.deepEqual(pixel(image(menu), 300, 150), WHITE);

    // A failing step: error for this scenario only
    const broken = shots['/widgets/ @small #broken'];
    assert.match(broken.error, /^step 2 \(click \.missing\): /);
    assert.equal(broken.file, null);
    assert.equal(shots['/widgets/ @small'].error, null);
    assert.ok(shots['/widgets/ @small'].height > 3000, 'the base shot of the page stays a full-page shot');
  });

  it('uses the selectors of each side', async () => {
    const { shots } = (await shoot(config, 'test', { env: {} })).sites.main;
    const reference = readManifest(config.output, 'reference').sites.main.shots;
    assert.ok(image(shots['/widgets/ @small #panel']).data.equals(image(reference['/widgets/ @small #panel']).data));
  });
});
