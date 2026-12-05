import { parse } from 'node-html-parser';
import { SEO_FIELDS } from './fields.js';

/** Collapses whitespace; empty text becomes null. */
const clean = (value) => {
  if (value === null || value === undefined) {
    return null;
  }
  const text = String(value).replace(/\s+/g, ' ').trim();
  return text === '' ? null : text;
};

/** Every @type in a JSON-LD structure, nested objects and @graph included. */
function collectTypes(node, types) {
  if (Array.isArray(node)) {
    node.forEach((item) => collectTypes(item, types));
    return;
  }
  if (node === null || typeof node !== 'object') {
    return;
  }
  const type = node['@type'];
  (Array.isArray(type) ? type : [type]).filter((item) => typeof item === 'string').forEach((item) => types.add(item));
  Object.values(node).forEach((value) => collectTypes(value, types));
}

/** URL of a "Link: <...>; rel=canonical" header. */
function canonicalFromHeader(link) {
  for (const part of String(link ?? '').split(/,(?=\s*<)/)) {
    const match = /<([^>]*)>(.*)/.exec(part);
    if (match && /rel\s*=\s*"?([^";]*\s)?canonical[\s";]/i.test(`${match[2]};`)) {
      return clean(match[1]);
    }
  }
  return null;
}

/**
 * Extractor "seo": the SEO-relevant facts of a page head (plus H1) and its links.
 *
 * Values are recorded as delivered (whitespace collapsed); URLs stay unmapped - mapping and normalisation happen when
 * comparing, so a snapshot is a faithful record of the site.
 */
export const seoExtractor = {
  name: 'seo',
  fields: SEO_FIELDS,

  extract({ html, headers = {} }) {
    const root = parse(html, {
      comment: false,
      blockTextElements: { script: true, noscript: false, style: false, pre: true },
    });

    const byName = new Map();
    const byProperty = new Map();
    const byHttpEquiv = new Map();
    for (const meta of root.querySelectorAll('meta')) {
      const content = meta.getAttribute('content') ?? null;
      const name = meta.getAttribute('name')?.trim().toLowerCase();
      const property = meta.getAttribute('property')?.trim().toLowerCase();
      const httpEquiv = meta.getAttribute('http-equiv')?.trim().toLowerCase();
      // The first occurrence wins, like in search engines
      if (name && !byName.has(name)) {
        byName.set(name, clean(content));
      }
      if (property && !byProperty.has(property)) {
        byProperty.set(property, clean(content));
      }
      if (httpEquiv && !byHttpEquiv.has(httpEquiv)) {
        byHttpEquiv.set(httpEquiv, clean(content));
      }
    }
    const openGraph = (key) => byProperty.get(`og:${key}`) ?? byName.get(`og:${key}`) ?? null;
    const twitter = (key) => byName.get(`twitter:${key}`) ?? byProperty.get(`twitter:${key}`) ?? null;

    let canonical = null;
    const hreflang = [];
    for (const link of root.querySelectorAll('link')) {
      const rel = (link.getAttribute('rel') ?? '').toLowerCase().split(/\s+/);
      const href = clean(link.getAttribute('href'));
      if (rel.includes('canonical') && canonical === null) {
        canonical = href;
      }
      const language = link.getAttribute('hreflang');
      if (rel.includes('alternate') && language) {
        hreflang.push(`${language.trim().toLowerCase()} ${href ?? ''}`.trim());
      }
    }

    const jsonLdTypes = new Set();
    for (const script of root.querySelectorAll('script')) {
      if ((script.getAttribute('type') ?? '').trim().toLowerCase() !== 'application/ld+json') {
        continue;
      }
      try {
        collectTypes(JSON.parse(script.rawText), jsonLdTypes);
      } catch {
        jsonLdTypes.add('(invalid JSON-LD)');
      }
    }

    const refresh = byHttpEquiv.get('refresh');
    const refreshUrl = refresh ? clean(/url\s*=\s*['"]?([^'"]+)/i.exec(refresh)?.[1]) : null;

    const fields = {
      title: clean(root.querySelector('title')?.text),
      description: byName.get('description') ?? null,
      robots: byName.get('robots') ?? null,
      xRobotsTag: clean(headers['x-robots-tag']),
      canonical: canonical ?? canonicalFromHeader(headers.link),
      hreflang: hreflang.sort(),
      h1: root.querySelectorAll('h1').map((heading) => clean(heading.text)).filter(Boolean),
      lang: clean(root.querySelector('html')?.getAttribute('lang')),
      ogTitle: openGraph('title'),
      ogDescription: openGraph('description'),
      ogImage: openGraph('image'),
      ogUrl: openGraph('url'),
      ogType: openGraph('type'),
      twitterCard: twitter('card'),
      twitterTitle: twitter('title'),
      twitterDescription: twitter('description'),
      twitterImage: twitter('image'),
      jsonLdTypes: [...jsonLdTypes].sort(),
      metaRefresh: refreshUrl,
    };

    const links = root
      .querySelectorAll('a[href]')
      .filter((anchor) => !(anchor.getAttribute('rel') ?? '').toLowerCase().split(/\s+/).includes('nofollow'))
      .map((anchor) => anchor.getAttribute('href'));

    return { fields, links };
  },
};
