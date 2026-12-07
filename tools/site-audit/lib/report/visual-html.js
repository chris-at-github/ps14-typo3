import { VISUAL_CATEGORIES, VISUAL_OPEN_CATEGORIES } from '../analyse/visual.js';
import { VISUAL_LABELS } from './visual-markdown.js';

// One self-contained file (inline CSS and JS). The images stay files next to it and are linked relatively; all values
// of the pages are inserted as text by the script, never as HTML.

const STYLE = `
:root { color-scheme: light; --line: #d0d4da; --muted: #5b6470; --error: #b00020; --warn: #9a5b00; --ok: #1b7a3a; }
* { box-sizing: border-box; }
body { margin: 0; font: 14px/1.45 system-ui, sans-serif; color: #1d232b; background: #f4f5f7; }
header { position: sticky; top: 0; z-index: 2; padding: 12px 20px; background: #fff; border-bottom: 1px solid var(--line); }
h1 { margin: 0 0 4px; font-size: 18px; }
.meta { color: var(--muted); font-size: 13px; }
.warning { color: var(--error); font-weight: 600; }
.filters { display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; margin-top: 10px; }
.filters label { white-space: nowrap; }
.filters input[type=search] { width: 260px; padding: 4px 8px; }
main { padding: 16px 20px 40px; }
.count { margin: 0 0 12px; color: var(--muted); }
.shot { margin: 0 0 16px; background: #fff; border: 1px solid var(--line); border-radius: 6px; }
.shot__head { display: flex; flex-wrap: wrap; gap: 4px 12px; align-items: baseline; padding: 8px 12px; border-bottom: 1px solid var(--line); }
.shot__path { font-weight: 600; word-break: break-all; }
.badge { padding: 1px 8px; border-radius: 10px; font-size: 12px; background: #e8ebef; }
.badge--error, .badge--status { background: #fde7ea; color: var(--error); }
.badge--height, .badge--changed { background: #fff1db; color: var(--warn); }
.badge--matched { background: #e3f4e8; color: var(--ok); }
.shot__info { color: var(--muted); }
.shot__images { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; padding: 8px 12px 12px; }
.shot__images--diff { grid-template-columns: minmax(0, 1fr); }
.shot__images--diff figure:not(.figure--diff) { display: none; }
figure { margin: 0; min-width: 0; }
figcaption { margin-bottom: 4px; color: var(--muted); font-size: 12px; }
figure a { display: block; max-height: 640px; overflow: auto; border: 1px solid var(--line); background: repeating-conic-gradient(#eee 0 25%, #fff 0 50%) 0 0 / 16px 16px; }
figure img { display: block; width: 100%; height: auto; }
.empty { padding: 24px; color: var(--muted); text-align: center; }
`;

const SCRIPT = `
const data = JSON.parse(document.getElementById('data').textContent);
const labels = data.labels;
const state = { categories: new Set(data.open), viewport: '', site: '', search: '', diffOnly: false };
const list = document.getElementById('list');
const count = document.getElementById('count');

function element(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text;
  return node;
}

function percent(ratio) {
  if (ratio === null) return '–';
  return (ratio * 100).toFixed(ratio < 0.001 && ratio > 0 ? 3 : 2) + ' %';
}

function figure(label, file, modifier) {
  const item = element('figure', modifier ? 'figure--' + modifier : '');
  item.append(element('figcaption', '', label));
  if (file) {
    const link = element('a');
    link.href = encodeURI(file);
    link.target = '_blank';
    link.rel = 'noopener';
    const image = element('img');
    image.loading = 'lazy';
    image.alt = label;
    image.src = encodeURI(file);
    link.append(image);
    item.append(link);
  } else {
    item.append(element('div', 'empty', 'no image'));
  }
  return item;
}

function shotNode(site, shot) {
  const node = element('article', 'shot');
  const head = element('div', 'shot__head');
  head.append(element('span', 'shot__path', shot.key));
  head.append(element('span', 'badge', '@' + shot.viewport));
  if (shot.scenario) head.append(element('span', 'badge', '#' + shot.scenario));
  head.append(element('span', 'badge badge--' + shot.category, labels[shot.category]));
  if (data.sites.length > 1) head.append(element('span', 'badge', site));
  const info = [];
  if (shot.ratio !== null) info.push(percent(shot.ratio) + ' of the pixels differ');
  if (shot.status.reference !== shot.status.test) info.push('status ' + shot.status.reference + ' → ' + shot.status.test);
  if (shot.heights.reference !== shot.heights.test) info.push('height ' + shot.heights.reference + ' → ' + shot.heights.test + ' px');
  if (shot.truncated) info.push('cut off at maxHeight');
  if (shot.error) info.push(shot.error);
  head.append(element('span', 'shot__info', info.join(' · ')));
  for (const side of ['reference', 'test']) {
    if (shot.urls[side]) {
      const link = element('a', '', side);
      link.href = shot.urls[side];
      link.target = '_blank';
      link.rel = 'noopener';
      head.append(link);
    }
  }
  const images = element('div', 'shot__images' + (state.diffOnly ? ' shot__images--diff' : ''));
  images.append(figure('Reference', shot.files.reference), figure('Test', shot.files.test), figure('Diff', shot.files.diff, 'diff'));
  node.append(head, images);
  return node;
}

function render() {
  const search = state.search.toLowerCase();
  const shown = [];
  for (const site of data.sites) {
    if (state.site && site.id !== state.site) continue;
    for (const shot of site.shots) {
      if (!state.categories.has(shot.category)) continue;
      if (state.viewport && shot.viewport !== state.viewport) continue;
      if (search && !shot.key.toLowerCase().includes(search)) continue;
      shown.push([site.id, shot]);
    }
  }
  list.replaceChildren(...shown.map(([site, shot]) => shotNode(site, shot)));
  if (!shown.length) list.append(element('div', 'empty', 'No shots match the filters.'));
  count.textContent = shown.length + ' shots shown';
}

const categories = document.getElementById('categories');
for (const category of data.categories) {
  const label = element('label');
  const box = element('input');
  box.type = 'checkbox';
  box.checked = state.categories.has(category);
  box.addEventListener('change', () => {
    box.checked ? state.categories.add(category) : state.categories.delete(category);
    render();
  });
  label.append(box, ' ' + labels[category] + ' (' + data.summary[category] + ')');
  categories.append(label);
}

function options(select, values) {
  for (const value of values) select.append(new Option(value, value));
}
const viewports = [...new Set(data.sites.flatMap((site) => site.shots.map((shot) => shot.viewport)))].sort();
options(document.getElementById('viewport'), viewports);
options(document.getElementById('site'), data.sites.map((site) => site.id));
if (data.sites.length < 2) document.getElementById('site-filter').hidden = true;

document.getElementById('viewport').addEventListener('change', (event) => { state.viewport = event.target.value; render(); });
document.getElementById('site').addEventListener('change', (event) => { state.site = event.target.value; render(); });
document.getElementById('search').addEventListener('input', (event) => { state.search = event.target.value; render(); });
document.getElementById('diff-only').addEventListener('change', (event) => { state.diffOnly = event.target.checked; render(); });
render();
`;

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);

// JSON inside <script>: "<" escaped, so no value can close the element
const embedJson = (value) => JSON.stringify(value).replace(/</g, '\\u003c');

/**
 * HTML report of the visual comparison: filter by category, viewport, site and path; reference, test and diff side by
 * side. Written into the visual directory, image paths are relative to it.
 */
export function renderVisualHtml(report) {
  const data = {
    labels: VISUAL_LABELS,
    categories: VISUAL_CATEGORIES,
    open: VISUAL_OPEN_CATEGORIES,
    summary: report.summary,
    sites: report.sites.map((site) => ({ id: site.id, shots: site.shots })),
  };
  const meta = [
    `Created ${report.createdAt}`,
    `reference ${report.reference.createdAt} (${report.reference.browser})`,
    `test ${report.test.createdAt} (${report.test.browser})`,
    `tolerance ${(report.tolerance.maxDiffRatio * 100).toFixed(2)} % of the pixels`,
    `open differences: ${report.open}`,
  ];
  const errors = report.sites.filter((site) => site.error).map((site) => `Site ${site.id}: ${site.error}`);
  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>site-audit visual report</title>
<style>${STYLE}</style>
</head>
<body>
<header>
<h1>site-audit visual report</h1>
<div class="meta">${meta.map(escapeHtml).join(' · ')}</div>
${report.browsersDiffer ? '<div class="warning">The browser versions differ - rendering differences may come from the browser.</div>' : ''}
${errors.map((error) => `<div class="warning">${escapeHtml(error)}</div>`).join('\n')}
<div class="filters">
<span id="categories" class="filters"></span>
<label>Viewport <select id="viewport"><option value="">all</option></select></label>
<label id="site-filter">Site <select id="site"><option value="">all</option></select></label>
<label>Path <input id="search" type="search" placeholder="/de/…"></label>
<label><input id="diff-only" type="checkbox"> diff only</label>
</div>
</header>
<main>
<p id="count" class="count"></p>
<div id="list"></div>
</main>
<script id="data" type="application/json">${embedJson(data)}</script>
<script>${SCRIPT}</script>
</body>
</html>
`;
}
