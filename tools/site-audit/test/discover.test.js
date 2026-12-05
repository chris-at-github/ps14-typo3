import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, describe, it } from 'node:test';
import { gzipSync } from 'node:zlib';
import { readUrlLists } from '../lib/discover/lists.js';
import { parseRobots } from '../lib/discover/robots.js';
import { collectSitemaps, decode, locations } from '../lib/discover/sitemaps.js';
import { createClient } from '../lib/fetch/client.js';
import { fastRequest, startServer } from './helpers/server.js';

const urlset = (...urls) => `<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${urls.map((url) => `<url><loc>${url}</loc></url>`).join('')}</urlset>`;
const index = (...urls) => `<?xml version="1.0"?><sitemapindex>${urls.map((url) => `<sitemap><loc>${url}</loc></sitemap>`).join('')}</sitemapindex>`;
const xml = (body) => ({ headers: { 'content-type': 'application/xml' }, body });

describe('parseRobots', () => {
  it('collects sitemaps and the wildcard Crawl-delay', () => {
    const robots = 'User-agent: *\nDisallow: /typo3/\nCrawl-delay: 2 # seconds\n\nSitemap: https://a.org/de/sitemap.xml\nsitemap: /en/sitemap.xml\n';
    assert.deepEqual(parseRobots(robots, 'ps14-site-audit'), {
      sitemaps: ['https://a.org/de/sitemap.xml', '/en/sitemap.xml'],
      crawlDelay: 2,
    });
  });

  it('prefers a record naming our agent and keeps records apart', () => {
    const robots = [
      'User-agent: Googlebot',
      'Crawl-delay: 9',
      'User-agent: *',
      'Crawl-delay: 1,5',
      '',
      'User-agent: other',
      'User-agent: ps14-site-audit',
      'Crawl-delay: 0.5',
    ].join('\r\n');
    assert.equal(parseRobots(robots, 'ps14-site-audit/0.1.0').crawlDelay, 0.5);
    assert.equal(parseRobots(robots, 'something').crawlDelay, 1.5);
    assert.equal(parseRobots('', 'x').crawlDelay, null);
  });
});

describe('sitemaps', () => {
  let server;
  before(async () => {
    server = await startServer();
  });
  after(() => server.close());

  it('locations resolves CDATA and entities', () => {
    const text = '<urlset><url><loc> https://a.org/?a=1&amp;b=2 </loc></url><url><loc><![CDATA[https://a.org/x]]></loc></url></urlset>';
    assert.deepEqual(locations(text), ['https://a.org/?a=1&b=2', 'https://a.org/x']);
  });

  it('decode unpacks gzip', () => {
    assert.equal(decode(gzipSync(Buffer.from('<urlset/>'))), '<urlset/>');
    assert.equal(decode(Buffer.from('<urlset/>')), '<urlset/>');
  });

  it('follows sitemap indexes, moves foreign sitemaps onto the own origin and reports errors', async () => {
    server.routes = {
      '/de/sitemap.xml': xml(index(`${server.origin}/de/pages.xml`, `${server.origin}/de/missing.xml`, `${server.origin}/de/pages.xml`)),
      '/de/pages.xml': xml(urlset(`${server.origin}/de/`, `${server.origin}/de/a/`)),
      '/en/sitemap.xml.gz': { headers: { 'content-type': 'application/gzip' }, body: gzipSync(urlset(`${server.origin}/en/`)) },
      '/broken.xml': xml('<html></html>'),
    };
    const messages = [];
    const client = createClient({ origin: server.origin, request: fastRequest({ retries: 0 }) });
    const result = await collectSitemaps(
      client,
      server.url,
      ['https://www.live.example/de/sitemap.xml', '/en/sitemap.xml.gz', '/broken.xml'],
      (message) => messages.push(message),
    );
    assert.deepEqual(result.urls.sort(), [`${server.origin}/de/`, `${server.origin}/de/a/`, `${server.origin}/en/`]);
    assert.deepEqual(result.errors, [`${server.origin}/broken.xml: no <urlset> or <sitemapindex>`, `${server.origin}/de/missing.xml: HTTP 404`]);
    assert.equal(result.sitemaps.length, 5);
    assert.match(messages[0], /live\.example.* is on another host, using http:\/\/127\.0\.0\.1:\d+\/de\/sitemap\.xml/);
    assert.ok(server.requests.every((request) => !request.path.includes('live.example')));
  });

  it('falls back to /sitemap.xml below the base', async () => {
    server.routes = { '/shop/sitemap.xml': xml(urlset(`${server.origin}/shop/`)) };
    const client = createClient({ origin: server.origin, request: fastRequest() });
    const result = await collectSitemaps(client, `${server.origin}/shop/`, []);
    assert.deepEqual(result.urls, [`${server.origin}/shop/`]);
  });
});

describe('readUrlLists', () => {
  const dir = mkdtempSync(join(tmpdir(), 'site-audit-lists-'));
  after(() => rmSync(dir, { recursive: true, force: true }));

  it('reads plain and CSV lists and skips comments', () => {
    writeFileSync(join(dir, 'a.txt'), '# comment\nhttps://a.org/x\n\n  https://a.org/y  \nnot a url\n');
    writeFileSync(join(dir, 'b.csv'), 'reference,test\n"https://a.org/r";https://b.org/t\n');
    assert.deepEqual(readUrlLists([join(dir, 'a.txt'), join(dir, 'b.csv')]), [
      'https://a.org/x',
      'https://a.org/y',
      'https://a.org/r',
      'https://b.org/t',
    ]);
  });
});
