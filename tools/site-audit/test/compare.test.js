import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { compare, createNormaliser } from '../lib/analyse/compare.js';
import { parseConfig } from '../lib/config.js';
import { renderMarkdown } from '../lib/report/markdown.js';

const config = parseConfig(
  {
    sites: [
      { id: 'main', reference: 'https://www.a.org/', test: 'https://a.ddev.site/' },
      { id: 'shop', reference: 'https://shop.a.org/', test: 'https://shop.ddev.site/' },
    ],
    normalize: [
      { field: 'robots', side: 'test', pattern: '^noindex,nofollow$', replace: 'index,follow', why: 'local system' },
      { field: 'title', pattern: ' \\| KIST$', replace: '', why: 'suffix changed on purpose' },
    ],
  },
  { root: '/project' },
);

const page = (url, fields, extra = {}) => ({ url, status: 200, redirects: [], finalUrl: url, finalStatus: 200, error: null, fields, ...extra });

describe('createNormaliser', () => {
  const { value, redirect } = createNormaliser(config);

  it('maps URLs of all sites, relative URLs included', () => {
    assert.equal(value('canonical', 'https://www.a.org/de/', null, 'reference'), '{main}/de/');
    assert.equal(value('canonical', '/de/', 'https://a.ddev.site/x/', 'test'), '{main}/de/');
    assert.equal(value('ogUrl', 'https://shop.ddev.site/item', null, 'test'), '{shop}/item');
    assert.equal(value('ogImage', 'https://cdn.example/a.jpg', null, 'test'), 'https://cdn.example/a.jpg');
    assert.deepEqual(value('hreflang', ['de https://www.a.org/de/', 'x-default https://www.a.org/'], null, 'reference'), [
      'de {main}/de/',
      'x-default {main}/',
    ]);
  });

  it('applies rules by field and side, the default rules everywhere', () => {
    assert.equal(value('robots', 'noindex,nofollow', null, 'test'), 'index,follow');
    assert.equal(value('robots', 'noindex,nofollow', null, 'reference'), 'noindex,nofollow');
    assert.equal(value('title', 'Home | KIST', null, 'reference'), 'Home');
    assert.equal(
      value('ogImage', 'https://a.ddev.site/fileadmin/_processed_/1/2/csm_x_abcdef0123.jpg', null, 'test'),
      '{main}/fileadmin/_processed_/1/2/csm_x_#.jpg',
    );
  });

  it('treats empty values like missing ones', () => {
    assert.equal(value('description', '', null, 'test'), null);
    assert.equal(value('h1', [], null, 'test'), null);
    assert.equal(value('title', ' | KIST', null, 'test'), null, 'empty after the rules');
  });

  it('describes redirects by first status and mapped target', () => {
    assert.equal(redirect(page('https://www.a.org/a', null), 'reference'), null);
    const moved = page('https://a.ddev.site/a', null, { status: 301, redirects: [{ status: 301, location: 'https://a.ddev.site/b' }], finalUrl: 'https://a.ddev.site/b' });
    assert.equal(redirect(moved, 'test'), '301 -> {main}/b');
  });
});

describe('compare', () => {
  const snapshot = (side, pages) => ({ createdAt: '2026-12-05T00:00:00Z', tool: 'site-audit test', sites: { main: { base: config.sites[0][side], pages, ignored: [] } } });

  it('flags errors, keeps sites without snapshot apart and renders the report', () => {
    const report = compare(
      config,
      snapshot('reference', {
        '/': page('https://www.a.org/', { title: 'Home | KIST', robots: 'index,follow' }),
        '/timeout/': page('https://www.a.org/timeout/', { title: 'T' }),
      }),
      snapshot('test', {
        '/': page('https://a.ddev.site/', { title: 'Home', robots: 'noindex,nofollow' }),
        '/timeout/': page('https://a.ddev.site/timeout/', null, { status: null, finalStatus: null, error: 'timeout' }),
      }),
    );
    const [main, shop] = report.sites;
    assert.equal(main.pages[0].category, 'matched');
    assert.equal(main.pages[1].category, 'missing');
    assert.deepEqual(main.pages[1].diffs, [{ field: 'status', reference: 200, test: 'error: timeout' }]);
    assert.equal(shop.error, 'no reference snapshot of this site');
    assert.equal(report.open, 1);
    assert.equal(report.fieldsCompared, 1);

    const markdown = renderMarkdown(report);
    assert.match(markdown, /Open differences: \*\*1\*\*/);
    assert.match(markdown, /## Site shop\n\nError: no reference snapshot of this site/);
    assert.match(markdown, /\| \*\*all\*\* \|/);
  });

  it('rejects unknown fields', () => {
    assert.throws(() => compare({ ...config, fields: ['title', 'colour'] }, snapshot('reference', {}), snapshot('test', {})), /unknown field\(s\) colour/);
  });
});
