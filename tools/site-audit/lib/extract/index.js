import { seoExtractor } from './seo.js';

/**
 * Extractors turn a fetched HTML page into facts. Each extractor is an object
 *
 *   { name: string, fields: string[], extract({ html, headers, url }) => { fields: object, links: string[] } }
 *
 * `fields` are stored in the snapshot, `links` (raw href values) are used to follow links. Extractors work on the
 * response alone, so new ones can be added without changing the crawl.
 */

export const EXTRACTORS = [seoExtractor];

/**
 * Runs all extractors on an HTML page.
 *
 * @param {object[]} extractors
 * @param {{html: string, headers: object, url: string}} page
 * @returns {{fields: object|null, links: string[]}} fields null if no extractor ran
 */
export function extractPage(extractors, page) {
  if (!extractors.length) {
    return { fields: null, links: [] };
  }
  const fields = {};
  const links = [];
  for (const extractor of extractors) {
    const result = extractor.extract(page);
    Object.assign(fields, result.fields);
    links.push(...(result.links ?? []));
  }
  return { fields, links };
}
