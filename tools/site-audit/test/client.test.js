import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, afterEach, before, describe, it } from 'node:test';
import { basicAuth } from '../lib/env.js';
import { CrawlAbortedError, createClient, retryAfter } from '../lib/fetch/client.js';
import { Gate } from '../lib/fetch/gate.js';
import { fastRequest, html, startServer } from './helpers/server.js';

describe('client', () => {
  let server;
  before(async () => {
    server = await startServer();
  });
  afterEach(() => {
    server.requests.length = 0;
  });
  after(() => server.close());

  const client = (request = {}, options = {}) => createClient({ origin: server.origin, request: fastRequest(request), ...options });

  it('records the redirect chain and reads HTML bodies only', async () => {
    server.routes = {
      '/old': { status: 301, headers: { location: '/middle' } },
      '/middle': { status: 302, headers: { location: `${server.origin}/new` } },
      '/new': { headers: { 'x-robots-tag': 'noindex', link: '<https://a.org/new>; rel="canonical"' }, body: html('<title>New</title>') },
      '/file.pdf': { headers: { 'content-type': 'application/pdf' }, body: '%PDF' },
    };
    const result = await client().get(`${server.origin}/old`);
    assert.equal(result.status, 301);
    assert.deepEqual(result.redirects, [
      { status: 301, location: `${server.origin}/middle` },
      { status: 302, location: `${server.origin}/new` },
    ]);
    assert.equal(result.finalUrl, `${server.origin}/new`);
    assert.equal(result.finalStatus, 200);
    assert.equal(result.headers['x-robots-tag'], 'noindex');
    assert.match(result.headers.link, /canonical/);
    assert.match(result.body, /<title>New<\/title>/);
    assert.equal(result.error, null);

    const file = await client().get(`${server.origin}/file.pdf`);
    assert.equal(file.finalStatus, 200);
    assert.equal(file.body, null);
  });

  it('does not follow redirects to another host and detects loops', async () => {
    server.routes = {
      '/away': { status: 301, headers: { location: 'https://www.live.example/x' } },
      '/loop-a': { status: 302, headers: { location: '/loop-b' } },
      '/loop-b': { status: 302, headers: { location: '/loop-a' } },
    };
    const away = await client().get(`${server.origin}/away`);
    assert.equal(away.finalUrl, 'https://www.live.example/x');
    assert.equal(away.finalStatus, null);
    assert.equal(away.error, null);
    assert.equal(server.requests.length, 1);

    const loop = await client().get(`${server.origin}/loop-a`);
    assert.equal(loop.error, 'redirect loop');

    const outside = await client().get('https://www.live.example/');
    assert.match(outside.error, /^outside /);
  });

  it('retries server errors and network failures', async () => {
    let calls = 0;
    server.routes = { '/flaky': () => (++calls === 1 ? { status: 500 } : { body: html() }) };
    const result = await client({ retries: 1 }).get(`${server.origin}/flaky`);
    assert.equal(result.finalStatus, 200);
    assert.equal(calls, 2);

    const closed = await startServer();
    await closed.close();
    const unreachable = await createClient({ origin: closed.origin, request: fastRequest({ retries: 0 }) }).get(closed.url);
    assert.equal(unreachable.error, 'ECONNREFUSED');
    assert.equal(unreachable.status, null);
  });

  it('runs into the timeout', async () => {
    server.routes = { '/slow': { hang: true } };
    const result = await client({ timeout: 200, retries: 0 }).get(`${server.origin}/slow`);
    assert.equal(result.error, 'timeout');
  });

  it('waits as long as Retry-After says', async () => {
    let calls = 0;
    server.routes = { '/busy': () => (++calls === 1 ? { status: 429, headers: { 'retry-after': '1' } } : { body: html() }) };
    const messages = [];
    const started = Date.now();
    const result = await client({}, { log: (message) => messages.push(message) }).get(`${server.origin}/busy`);
    assert.equal(result.finalStatus, 200);
    assert.ok(Date.now() - started >= 950, 'waited about one second');
    assert.match(messages[0], /HTTP 429, pausing 1 s/);
  });

  it('aborts when the server asks for too long a pause', async () => {
    server.routes = { '/later': { status: 503, headers: { 'retry-after': '3600' } } };
    await assert.rejects(client().get(`${server.origin}/later`), CrawlAbortedError);
  });

  it('aborts after too many blocked requests in a row', async () => {
    server.routes = { '/ok': { body: html() }, '/forbidden': { status: 403 } };
    const blocked = client({ abortAfterBlocked: 3 });
    await blocked.get(`${server.origin}/forbidden`);
    await blocked.get(`${server.origin}/forbidden`);
    await blocked.get(`${server.origin}/ok`);
    await blocked.get(`${server.origin}/forbidden`);
    await blocked.get(`${server.origin}/forbidden`);
    await assert.rejects(blocked.get(`${server.origin}/forbidden`), /3 blocked or failed requests in a row/);

    const never = client({ abortAfterBlocked: 0 });
    for (let i = 0; i < 5; i++) {
      assert.equal((await never.get(`${server.origin}/forbidden`)).finalStatus, 403);
    }
  });

  it('keeps the interval between requests over parallel calls, Crawl-delay raises it', async () => {
    server.routes = { '/a': { body: html() } };
    const spaced = client({ delay: 100 });
    spaced.crawlDelay(0.2);
    await Promise.all([1, 2, 3].map(() => spaced.get(`${server.origin}/a`)));
    const times = server.requests.map((request) => request.time);
    assert.ok(times[1] - times[0] >= 190 && times[2] - times[1] >= 190, `gaps ${times[1] - times[0]} / ${times[2] - times[1]}`);
  });

  it('sends user agent and Basic Auth', async () => {
    server.routes = { '/secret': { body: html() } };
    await client({}, { auth: 'Basic dXNlcjpwYXNz' }).get(`${server.origin}/secret`);
    assert.equal(server.requests[0].headers.authorization, 'Basic dXNlcjpwYXNz');
    assert.equal(server.requests[0].headers['user-agent'], 'ps14-site-audit/test');
  });
});

describe('retryAfter', () => {
  it('reads seconds and HTTP dates', () => {
    assert.equal(retryAfter('5'), 5000);
    assert.equal(retryAfter(new Date(10_000).toUTCString(), 4_000), 6000);
    assert.equal(retryAfter(new Date(0).toUTCString(), 4_000), 0);
    assert.equal(retryAfter('soon'), null);
    assert.equal(retryAfter(null), null);
  });
});

describe('Gate', () => {
  it('reserves slots one interval apart and honours pauses', async () => {
    let now = 1000;
    const gate = new Gate(0, () => now);
    gate.slowDown(50);
    gate.slowDown(10);
    assert.equal(gate.interval, 50);
    await gate.pass();
    assert.equal(gate.next, 1050);
    now = 2000;
    gate.pauseUntil(1500);
    await gate.pass();
    assert.equal(gate.next, 2050);
  });
});

describe('basicAuth', () => {
  const root = mkdtempSync(join(tmpdir(), 'site-audit-env-'));
  after(() => rmSync(root, { recursive: true, force: true }));

  it('reads the environment first, then only its own keys from .env', () => {
    assert.equal(basicAuth('test', root, {}), null);
    writeFileSync(join(root, '.env'), 'TYPO3_DB_PASSWORD=secret\nSITE_AUDIT_AUTH_TEST="user:pa:ss"\n');
    assert.equal(basicAuth('test', root, {}), `Basic ${Buffer.from('user:pa:ss').toString('base64')}`);
    assert.equal(basicAuth('reference', root, {}), null);
    assert.equal(basicAuth('test', root, { SITE_AUDIT_AUTH_TEST: 'env:pw' }), `Basic ${Buffer.from('env:pw').toString('base64')}`);
    assert.throws(() => basicAuth('test', root, { SITE_AUDIT_AUTH_TEST: 'nocolon' }), /SITE_AUDIT_AUTH_TEST: "user:password" expected/);
  });
});
