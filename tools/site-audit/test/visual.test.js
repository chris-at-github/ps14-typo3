import assert from 'node:assert/strict';
import { existsSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, describe, it } from 'node:test';
import { PNG } from 'pngjs';
import { compareVisual, diffImages } from '../lib/analyse/visual.js';
import { parseConfig } from '../lib/config.js';
import { renderVisualHtml } from '../lib/report/visual-html.js';
import { renderVisualMarkdown } from '../lib/report/visual-markdown.js';

const root = mkdtempSync(join(tmpdir(), 'site-audit-visual-'));
const directory = join(root, 'visual');
after(() => rmSync(root, { recursive: true, force: true }));

const WHITE = [255, 255, 255];

/** White image with an optional coloured block {x, y, width, height, color}. */
function image(width, height, block = null) {
  const png = new PNG({ width, height });
  for (let y = 0; y < height; y++) {
    for (let x = 0; x < width; x++) {
      const inside = block && x >= block.x && x < block.x + block.width && y >= block.y && y < block.y + block.height;
      const [red, green, blue] = inside ? block.color : WHITE;
      const index = (width * y + x) * 4;
      png.data[index] = red;
      png.data[index + 1] = green;
      png.data[index + 2] = blue;
      png.data[index + 3] = 255;
    }
  }
  return png;
}

function save(file, png) {
  const path = join(directory, file);
  mkdirSync(join(path, '..'), { recursive: true });
  writeFileSync(path, PNG.sync.write(png));
  return file;
}

const shot = (side, key, png, extra = {}) => {
  const name = key.replace(/\W+/g, '_') || 'index';
  return {
    key,
    viewport: 'small',
    url: `https://${side}.example/${key.slice(1)}`,
    file: png ? save(`${side}/main/small/${name}.png`, png) : null,
    status: 200,
    width: png?.width ?? null,
    height: png?.height ?? null,
    truncated: false,
    error: null,
    ...extra,
  };
};

const config = parseConfig(
  {
    sites: [{ id: 'main', reference: 'https://reference.example/', test: 'https://test.example/' }],
    output: root,
    visual: { viewports: { small: { width: 400, height: 300 } }, maxDiffRatio: 0.01 },
  },
  { root },
);

const manifest = (side, shots, browser = 'Chromium 159') => ({
  tool: 'site-audit test',
  side,
  browser,
  createdAt: '2026-12-06T00:00:00.000Z',
  sites: { main: { base: `https://${side}.example/`, limited: false, shots: Object.fromEntries(shots.map((item) => [`${item.key} @${item.viewport}`, item])) } },
});

describe('diffImages', () => {
  it('counts differing pixels over the common height', () => {
    const result = diffImages(image(10, 10), image(10, 12, { x: 0, y: 0, width: 2, height: 5, color: [0, 0, 0] }), { threshold: 0.1 });
    assert.equal(result.diffPixels, 10);
    assert.equal(result.ratio, 0.1);
    assert.equal(result.diff.height, 10);
  });

  it('refuses images of different widths', () => {
    assert.throws(() => diffImages(image(10, 10), image(12, 10), { threshold: 0.1 }), /widths differ/);
  });
});

describe('compareVisual', () => {
  let report;

  before(() => {
    const base = image(100, 100);
    const reference = manifest('reference', [
      shot('reference', '/same/', base),
      shot('reference', '/tiny/', base),
      shot('reference', '/changed/', base),
      shot('reference', '/taller/', base),
      shot('reference', '/gone/', base),
      shot('reference', '/broken/', base),
      shot('reference', '/wide/', base),
      shot('reference', '/only-reference/', base),
    ]);
    const test = manifest(
      'test',
      [
        shot('test', '/same/', image(100, 100)),
        // 20 pixels = 0.2 %, below maxDiffRatio 1 %
        shot('test', '/tiny/', image(100, 100, { x: 0, y: 0, width: 4, height: 5, color: [0, 0, 0] })),
        // 400 pixels = 4 %
        shot('test', '/changed/', image(100, 100, { x: 10, y: 10, width: 20, height: 20, color: [0, 0, 255] })),
        shot('test', '/taller/', image(100, 150)),
        shot('test', '/gone/', image(100, 100), { status: 404 }),
        shot('test', '/broken/', null, { error: 'page.goto: Timeout 30000ms exceeded.' }),
        shot('test', '/wide/', image(120, 100)),
        shot('test', '/only-test/', image(100, 100)),
      ],
      'Chromium 160',
    );
    report = compareVisual(config, reference, test, directory);
  });

  const categoryOf = (key) => report.sites[0].shots.find((item) => item.key === key).category;

  it('sorts every shot into its category', () => {
    assert.equal(categoryOf('/same/'), 'matched');
    assert.equal(categoryOf('/tiny/'), 'matched');
    assert.equal(categoryOf('/changed/'), 'changed');
    assert.equal(categoryOf('/taller/'), 'height');
    assert.equal(categoryOf('/gone/'), 'status');
    assert.equal(categoryOf('/broken/'), 'error');
    assert.equal(categoryOf('/wide/'), 'error');
    assert.equal(categoryOf('/only-reference/'), 'unpaired');
    assert.equal(categoryOf('/only-test/'), 'unpaired');
    assert.deepEqual(report.summary, { error: 2, status: 1, height: 1, changed: 1, unpaired: 2, matched: 2 });
    assert.equal(report.open, 5);
    assert.equal(report.browsersDiffer, true);
  });

  it('writes diff images of differences only and orders by severity', () => {
    const changed = report.sites[0].shots.find((item) => item.key === '/changed/');
    assert.equal(changed.ratio, 0.04);
    assert.equal(changed.files.diff, 'diff/main/small/_changed_.png');
    assert.ok(existsSync(join(directory, changed.files.diff)));
    assert.equal(report.sites[0].shots.find((item) => item.key === '/tiny/').files.diff, null);
    assert.equal(report.sites[0].shots.find((item) => item.key === '/broken/').error, 'test: page.goto: Timeout 30000ms exceeded.');
    assert.deepEqual(
      report.sites[0].shots.map((item) => item.category),
      ['error', 'error', 'status', 'height', 'changed', 'unpaired', 'unpaired', 'matched', 'matched'],
    );
  });

  it('renders Markdown and HTML reports', () => {
    const markdown = renderVisualMarkdown(report);
    assert.match(markdown, /Open differences: \*\*5\*\*/);
    assert.match(markdown, /browser versions differ/);
    assert.match(markdown, /### Pixels differ \(1\)\n\n- `\/changed\/` @small — 4\.00 % \[reference\]\(reference\/main\/small\/_changed_\.png\) \[test\]\(test\/main\/small\/_changed_\.png\) \[diff\]\(diff\/main\/small\/_changed_\.png\)/);
    assert.match(markdown, /`\/taller\/` @small — 0\.00 %, height 100 → 150 px/);

    const html = renderVisualHtml(report);
    assert.match(html, /^<!DOCTYPE html>/);
    assert.match(html, /"key":"\/changed\/"/);
  });

  it('never lets page values break out of the HTML', () => {
    const hostile = structuredClone(report);
    hostile.sites[0].shots[0].key = '/</script><script>alert(1)</script>';
    hostile.sites.push({ id: 'x', error: '<img src=x onerror=alert(1)>', summary: report.summary, shots: [] });
    const html = renderVisualHtml(hostile);
    assert.equal(html.includes('</script><script>alert(1)'), false);
    assert.equal(html.includes('<img src=x'), false);
    assert.match(html, /\\u003c\/script>/);
  });
});
