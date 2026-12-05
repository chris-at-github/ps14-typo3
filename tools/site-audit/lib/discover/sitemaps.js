import { gunzipSync } from 'node:zlib';

// Upper bound of sitemap files per site (protects against index loops and huge setups)
const MAX_SITEMAPS = 500;

const ENTITIES = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" };

/** Text of all <loc> elements (CDATA and the XML entities resolved). */
export function locations(xml) {
  return [...xml.matchAll(/<loc>\s*(?:<!\[CDATA\[)?\s*([\s\S]*?)\s*(?:\]\]>)?\s*<\/loc>/gi)].map((match) =>
    match[1].replace(/&(amp|lt|gt|quot|apos);/g, (entity, name) => ENTITIES[name]),
  );
}

/** Decodes a sitemap response; gzip files are recognised by their magic bytes. */
export function decode(buffer) {
  const bytes = buffer.length > 1 && buffer[0] === 0x1f && buffer[1] === 0x8b ? gunzipSync(buffer) : buffer;
  return bytes.toString('utf8');
}

/**
 * Collects the page URLs of all sitemaps of one side.
 *
 * Sitemaps named in robots.txt may point to another host (e.g. the live domain in a local copy); their path is then
 * fetched on the side's own origin, so a crawl never leaves the side.
 *
 * @param {{get: Function}} client
 * @param {string} base base URL of the side
 * @param {string[]} fromRobots sitemap URLs from robots.txt
 * @param {(message: string) => void} log
 * @returns {Promise<{urls: string[], sitemaps: string[], errors: string[]}>}
 */
export async function collectSitemaps(client, base, fromRobots, log = () => {}) {
  const origin = new URL(base).origin;
  const onOrigin = (url) => {
    const parsed = new URL(url, base);
    if (parsed.origin !== origin) {
      const moved = new URL(`${parsed.pathname}${parsed.search}`, origin).href;
      log(`sitemap ${parsed.href} is on another host, using ${moved}`);
      return moved;
    }
    return parsed.href;
  };

  const queue = fromRobots.length ? fromRobots.map(onOrigin) : [new URL('sitemap.xml', base).href];
  const seen = new Set();
  const urls = [];
  const errors = [];

  while (queue.length) {
    const sitemap = queue.shift();
    if (seen.has(sitemap)) {
      continue;
    }
    if (seen.size >= MAX_SITEMAPS) {
      errors.push(`more than ${MAX_SITEMAPS} sitemaps, stopped`);
      break;
    }
    seen.add(sitemap);

    const response = await client.get(sitemap, { as: 'buffer' });
    if (response.error || response.finalStatus !== 200 || !response.body) {
      errors.push(`${sitemap}: ${response.error ?? `HTTP ${response.finalStatus ?? response.status}`}`);
      continue;
    }
    let xml;
    try {
      xml = decode(response.body);
    } catch (error) {
      errors.push(`${sitemap}: ${error.message}`);
      continue;
    }
    const found = locations(xml);
    if (/<sitemapindex[\s>]/i.test(xml)) {
      queue.push(...found.map(onOrigin));
    } else if (/<urlset[\s>]/i.test(xml)) {
      urls.push(...found);
    } else {
      errors.push(`${sitemap}: no <urlset> or <sitemapindex>`);
    }
  }
  return { urls, sitemaps: [...seen], errors };
}
