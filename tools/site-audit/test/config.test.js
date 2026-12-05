import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, describe, it } from 'node:test';
import { ConfigError, DEFAULT_NORMALIZE, loadConfig, parseConfig, selectSite } from '../lib/config.js';

const root = mkdtempSync(join(tmpdir(), 'site-audit-config-'));
after(() => rmSync(root, { recursive: true, force: true }));

const minimal = () => ({
  sites: [{ id: 'main', reference: 'https://www.example.org', test: 'https://example.ddev.site/de' }],
});

const problemsOf = (raw) => {
  try {
    parseConfig(raw, { root });
  } catch (error) {
    assert.ok(error instanceof ConfigError);
    return error.problems;
  }
  assert.fail('ConfigError expected');
};

describe('parseConfig', () => {
  it('fills in the defaults and normalises base URLs', () => {
    const config = parseConfig(minimal(), { root });
    assert.deepEqual(config.sites, [
      { id: 'main', reference: 'https://www.example.org/', test: 'https://example.ddev.site/de/' },
    ]);
    assert.equal(config.sitemaps, true);
    assert.deepEqual(config.follow, { enabled: false, maxPages: 5000 });
    assert.equal(config.request.concurrency, 2);
    assert.match(config.request.userAgent, /^ps14-site-audit\//);
    assert.equal(config.output, join(root, 'var/site-audit'));
    assert.equal(config.fields, null);
  });

  it('puts the default normalisations first and compiles all patterns', () => {
    const config = parseConfig(
      { ...minimal(), normalize: [{ pattern: 'a', why: 'test' }], ignore: ['^/typo3/'] },
      { root },
    );
    assert.equal(config.normalize.length, DEFAULT_NORMALIZE.length + 1);
    assert.ok(config.normalize.every((rule) => rule.pattern instanceof RegExp));
    assert.deepEqual(config.normalize.at(-1), { pattern: /a/g, replace: '', field: null, side: null, why: 'test' });
    assert.ok(config.ignore[0].test('/typo3/module'));
  });

  it('can switch off the default normalisations', () => {
    const config = parseConfig({ ...minimal(), normalizeDefaults: false }, { root });
    assert.deepEqual(config.normalize, []);
  });

  it('default normalisations remove processed-file hashes and cache busters', () => {
    const [processed, cacheBuster] = parseConfig(minimal(), { root }).normalize;
    assert.equal(
      'https://x.org/fileadmin/_processed_/a/b/csm_photo_0123456789.jpg'.replace(processed.pattern, processed.replace),
      'https://x.org/fileadmin/_processed_/csm_photo_#.jpg',
    );
    assert.equal(
      'https://x.org/fileadmin/_processed_/csm_photo_0123456789.jpg'.replace(processed.pattern, processed.replace),
      'https://x.org/fileadmin/_processed_/csm_photo_#.jpg',
      'processed files without sub folders (older TYPO3 versions)',
    );
    assert.equal('/_assets/main.css?1733300000'.replace(cacheBuster.pattern, cacheBuster.replace), '/_assets/main.css');
  });

  it('reports every problem at once', () => {
    const problems = problemsOf({
      sites: [
        { id: 'Main', reference: 'ftp://example.org', test: 'not a url' },
        { id: 'b', reference: 'https://b.org/?x=1', test: 'https://b.ddev.site', extra: true },
      ],
      unknown: 1,
      follow: { enabled: 'yes' },
      request: { concurrency: 0 },
      ignore: ['('],
      urlLists: ['missing.csv'],
    });
    const expected = [
      'unknown: unknown key',
      'sites[0].id: lower-case',
      'sites[0].reference: only http and https',
      'sites[0].test: "not a url" is not an absolute URL',
      'sites[1].extra: unknown key',
      'sites[1].reference: base URL must not contain a query',
      'follow.enabled: true or false',
      'request.concurrency: whole number >= 1',
      'ignore[0]: invalid regular expression',
      'urlLists[0]: missing.csv not found',
    ];
    for (const start of expected) {
      assert.ok(problems.some((problem) => problem.startsWith(start)), `missing problem "${start}" in:\n${problems.join('\n')}`);
    }
  });

  it('requires a reason for every normalisation', () => {
    const problems = problemsOf({ ...minimal(), normalize: [{ pattern: 'x', replace: 'y' }] });
    assert.deepEqual(problems, ['normalize[0].why: every rule needs a reason']);
  });

  it('rejects duplicate site ids and an empty site list', () => {
    const site = minimal().sites[0];
    assert.deepEqual(problemsOf({ sites: [site, site] }), ['sites[1].id: "main" is used twice']);
    assert.deepEqual(problemsOf({ sites: [] }), ['sites: at least one site {id, reference, test} required']);
  });

  it('has no place for credentials', () => {
    const problems = problemsOf({ ...minimal(), request: { headers: { authorization: 'Basic x' } } });
    assert.ok(problems[0].startsWith('request.headers: unknown key'));
  });
});

describe('loadConfig', () => {
  it('reads the file relative to the project root and resolves URL lists', () => {
    writeFileSync(join(root, 'urls.csv'), 'https://www.example.org/a/\n');
    writeFileSync(join(root, 'site-audit.json'), JSON.stringify({ ...minimal(), urlLists: ['urls.csv'] }));
    const config = loadConfig('site-audit.json', root);
    assert.deepEqual(config.urlLists, [join(root, 'urls.csv')]);
    assert.equal(config.file, 'site-audit.json');
  });

  it('reports a missing file and invalid JSON', () => {
    assert.throws(() => loadConfig('nope.json', root), /nope\.json:\n {2}- file not found/);
    writeFileSync(join(root, 'broken.json'), '{');
    assert.throws(() => loadConfig('broken.json', root), /invalid JSON/);
  });
});

describe('selectSite', () => {
  const config = parseConfig(
    { sites: [...minimal().sites, { id: 'shop', reference: 'https://shop.example.org', test: 'https://shop.ddev.site' }] },
    { root },
  );

  it('keeps all sites without --site and one site with it', () => {
    assert.equal(selectSite(config, undefined).sites.length, 2);
    assert.deepEqual(selectSite(config, 'shop').sites.map((site) => site.id), ['shop']);
  });

  it('rejects an unknown site', () => {
    assert.throws(() => selectSite(config, 'blog'), /unknown site "blog" \(configured: main, shop\)/);
  });
});
