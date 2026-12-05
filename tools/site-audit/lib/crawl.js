import { readUrlLists } from './discover/lists.js';
import { parseRobots } from './discover/robots.js';
import { collectSitemaps } from './discover/sitemaps.js';
import { basicAuth } from './env.js';
import { EXTRACTORS, extractPage } from './extract/index.js';
import { createClient } from './fetch/client.js';
import { Progress } from './progress.js';
import { readSnapshot, writeSnapshot } from './snapshot.js';
import { cleanUrl, isFile, pathKey, urlFor } from './urls.js';
import { VERSION } from './version.js';

/**
 * Runs `work` for every item `next()` hands out, at most `limit` at a time. Items may be added while it runs;
 * it ends when nothing is running and `next()` has nothing left. The first error rejects.
 */
export function pool(limit, next, work) {
  return new Promise((resolve, reject) => {
    let active = 0;
    let failed = false;
    const launch = () => {
      while (!failed && active < limit) {
        const item = next();
        if (item === undefined) {
          break;
        }
        active++;
        work(item).then(
          () => {
            active--;
            launch();
          },
          (error) => {
            failed = true;
            reject(error);
          },
        );
      }
      if (!failed && active === 0) {
        resolve();
      }
    };
    launch();
  });
}

/** Robots token of the user agent ("ps14-site-audit/0.1.0" -> "ps14-site-audit"). */
const robotsAgent = (userAgent) => userAgent.split('/')[0];

/** Snapshot record of a fetched page (without the body). */
function pageRecord(response, sources, fields) {
  return {
    url: response.url,
    sources: [...sources].sort(),
    status: response.status,
    redirects: response.redirects,
    finalUrl: response.finalUrl,
    finalStatus: response.finalStatus,
    contentType: response.headers['content-type'] ?? null,
    durationMs: response.durationMs,
    error: response.error,
    fields,
  };
}

/**
 * Crawls one side of one site.
 *
 * @returns {Promise<object>} the site entry of the snapshot
 */
async function crawlSite({ config, site, side, listed, reference, limit, log, extractors, env }) {
  const base = site[side];
  const origin = new URL(base).origin;
  const label = `[${site.id}] ${side}`;
  const say = (message) => log(`${label}: ${message}`);
  const client = createClient({ origin, request: config.request, auth: basicAuth(side, config.root, env), log: say });
  const entry = {
    base,
    startedAt: new Date().toISOString(),
    finishedAt: null,
    crawlDelay: null,
    robotsStatus: null,
    sitemaps: [],
    sitemapErrors: [],
    outside: 0,
    ignored: [],
    limited: false,
    pages: {},
  };

  // Keys of this site with the sources that named them
  const keys = new Map();
  const isIgnored = (key) => config.ignore.some((pattern) => pattern.test(key));
  const add = (url, source) => {
    const clean = cleanUrl(url);
    const key = clean === null ? null : (pathKey(clean, site[side]) ?? pathKey(clean, site[side === 'test' ? 'reference' : 'test']));
    if (key === null) {
      entry.outside++;
      return null;
    }
    if (!keys.has(key)) {
      keys.set(key, new Set());
    }
    keys.get(key).add(source);
    return key;
  };

  say(base);
  const robots = await client.get(new URL('/robots.txt', origin).href, { as: 'buffer' });
  entry.robotsStatus = robots.finalStatus ?? robots.error;
  const rules = robots.finalStatus === 200 && robots.body ? parseRobots(robots.body.toString('utf8'), robotsAgent(config.request.userAgent)) : { sitemaps: [], crawlDelay: null };
  if (rules.crawlDelay) {
    entry.crawlDelay = rules.crawlDelay;
    client.crawlDelay(rules.crawlDelay);
    say(`robots.txt asks for a Crawl-delay of ${rules.crawlDelay} s`);
  }

  add(base, 'base');
  if (config.sitemaps) {
    const found = await collectSitemaps(client, base, rules.sitemaps, say);
    entry.sitemaps = found.sitemaps;
    entry.sitemapErrors = found.errors;
    found.urls.forEach((url) => add(url, 'sitemap'));
    say(`${found.urls.length} URLs from ${found.sitemaps.length} sitemaps${found.errors.length ? `, ${found.errors.length} sitemap errors` : ''}`);
  }
  for (const url of listed) {
    const key = pathKey(url, site.reference) ?? pathKey(url, site.test);
    if (key !== null) {
      add(urlFor(key, base), 'list');
    }
  }
  // The test side fetches every path of the reference: only so missing pages show up
  if (reference) {
    Object.keys(reference.pages).forEach((key) => add(urlFor(key, base), 'reference'));
  }

  const queue = [];
  for (const key of [...keys.keys()].sort()) {
    if (isIgnored(key)) {
      entry.ignored.push(key);
      keys.delete(key);
    } else {
      queue.push(key);
    }
  }

  let fetched = 0;
  let followed = 0;
  const progress = new Progress(label, log);
  const next = () => {
    if (limit !== undefined && fetched >= limit) {
      entry.limited = queue.length > 0;
      return undefined;
    }
    const key = queue.shift();
    if (key !== undefined) {
      fetched++;
    }
    return key;
  };

  await pool(config.request.concurrency, next, async (key) => {
    const response = await client.get(urlFor(key, base));
    let fields = null;
    if (response.body !== null) {
      const result = extractPage(extractors, { html: response.body, headers: response.headers, url: response.finalUrl });
      fields = result.fields;
      if (config.follow.enabled) {
        for (const href of result.links) {
          const url = cleanUrl(href, response.finalUrl);
          const linked = url === null ? null : pathKey(url, base);
          if (linked === null || keys.has(linked) || linked.includes('?') || isFile(url) || isIgnored(linked)) {
            continue;
          }
          if (followed >= config.follow.maxPages) {
            break;
          }
          followed++;
          add(url, 'link');
          queue.push(linked);
        }
      }
    }
    entry.pages[key] = pageRecord(response, keys.get(key), fields);
    progress.page({ failed: Boolean(response.error) || (response.finalStatus ?? 0) >= 400, queued: queue.length });
  });
  progress.finish();
  if (entry.limited) {
    say(`stopped at --limit ${limit}, ${queue.length} pages not crawled`);
  }

  entry.pages = Object.fromEntries(Object.entries(entry.pages).sort(([a], [b]) => a.localeCompare(b)));
  entry.finishedAt = new Date().toISOString();
  return entry;
}

/**
 * Crawls one side of all configured sites and writes the snapshot <output>/<side>.json. Sites of an earlier snapshot
 * that are not part of this run (--site) are kept. If the crawl aborts, the old snapshot stays untouched.
 *
 * @param {object} config
 * @param {'reference'|'test'} side
 * @param {{limit?: number, log?: (message: string) => void, extractors?: object[], env?: object}} options
 */
export async function crawl(config, side, { limit, log = () => {}, extractors = EXTRACTORS, env = process.env } = {}) {
  const previous = readSnapshot(config.output, side);
  const reference = side === 'test' ? readSnapshot(config.output, 'reference') : null;
  if (side === 'test' && !reference) {
    log('Note: no reference snapshot yet - missing pages show up only after "crawl reference".');
  }
  if (!extractors.length) {
    log('Note: no extractor available - pages are recorded with status and redirects only.');
  }
  const listed = config.urlLists.length ? readUrlLists(config.urlLists) : [];

  const snapshot = {
    tool: `site-audit ${VERSION}`,
    side,
    createdAt: new Date().toISOString(),
    fields: extractors.flatMap((extractor) => extractor.fields),
    sites: { ...previous?.sites },
  };
  for (const site of config.sites) {
    snapshot.sites[site.id] = await crawlSite({
      config,
      site,
      side,
      listed,
      reference: reference?.sites?.[site.id] ?? null,
      limit,
      log,
      extractors,
      env,
    });
  }
  writeSnapshot(config.output, side, snapshot);
  return snapshot;
}
