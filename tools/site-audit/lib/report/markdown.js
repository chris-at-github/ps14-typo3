import { CATEGORIES } from '../analyse/compare.js';

const LABELS = {
  missing: 'Missing in test',
  status: 'Status or redirect changed',
  changed: 'Fields changed',
  onlyTest: 'Only in test',
  notCrawled: 'Not crawled in test',
  matched: 'Matched',
  ignored: 'Ignored',
};

// Pages listed per category and site; report.json has all of them
const MAX_PAGES = 100;
const MAX_VALUE = 160;

const cell = (text) => String(text).replace(/\|/g, '\\|');

function format(value) {
  if (value === null || value === undefined) {
    return '_(none)_';
  }
  let text = Array.isArray(value) ? value.join(' · ') : String(value);
  if (text.length > MAX_VALUE) {
    text = `${text.slice(0, MAX_VALUE)}…`;
  }
  return `\`${text.replace(/`/g, "'")}\``;
}

function pageLine(page) {
  const links = [page.urls.reference && `[reference](${page.urls.reference})`, page.urls.test && `[test](${page.urls.test})`].filter(Boolean).join(' ');
  const lines = [`- \`${page.key}\` ${links}`];
  for (const diff of page.diffs) {
    lines.push(`  - ${diff.field}: ${format(diff.reference)} → ${format(diff.test)}`);
  }
  return lines.join('\n');
}

/**
 * Markdown report: overview, differences per field, the pages per category and site.
 */
export function renderMarkdown(report) {
  const out = [];
  out.push('# site-audit report', '');
  out.push(`- Created: ${report.createdAt}`);
  out.push(`- Reference snapshot: ${report.reference.createdAt} (${report.reference.tool})`);
  out.push(`- Test snapshot: ${report.test.createdAt} (${report.test.tool})`);
  out.push(`- Open differences: **${report.open}**`);
  if (report.fieldsCompared === 0) {
    out.push('- Fields were not compared: the snapshots hold status and redirects only.');
  }
  out.push('');

  out.push('## Overview', '');
  const columns = [...CATEGORIES, 'ignored'];
  out.push(`| Site | ${columns.map((column) => LABELS[column]).join(' | ')} |`);
  out.push(`|---|${columns.map(() => '---:').join('|')}|`);
  for (const site of report.sites) {
    out.push(`| ${cell(site.id)} | ${columns.map((column) => site.summary[column]).join(' | ')} |`);
  }
  if (report.sites.length > 1) {
    out.push(`| **all** | ${columns.map((column) => `**${report.summary[column]}**`).join(' | ')} |`);
  }
  out.push('');

  const stats = Object.entries(report.fieldStats);
  if (stats.length) {
    out.push('## Differences per field', '');
    out.push('| Field | Pages |', '|---|---:|');
    stats.forEach(([field, count]) => out.push(`| ${cell(field)} | ${count} |`));
    out.push('');
  }

  for (const site of report.sites) {
    out.push(`## Site ${site.id}`, '');
    if (site.error) {
      out.push(`Error: ${site.error}`, '');
      continue;
    }
    out.push(`- Reference: ${site.reference} (crawled ${site.crawled.reference}${site.limited.reference ? ', stopped at --limit' : ''})`);
    out.push(`- Test: ${site.test} (crawled ${site.crawled.test}${site.limited.test ? ', stopped at --limit' : ''})`);
    for (const side of ['reference', 'test']) {
      for (const error of site.sitemapErrors[side]) {
        out.push(`- Sitemap error (${side}): ${error}`);
      }
    }
    out.push('');
    for (const category of CATEGORIES.filter((name) => name !== 'matched')) {
      const pages = site.pages.filter((page) => page.category === category);
      if (!pages.length) {
        continue;
      }
      out.push(`### ${LABELS[category]} (${pages.length})`, '');
      pages.slice(0, MAX_PAGES).forEach((page) => out.push(pageLine(page)));
      if (pages.length > MAX_PAGES) {
        out.push(`- … ${pages.length - MAX_PAGES} more in report.json`);
      }
      out.push('');
    }
  }
  return `${out.join('\n').trimEnd()}\n`;
}
