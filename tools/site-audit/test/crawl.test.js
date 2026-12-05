import assert from 'node:assert/strict';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, beforeEach, describe, it } from 'node:test';
import { EXIT_DIFFERENCES, EXIT_ERROR, EXIT_OK, main } from '../lib/cli.js';
import { parseConfig } from '../lib/config.js';
import { crawl, pool } from '../lib/crawl.js';
import { Progress } from '../lib/progress.js';
import { readSnapshot } from '../lib/snapshot.js';
import { html, startServer } from './helpers/server.js';

// Minimal extractor for the tests: <title> and href values (the real "seo" extractor uses an HTML parser)
const testExtractor = {
  name: 'test',
  fields: ['title', 'canonical'],
  extract: ({ html: text }) => ({
    fields: {
      title: /<title>(.*?)<\/title>/.exec(text)?.[1] ?? null,
      canonical: /<link rel="canonical" href="(.*?)"/.exec(text)?.[1] ?? null,
    },
    links: [...text.matchAll(/href="(.*?)"/g)].map((match) => match[1]),
  }),
};

const sitemap = (origin, ...paths) => ({
  headers: { 'content-type': 'application/xml' },
  body: `<urlset>${paths.map((path) => `<url><loc>${origin}${path}</loc></url>`).join('')}</urlset>`,
});

const page = (title, body = '', head = '') => ({ body: html(`<title>${title}</title>${head}`, body) });

describe('pool', () => {
  it('runs items added while running and limits the parallelism', async () => {
    const items = [1, 2, 3];
    const seen = [];
    let active = 0;
    let peak = 0;
    await pool(2, () => items.shift(), async (item) => {
      active++;
      peak = Math.max(peak, active);
      await new Promise((resolve) => setTimeout(resolve, 5));
      seen.push(item);
      if (item === 1) {
        items.push(4);
      }
      active--;
    });
    assert.deepEqual(seen.sort(), [1, 2, 3, 4]);
    assert.equal(peak, 2);
  });

  it('rejects on the first error', async () => {
    const items = [1, 2];
    await assert.rejects(pool(1, () => items.shift(), async () => Promise.reject(new Error('boom'))), /boom/);
  });
});

describe('crawl and compare', () => {
  let reference;
  let test;
  let root;
  let config;

  before(async () => {
    reference = await startServer();
    test = await startServer();
  });
  after(async () => {
    await reference.close();
    await test.close();
  });
  beforeEach(() => {
    root = mkdtempSync(join(tmpdir(), 'site-audit-crawl-'));
    reference.requests.length = 0;
    test.requests.length = 0;

    // Reference: the old site
    reference.routes = {
      '/robots.txt': { headers: { 'content-type': 'text/plain' }, body: `Sitemap: ${reference.origin}/sitemap.xml\n` },
      '/sitemap.xml': sitemap(reference.origin, '/', '/same/', '/title/', '/gone/', '/moved/', '/fileadmin/x.pdf'),
      '/': page('Home', '<a href="/linked/">linked</a> <a href="/same/?filter=1">filter</a> <a href="https://other.example/">x</a>'),
      '/same/': page('Same', '', `<link rel="canonical" href="${reference.origin}/same/">`),
      '/title/': page('Old title'),
      '/gone/': page('Gone'),
      '/moved/': page('Moved'),
      '/linked/': page('Linked'),
    };
    // Test: the new site
    test.routes = {
      '/robots.txt': { headers: { 'content-type': 'text/plain' }, body: 'User-agent: *\nDisallow: /typo3/\n' },
      '/sitemap.xml': sitemap(test.origin, '/', '/same/', '/title/', '/new/'),
      '/': page('Home', '<a href="/linked/">linked</a>'),
      '/same/': page('Same', '', `<link rel="canonical" href="${test.origin}/same/">`),
      '/title/': page('New title'),
      '/moved/': { status: 301, headers: { location: '/new/' } },
      '/new/': page('New'),
      '/linked/': page('Linked'),
    };

    writeFileSync(
      join(root, 'site-audit.json'),
      JSON.stringify({
        sites: [{ id: 'main', reference: reference.url, test: test.url }],
        follow: { enabled: true, maxPages: 10 },
        ignore: ['^/fileadmin/'],
        request: { delay: 0, retries: 0 },
      }),
    );
    config = parseConfig(JSON.parse(readFileSync(join(root, 'site-audit.json'), 'utf8')), { root });
  });

  it('crawls a side from robots.txt, sitemaps and links', async () => {
    const messages = [];
    const snapshot = await crawl(config, 'reference', { extractors: [testExtractor], log: (message) => messages.push(message) });
    const site = snapshot.sites.main;
    assert.deepEqual(Object.keys(site.pages), ['/', '/gone/', '/linked/', '/moved/', '/same/', '/title/']);
    assert.deepEqual(site.ignored, ['/fileadmin/x.pdf']);
    assert.deepEqual(site.pages['/linked/'].sources, ['link']);
    assert.deepEqual(site.pages['/'].sources, ['base', 'sitemap']);
    assert.equal(site.pages['/title/'].fields.title, 'Old title');
    assert.equal(site.pages['/'].body, undefined, 'no HTML in the snapshot');
    assert.deepEqual(snapshot.fields, ['title', 'canonical']);
    assert.ok(!reference.requests.some((request) => request.path.includes('filter')), 'links with a query are not followed');
    assert.ok(messages.some((message) => /\[main\] reference: 6\/6 pages, 100 %/.test(message)));
    assert.deepEqual(readSnapshot(join(root, 'var/site-audit'), 'reference'), JSON.parse(JSON.stringify(snapshot)));
  });

  it('the test side also fetches every path of the reference', async () => {
    await crawl(config, 'reference', { extractors: [testExtractor] });
    const snapshot = await crawl(config, 'test', { extractors: [testExtractor] });
    const pages = snapshot.sites.main.pages;
    assert.deepEqual(pages['/gone/'].sources, ['reference']);
    assert.equal(pages['/gone/'].finalStatus, 404);
    assert.deepEqual(pages['/moved/'].redirects, [{ status: 301, location: `${test.origin}/new/` }]);
  });

  it('stops at the limit and keeps other sites of an earlier snapshot', async () => {
    await crawl(config, 'reference', { extractors: [testExtractor] });
    const earlier = readSnapshot(config.output, 'reference');
    earlier.sites.other = { pages: {} };
    writeFileSync(join(config.output, 'reference.json'), JSON.stringify(earlier));

    const snapshot = await crawl(config, 'reference', { extractors: [testExtractor], limit: 2 });
    assert.equal(Object.keys(snapshot.sites.main.pages).length, 2);
    assert.equal(snapshot.sites.main.limited, true);
    assert.ok(snapshot.sites.other);
  });

  it('keeps the old snapshot when the crawl aborts', async () => {
    await crawl(config, 'reference', { extractors: [testExtractor] });
    const earlier = readFileSync(join(config.output, 'reference.json'), 'utf8');
    reference.routes['/robots.txt'] = { status: 503, headers: { 'retry-after': '3600' } };
    await assert.rejects(crawl(config, 'reference', { extractors: [testExtractor] }), /asks to wait 3600 s/);
    assert.equal(readFileSync(join(config.output, 'reference.json'), 'utf8'), earlier);
  });

  it('without extractor pages are recorded with status and redirects only', async () => {
    const messages = [];
    const snapshot = await crawl(config, 'reference', { extractors: [], log: (message) => messages.push(message) });
    assert.equal(snapshot.sites.main.pages['/'].fields, null);
    assert.equal(snapshot.sites.main.pages['/linked/'], undefined, 'links are not followed');
    assert.ok(messages.includes('Note: no extractor available - pages are recorded with status and redirects only.'));
  });

  it('compares both sides and writes the reports (CLI)', async () => {
    // The CLI uses the real extractors; the snapshots of this test come from the test extractor
    await crawl(config, 'reference', { extractors: [testExtractor] });
    await crawl(config, 'test', { extractors: [testExtractor] });
    const out = [];
    const code = await main(['compare', '--config', 'site-audit.json'], { root, stdout: (text) => out.push(text), stderr: (text) => out.push(text) });
    assert.equal(code, EXIT_DIFFERENCES);
    assert.match(out[0], /^Compared: 1 missing, 1 status\/redirect, 1 changed, 1 only in test, 0 not crawled, 3 matched, 1 ignored$/);
    assert.equal(out.at(-1), 'Report: var/site-audit/report.md (all data: report.json)');

    const report = JSON.parse(readFileSync(join(config.output, 'report.json'), 'utf8'));
    const byKey = Object.fromEntries(report.sites[0].pages.map((entry) => [entry.key, entry]));
    assert.equal(byKey['/gone/'].category, 'missing');
    assert.equal(byKey['/moved/'].category, 'status');
    assert.deepEqual(byKey['/moved/'].diffs, [
      { field: 'status', reference: 200, test: 301 },
      { field: 'redirect', reference: null, test: '301 -> {main}/new/' },
    ]);
    assert.deepEqual(byKey['/title/'].diffs, [{ field: 'title', reference: 'Old title', test: 'New title' }]);
    assert.equal(byKey['/same/'].category, 'matched', 'canonical on different hosts is the same page');
    assert.equal(byKey['/new/'].category, 'onlyTest');
    assert.deepEqual(report.fieldStats, { status: 2, redirect: 1, title: 1 });

    const markdown = readFileSync(join(config.output, 'report.md'), 'utf8');
    assert.match(markdown, /\| main \| 1 \| 1 \| 1 \| 1 \| 0 \| 3 \| 1 \|/);
    assert.match(markdown, /### Missing in test \(1\)\n\n- `\/gone\/` \[reference\]\(.*\/gone\/\) \[test\]\(.*\/gone\/\)\n {2}- status: `200` → `404`/);
    assert.match(markdown, /- title: `Old title` → `New title`/);
  });

  it('run crawls the test side with the real extractors and compares; equal sites exit with 0', async () => {
    test.routes = reference.routes;
    await crawl(config, 'reference');
    const out = [];
    const code = await main(['run', '--config', 'site-audit.json'], { root, stdout: (text) => out.push(text), stderr: (text) => out.push(text) });
    assert.equal(code, EXIT_OK, out.join('\n'));
    assert.ok(out.includes('Compared: 0 missing, 0 status/redirect, 0 changed, 0 only in test, 0 not crawled, 6 matched, 1 ignored'), out.join('\n'));
    const report = JSON.parse(readFileSync(join(config.output, 'report.json'), 'utf8'));
    assert.equal(report.fieldsCompared, 6);
    assert.ok(existsSync(join(config.output, 'report.md')));
  });

  it('reports an aborted crawl without stack trace', async () => {
    reference.routes['/robots.txt'] = { status: 429, headers: { 'retry-after': '120' } };
    const err = [];
    const code = await main(['crawl', 'reference', '--config', 'site-audit.json'], { root, stdout: () => {}, stderr: (text) => err.push(text) });
    assert.equal(code, EXIT_ERROR);
    assert.match(err[0], /^Error: http:\/\/127\.0\.0\.1:\d+ asks to wait 120 s \(HTTP 429\) - try again later$/);
    rmSync(root, { recursive: true, force: true });
  });
});

describe('Progress', () => {
  it('logs periodically while pages are queued and once at the end', () => {
    let now = 0;
    const lines = [];
    const progress = new Progress('[main] test', (line) => lines.push(line), { every: 1000, now: () => now });
    now = 1000;
    progress.page({ failed: false, queued: 3 });
    now = 1500;
    progress.page({ failed: true, queued: 2 });
    now = 2500;
    progress.page({ failed: false, queued: 0 });
    progress.finish();
    assert.deepEqual(lines, [
      '[main] test: 1/4 pages, 25 %, 1.0 pages/s, ~3 s left, 0 errors',
      '[main] test: 3/3 pages, 100 %, 1.2 pages/s, 3 s, 1 errors',
    ]);
  });
});
