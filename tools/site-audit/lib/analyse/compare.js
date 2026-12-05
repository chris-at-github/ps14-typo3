import { SEO_FIELDS, URL_FIELDS } from '../extract/fields.js';
import { cleanUrl, locate } from '../urls.js';

// Categories per page, most severe first:
//   missing     reference reachable (2xx), test not
//   status      status code or redirect differs otherwise (new redirect, other target, 404 -> 200, ...)
//   changed     both deliver the page the same way, fields differ
//   onlyTest    key known on the test side only (its sitemaps/links)
//   notCrawled  key of the reference not crawled on the test side (e.g. --limit)
//   matched     no difference
export const CATEGORIES = ['missing', 'status', 'changed', 'onlyTest', 'notCrawled', 'matched'];

// Categories that count as open differences (exit code 1)
export const OPEN_CATEGORIES = ['missing', 'status', 'changed', 'onlyTest'];

/**
 * Value mapping before comparing: URLs onto their site ("{main}/de/a/"), then the normalisation rules.
 */
export function createNormaliser(config) {
  const mapUrl = (value, pageUrl) => {
    const url = cleanUrl(value, pageUrl ?? undefined);
    if (url === null) {
      return value;
    }
    const found = locate(url, config.sites);
    return found ? `{${found.site.id}}${found.key}` : url;
  };

  const applyRules = (value, field, side) =>
    config.normalize.reduce((text, rule) => {
      if ((rule.field && rule.field !== field) || (rule.side && rule.side !== side)) {
        return text;
      }
      return text.replace(rule.pattern, rule.replace);
    }, value);

  /** Normalised field value; empty and missing values become null. */
  const value = (field, raw, pageUrl, side) => {
    if (raw === null || raw === undefined || raw === '') {
      return null;
    }
    if (Array.isArray(raw)) {
      const list = raw.map((item) => value(field, item, pageUrl, side)).filter((item) => item !== null);
      return list.length ? list : null;
    }
    let text = String(raw);
    if (field === 'hreflang') {
      const [language, ...rest] = text.split(' ');
      text = `${language} ${mapUrl(rest.join(' '), pageUrl)}`;
    } else if (URL_FIELDS.has(field)) {
      text = mapUrl(text, pageUrl);
    }
    const result = applyRules(text, field, side);
    return result === '' ? null : result;
  };

  /** "301 -> {main}/new/" for a redirected page, null otherwise. */
  const redirect = (page, side) => {
    if (!page.redirects?.length) {
      return null;
    }
    return `${page.redirects[0].status} -> ${applyRules(mapUrl(page.finalUrl, page.url), 'redirect', side)}`;
  };

  return { value, redirect };
}

const same = (a, b) => JSON.stringify(a ?? null) === JSON.stringify(b ?? null);

/** Status as reported: the first status code, or the error. */
export const statusOf = (page) => (page.error ? `error: ${page.error}` : page.status);

/** Page delivered: final status 2xx, or a redirect to another host (not followed). */
const reachable = (page) =>
  !page.error && ((page.finalStatus >= 200 && page.finalStatus < 300) || (page.finalStatus === null && page.redirects?.length > 0));

function comparePage(key, ref, test, fields, normaliser) {
  const diffs = [];
  if (!same(statusOf(ref), statusOf(test))) {
    diffs.push({ field: 'status', reference: statusOf(ref), test: statusOf(test) });
  }
  const refRedirect = normaliser.redirect(ref, 'reference');
  const testRedirect = normaliser.redirect(test, 'test');
  if (!same(refRedirect, testRedirect)) {
    diffs.push({ field: 'redirect', reference: refRedirect, test: testRedirect });
  }

  let category = 'matched';
  if (reachable(ref) && !reachable(test)) {
    category = 'missing';
  } else if (diffs.length) {
    category = 'status';
  }

  // Fields only mean something when both sides deliver the page the same way; a changed status or redirect is
  // reported as such, the fields of another target would only add noise
  const delivered = (page) => page.finalStatus >= 200 && page.finalStatus < 300;
  const fieldsCompared = Boolean(ref.fields && test.fields) && category === 'matched' && delivered(ref) && delivered(test);
  if (fieldsCompared) {
    for (const field of fields) {
      const a = normaliser.value(field, ref.fields[field], ref.finalUrl, 'reference');
      const b = normaliser.value(field, test.fields[field], test.finalUrl, 'test');
      if (!same(a, b)) {
        diffs.push({ field, reference: a, test: b });
      }
    }
    if (diffs.length) {
      category = 'changed';
    }
  }
  return { key, category, urls: { reference: ref.url, test: test.url }, diffs, fieldsCompared };
}

/**
 * Compares the reference and the test snapshot page by page.
 *
 * @returns {object} report data: per site the pages with category and differences, totals and field statistics
 */
export function compare(config, reference, test) {
  const fields = config.fields ?? SEO_FIELDS;
  const unknown = fields.filter((field) => !SEO_FIELDS.includes(field));
  if (unknown.length) {
    throw new Error(`fields: unknown field(s) ${unknown.join(', ')} (known: ${SEO_FIELDS.join(', ')})`);
  }
  const normaliser = createNormaliser(config);
  const isIgnored = (key) => config.ignore.some((pattern) => pattern.test(key));
  const report = {
    createdAt: new Date().toISOString(),
    reference: { createdAt: reference.createdAt, tool: reference.tool },
    test: { createdAt: test.createdAt, tool: test.tool },
    fields,
    sites: [],
  };

  for (const site of config.sites) {
    const ref = reference.sites?.[site.id];
    const tst = test.sites?.[site.id];
    const summary = Object.fromEntries([...CATEGORIES, 'ignored'].map((category) => [category, 0]));
    if (!ref || !tst) {
      report.sites.push({ id: site.id, error: `no ${ref ? 'test' : 'reference'} snapshot of this site`, summary, pages: [] });
      continue;
    }
    // "ignore" is applied again, so patterns can be refined without a new crawl
    const all = [...new Set([...Object.keys(ref.pages), ...Object.keys(tst.pages)])];
    const ignored = new Set([...(ref.ignored ?? []), ...(tst.ignored ?? []), ...all.filter(isIgnored)]);
    const pages = all
      .filter((key) => !isIgnored(key))
      .sort((a, b) => a.localeCompare(b))
      .map((key) => {
        const refPage = ref.pages[key];
        const testPage = tst.pages[key];
        if (!refPage) {
          return { key, category: 'onlyTest', urls: { reference: null, test: testPage.url }, diffs: [{ field: 'status', reference: null, test: statusOf(testPage) }], fieldsCompared: false };
        }
        if (!testPage) {
          return { key, category: 'notCrawled', urls: { reference: refPage.url, test: null }, diffs: [], fieldsCompared: false };
        }
        return comparePage(key, refPage, testPage, fields, normaliser);
      });
    pages.forEach((page) => summary[page.category]++);
    summary.ignored = ignored.size;
    report.sites.push({
      id: site.id,
      reference: ref.base,
      test: tst.base,
      crawled: { reference: ref.finishedAt, test: tst.finishedAt },
      limited: { reference: ref.limited, test: tst.limited },
      sitemapErrors: { reference: ref.sitemapErrors ?? [], test: tst.sitemapErrors ?? [] },
      summary,
      pages,
    });
  }

  const summary = Object.fromEntries([...CATEGORIES, 'ignored'].map((category) => [category, 0]));
  const fieldStats = {};
  let fieldsCompared = 0;
  for (const site of report.sites) {
    Object.entries(site.summary).forEach(([category, count]) => (summary[category] += count));
    for (const page of site.pages) {
      fieldsCompared += page.fieldsCompared ? 1 : 0;
      if (page.category === 'onlyTest') {
        continue;
      }
      page.diffs.forEach((diff) => (fieldStats[diff.field] = (fieldStats[diff.field] ?? 0) + 1));
    }
  }
  report.summary = summary;
  report.open = OPEN_CATEGORIES.reduce((total, category) => total + summary[category], 0);
  report.fieldsCompared = fieldsCompared;
  report.fieldStats = Object.fromEntries(Object.entries(fieldStats).sort((a, b) => b[1] - a[1]));
  return report;
}
