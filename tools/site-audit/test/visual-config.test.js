import assert from 'node:assert/strict';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, describe, it } from 'node:test';
import { ConfigError, parseConfig } from '../lib/config.js';
import { writeJson } from '../lib/snapshot.js';
import { plannedPages, slug } from '../lib/shoot.js';

const root = mkdtempSync(join(tmpdir(), 'site-audit-visual-config-'));
after(() => rmSync(root, { recursive: true, force: true }));

const withVisual = (visual) => ({
  sites: [{ id: 'main', reference: 'https://www.example.org/', test: 'https://example.ddev.site/' }],
  output: 'out',
  visual,
});

const problemsOf = (visual) => {
  try {
    parseConfig(withVisual(visual), { root });
  } catch (error) {
    assert.ok(error instanceof ConfigError);
    return error.problems;
  }
  assert.fail('ConfigError expected');
};

describe('visual configuration', () => {
  it('is null without a section "visual"', () => {
    const raw = withVisual(undefined);
    delete raw.visual;
    assert.equal(parseConfig(raw, { root }).visual, null);
  });

  it('fills in the defaults', () => {
    const { visual } = parseConfig(withVisual({ pages: ['/de/'] }), { root });
    assert.deepEqual(Object.keys(visual.viewports), ['mobile', 'tablet', 'desktop']);
    assert.deepEqual(visual.viewports.desktop, { width: 1440, height: 900 });
    assert.equal(visual.maxHeight, 20000);
    assert.equal(visual.maxDiffRatio, 0.001);
    assert.deepEqual(visual.hide, [
      { reference: 'video', test: 'video' },
      { reference: 'iframe', test: 'iframe' },
    ]);
    assert.deepEqual(visual.mask, []);
    assert.deepEqual(visual.pages, [{ path: '/de/', viewports: null, hide: [], mask: [], scenarios: [] }]);
    assert.deepEqual(visual.scenarios, {});
  });

  it('takes selectors per side and leaves out the default hidden elements on request', () => {
    const { visual } = parseConfig(
      withVisual({
        hideDefaults: false,
        mask: ['.date'],
        hide: [{ reference: '.cookie-old', test: '.cookie-new' }],
        pages: [{ path: '/de/', viewports: ['desktop'], mask: [{ reference: '.a', test: '.b' }] }],
      }),
      { root },
    );
    assert.deepEqual(visual.mask, [{ reference: '.date', test: '.date' }]);
    assert.deepEqual(visual.hide, [{ reference: '.cookie-old', test: '.cookie-new' }]);
    assert.deepEqual(visual.pages[0].viewports, ['desktop']);
    assert.deepEqual(visual.pages[0].mask, [{ reference: '.a', test: '.b' }]);
  });

  it('reports every problem', () => {
    const problems = problemsOf({
      viewports: { Wide: { width: 100, height: 900 } },
      maxDiffRatio: 2,
      concurrency: 0,
      hide: ['', { reference: '.a' }],
      cookies: [{ name: 'consent' }],
      pages: ['de/', { path: '/x/', viewports: ['mobile'], zoom: 2 }, '/x/'],
      extra: true,
    });
    assert.deepEqual(problems, [
      'visual.extra: unknown key (allowed: viewports, maxHeight, threshold, maxDiffRatio, concurrency, timeout, settle, cookies, hide, mask, hideDefaults, scenarios, pages)',
      'visual.concurrency: whole number >= 1 expected',
      'visual.maxDiffRatio: number between 0 and 1 expected',
      'visual.viewports.Wide: name of lower-case letters, digits and dashes expected',
      'visual.viewports.Wide: width and height in px (>= 200) expected',
      'visual.hide[0]: CSS selector or {reference, test} expected',
      'visual.hide[1]: CSS selector or {reference, test} expected',
      'visual.cookies[0]: name and value (strings) expected',
      'visual.pages[0].path: path below the base URL with a leading slash expected (e.g. "/de/")',
      'visual.pages[1].zoom: unknown key (allowed: path, viewports, hide, mask, scenarios)',
      'visual.pages[1].viewports: unknown viewport "mobile" (configured: Wide)',
      'visual.pages[2].path: "/x/" is listed twice',
    ]);
  });
});

describe('scenarios', () => {
  const config = parseConfig(
    withVisual({
      viewports: { small: { width: 400, height: 300 }, wide: { width: 1200, height: 800 } },
      scenarios: {
        'menu-open': {
          viewports: ['small'],
          steps: [{ click: { reference: '.navbar-toggler', test: '.menu-toggle' } }, { wait: 300 }],
          target: 'viewport',
        },
        'accordion-open': { steps: [{ click: '.accordion__button' }, { press: 'Tab' }], target: '.accordion' },
        hover: { steps: [{ hover: 'nav a' }, { waitFor: '.dropdown' }, { scroll: 'footer' }] },
      },
      pages: [{ path: '/a/', scenarios: ['menu-open', 'accordion-open'] }, { path: '/b/', viewports: ['wide'], scenarios: ['menu-open'] }],
    }),
    { root },
  );

  it('parses steps, targets and selectors per side', () => {
    const { scenarios } = config.visual;
    assert.deepEqual(scenarios['menu-open'], {
      name: 'menu-open',
      viewports: ['small'],
      steps: [
        { action: 'click', selector: { reference: '.navbar-toggler', test: '.menu-toggle' } },
        { action: 'wait', ms: 300 },
      ],
      target: { reference: 'viewport', test: 'viewport' },
    });
    assert.deepEqual(scenarios['accordion-open'].target, { reference: '.accordion', test: '.accordion' });
    assert.deepEqual(scenarios['accordion-open'].steps[1], { action: 'press', key: 'Tab' });
    assert.deepEqual(scenarios.hover.target, { reference: 'page', test: 'page' });
    assert.deepEqual(config.visual.pages[0].scenarios, ['menu-open', 'accordion-open']);
  });

  it('plans scenarios in the viewports of the page that they allow', () => {
    const [a, b] = plannedPages(config, 'main');
    assert.deepEqual(
      a.scenarios.map((scenario) => [scenario.name, scenario.viewports]),
      [
        ['menu-open', ['small']],
        ['accordion-open', ['small', 'wide']],
      ],
    );
    assert.deepEqual(b.scenarios[0].viewports, []);
    assert.deepEqual(plannedPages(config, 'main', { viewport: 'wide' })[0].scenarios[1].viewports, ['wide']);
  });

  it('reports wrong scenarios', () => {
    assert.deepEqual(
      problemsOf({
        scenarios: {
          Bad: { steps: [] },
          broken: { steps: [{ tap: '.x' }, { click: '.a', wait: 1 }, { wait: -1 }, { press: '' }, { click: { reference: '.a' } }], target: '', zoom: 1 },
        },
        pages: [{ path: '/a/', scenarios: ['missing'] }],
      }),
      [
        'visual.scenarios.Bad: name of lower-case letters, digits and dashes expected',
        'visual.scenarios.Bad.steps: list of steps expected',
        'visual.scenarios.broken.zoom: unknown key (allowed: viewports, steps, target)',
        'visual.scenarios.broken.steps[0].tap: unknown action (allowed: click, hover, waitFor, scroll, press, wait)',
        'visual.scenarios.broken.steps[1]: object with one action expected (click, hover, waitFor, scroll, press, wait)',
        'visual.scenarios.broken.steps[2].wait: milliseconds (whole number >= 0) expected',
        'visual.scenarios.broken.steps[3].press: key name expected (e.g. "Escape")',
        'visual.scenarios.broken.steps[4].click: CSS selector or {reference, test} expected',
        'visual.scenarios.broken.target: CSS selector or {reference, test} expected',
        'visual.pages[0].scenarios: unknown scenario "missing"',
      ],
    );
  });
});

describe('plannedPages', () => {
  const config = parseConfig(
    withVisual({
      viewports: { small: { width: 400, height: 300 }, wide: { width: 1200, height: 800 } },
      hideDefaults: false,
      hide: ['.banner'],
      pages: ['/a/', { path: '/b/', viewports: ['wide'], mask: ['.date'] }],
    }),
    { root },
  );

  it('plans the configured pages with their viewports and selectors', () => {
    assert.deepEqual(plannedPages(config, 'main'), [
      { key: '/a/', viewports: ['small', 'wide'], hide: [{ reference: '.banner', test: '.banner' }], mask: [], scenarios: [] },
      { key: '/b/', viewports: ['wide'], hide: [{ reference: '.banner', test: '.banner' }], mask: [{ reference: '.date', test: '.date' }], scenarios: [] },
    ]);
  });

  it('filters by page, viewport and limit', () => {
    assert.deepEqual(
      plannedPages(config, 'main', { viewport: 'small' }).map((page) => [page.key, page.viewports]),
      [
        ['/a/', ['small']],
        ['/b/', []],
      ],
    );
    assert.deepEqual(plannedPages(config, 'main', { page: '/new/' })[0].key, '/new/');
    assert.deepEqual(plannedPages(config, 'main', { page: '/b/' })[0].mask, [{ reference: '.date', test: '.date' }]);
    assert.equal(plannedPages(config, 'main', { limit: 1 }).length, 1);
  });

  it('takes every HTML page of the reference snapshot with --all', () => {
    writeJson(join(root, 'out', 'reference.json'), {
      sites: {
        main: {
          pages: {
            '/a/': { status: 200, redirects: [], contentType: 'text/html; charset=utf-8' },
            '/old/': { status: 301, redirects: [{ status: 301 }], contentType: 'text/html' },
            '/gone/': { status: 404, redirects: [], contentType: 'text/html' },
            '/file.pdf': { status: 200, redirects: [], contentType: 'application/pdf' },
            '/c/': { status: 200, redirects: [], contentType: 'text/html' },
          },
        },
      },
    });
    assert.deepEqual(
      plannedPages(config, 'main', { all: true }).map((page) => page.key),
      ['/a/', '/c/'],
    );
  });
});

describe('slug', () => {
  it('builds distinct, readable file names', () => {
    assert.match(slug('/'), /^index-[0-9a-f]{8}$/);
    assert.match(slug('/de/produkte/?p=2'), /^de_produkte_p_2-[0-9a-f]{8}$/);
    assert.notEqual(slug('/a/b/'), slug('/a_b/'));
  });
});
