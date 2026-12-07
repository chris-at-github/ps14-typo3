import { VISUAL_CATEGORIES } from '../analyse/visual.js';

export const VISUAL_LABELS = {
  error: 'Error',
  status: 'Status differs',
  height: 'Height differs',
  changed: 'Pixels differ',
  unpaired: 'One side only',
  matched: 'Matched',
};

// Shots listed per category and site; report.json and report.html have all of them
const MAX_SHOTS = 100;

const cell = (text) => String(text).replace(/\|/g, '\\|');

/** Share of differing pixels as percentage, e.g. "0.42 %". */
export const percent = (ratio) => (ratio === null ? '–' : `${(ratio * 100).toFixed(ratio < 0.001 && ratio > 0 ? 3 : 2)} %`);

// Markdown links need spaces and brackets escaped
const link = (label, file) => (file ? `[${label}](${encodeURI(file)})` : null);

function shotLine(shot) {
  const details = [];
  if (shot.ratio !== null) {
    details.push(percent(shot.ratio));
  }
  if (shot.category === 'status') {
    details.push(`status ${shot.status.reference} → ${shot.status.test}`);
  }
  if (shot.heights.reference !== shot.heights.test && shot.heights.reference !== null && shot.heights.test !== null) {
    details.push(`height ${shot.heights.reference} → ${shot.heights.test} px`);
  }
  if (shot.truncated) {
    details.push('cut off at maxHeight');
  }
  if (shot.error) {
    details.push(shot.error);
  }
  const links = [link('reference', shot.files.reference), link('test', shot.files.test), link('diff', shot.files.diff)].filter(Boolean).join(' ');
  const scenario = shot.scenario ? ` #${shot.scenario}` : '';
  return `- \`${shot.key}\` @${shot.viewport}${scenario}${details.length ? ` — ${details.join(', ')}` : ''} ${links}`.trimEnd();
}

/**
 * Markdown report of the visual comparison: overview and the shots per category and site, most different first.
 * Image links are relative to the visual directory, where the report is written.
 */
export function renderVisualMarkdown(report) {
  const out = [];
  out.push('# site-audit visual report', '');
  out.push(`- Created: ${report.createdAt}`);
  out.push(`- Reference: ${report.reference.createdAt} (${report.reference.browser})`);
  out.push(`- Test: ${report.test.createdAt} (${report.test.browser})`);
  if (report.browsersDiffer) {
    out.push('- **Warning: the browser versions differ** - rendering differences may come from the browser');
  }
  out.push(`- Tolerance: ${percent(report.tolerance.maxDiffRatio)} of the pixels (threshold ${report.tolerance.threshold})`);
  out.push(`- Open differences: **${report.open}**`);
  out.push('- Side by side with filters: report.html', '');

  out.push('## Overview', '');
  out.push(`| Site | ${VISUAL_CATEGORIES.map((category) => VISUAL_LABELS[category]).join(' | ')} |`);
  out.push(`|---|${VISUAL_CATEGORIES.map(() => '---:').join('|')}|`);
  for (const site of report.sites) {
    out.push(`| ${cell(site.id)} | ${VISUAL_CATEGORIES.map((category) => site.summary[category]).join(' | ')} |`);
  }
  if (report.sites.length > 1) {
    out.push(`| **all** | ${VISUAL_CATEGORIES.map((category) => `**${report.summary[category]}**`).join(' | ')} |`);
  }
  out.push('');

  for (const site of report.sites) {
    out.push(`## Site ${site.id}`, '');
    if (site.error) {
      out.push(`Error: ${site.error}`, '');
      continue;
    }
    out.push(`- Reference: ${site.reference} (${site.shot.reference} shots${site.limited.reference ? ', --limit' : ''})`);
    out.push(`- Test: ${site.test} (${site.shot.test} shots${site.limited.test ? ', --limit' : ''})`, '');
    for (const category of VISUAL_CATEGORIES.filter((name) => name !== 'matched')) {
      const shots = site.shots.filter((shot) => shot.category === category);
      if (!shots.length) {
        continue;
      }
      out.push(`### ${VISUAL_LABELS[category]} (${shots.length})`, '');
      shots.slice(0, MAX_SHOTS).forEach((shot) => out.push(shotLine(shot)));
      if (shots.length > MAX_SHOTS) {
        out.push(`- … ${shots.length - MAX_SHOTS} more in report.html`);
      }
      out.push('');
    }
  }
  return `${out.join('\n').trimEnd()}\n`;
}
