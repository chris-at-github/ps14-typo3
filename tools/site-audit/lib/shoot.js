import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, readdirSync, renameSync, rmSync } from 'node:fs';
import { join, relative, sep } from 'node:path';
import { capture, launchBrowser, openContext, userAgent } from './browser/session.js';
import { pool } from './crawl.js';
import { basicCredentials } from './env.js';
import { Gate } from './fetch/gate.js';
import { Progress } from './progress.js';
import { readSnapshot, writeJson } from './snapshot.js';
import { urlFor } from './urls.js';
import { VERSION } from './version.js';

/** Expected failure of a screenshot command: the message is enough, no stack trace. */
export class VisualError extends Error {
  constructor(message) {
    super(message);
    this.name = 'VisualError';
  }
}

/** Directory of the screenshots and manifests. */
export const visualDirectory = (output) => join(output, 'visual');

/** Path of the manifest of a side. */
export const manifestFile = (output, side) => join(visualDirectory(output), `${side}.json`);

/** Identifier of a shot within a site: "/de/a/ @desktop", with a scenario "/de/a/ @desktop #menu-open". */
export const shotId = (key, viewport, scenario = null) => `${key} @${viewport}${scenario ? ` #${scenario}` : ''}`;

/**
 * File name of a page: readable part of the key plus a short hash, so "/a/b/" and "/a-b/" never collide.
 */
export function slug(key) {
  const readable = key
    .replace(/^\/+|\/+$/g, '')
    .replace(/[^a-z0-9._-]+/gi, '_')
    .slice(0, 80);
  const hash = createHash('sha1').update(key).digest('hex').slice(0, 8);
  return `${readable || 'index'}-${hash}`;
}

/** @returns {object|null} the manifest of a side, null if there is none yet */
export function readManifest(output, side) {
  const file = manifestFile(output, side);
  if (!existsSync(file)) {
    return null;
  }
  try {
    return JSON.parse(readFileSync(file, 'utf8'));
  } catch (error) {
    throw new Error(`${file}: unreadable manifest (${error.message})`, { cause: error });
  }
}

/** Pages of a site that the reference snapshot delivered as HTML without redirect (option --all). */
function snapshotPages(config, siteId) {
  const snapshot = readSnapshot(config.output, 'reference');
  const pages = snapshot?.sites?.[siteId]?.pages;
  if (!pages) {
    throw new VisualError(`--all: no pages of site "${siteId}" in the reference snapshot - run "crawl reference" first`);
  }
  return Object.entries(pages)
    .filter(([key, page]) => page.status === 200 && !page.redirects?.length && String(page.contentType).startsWith('text/html') && !config.ignore.some((pattern) => pattern.test(key)))
    .map(([key]) => key);
}

/**
 * Pages to shoot for a site, each with its viewports, hidden and masked selectors.
 *
 * @param {object} config
 * @param {string} siteId
 * @param {{all?: boolean, page?: string, viewport?: string, limit?: number}} options
 */
export function plannedPages(config, siteId, { all = false, page, viewport, limit } = {}) {
  const { visual } = config;
  const configured = new Map(visual.pages.map((entry) => [entry.path, entry]));
  let keys = all ? snapshotPages(config, siteId) : [...configured.keys()];
  if (page !== undefined) {
    keys = [page];
  }
  if (!keys.length) {
    throw new VisualError('visual.pages is empty - list the pages to compare or use --all');
  }
  if (limit !== undefined) {
    keys = keys.slice(0, limit);
  }
  const wanted = (name) => viewport === undefined || name === viewport;
  return keys.map((key) => {
    const entry = configured.get(key) ?? { path: key, viewports: null, hide: [], mask: [], scenarios: [] };
    const names = entry.viewports ?? Object.keys(visual.viewports);
    return {
      key,
      viewports: names.filter(wanted),
      hide: [...visual.hide, ...entry.hide],
      mask: [...visual.mask, ...entry.mask],
      // A scenario runs in the viewports of the page that it allows
      scenarios: entry.scenarios.map((name) => {
        const scenario = visual.scenarios[name];
        return { ...scenario, viewports: names.filter((item) => wanted(item) && (scenario.viewports === null || scenario.viewports.includes(item))) };
      }),
    };
  });
}

/** Moves the files of a finished run from the temporary directory into the site directory. */
function publish(temporary, target, replace) {
  if (replace) {
    rmSync(target, { recursive: true, force: true });
    if (existsSync(temporary)) {
      renameSync(temporary, target);
    }
    return;
  }
  if (!existsSync(temporary)) {
    return;
  }
  for (const entry of readdirSync(temporary, { recursive: true, withFileTypes: true })) {
    if (entry.isFile()) {
      const from = join(entry.parentPath, entry.name);
      const to = join(target, relative(temporary, from));
      mkdirSync(join(to, '..'), { recursive: true });
      renameSync(from, to);
    }
  }
  rmSync(temporary, { recursive: true, force: true });
}

/**
 * Screenshots of one side of one site.
 */
async function shootSite({ config, browser, agent, site, side, previous, options, log, env }) {
  const { visual } = config;
  const base = site[side];
  const label = `[${site.id}] ${side}`;
  const directory = visualDirectory(config.output);
  const target = join(directory, side, site.id);
  const temporary = `${target}.partial`;
  rmSync(temporary, { recursive: true, force: true });
  // A run for single pages or one viewport adds to the earlier shots; any other run replaces them
  const replace = options.page === undefined && options.viewport === undefined;

  const planned = plannedPages(config, site.id, options);
  const queue = planned.flatMap((page) => [
    ...page.viewports.map((viewport) => ({ page, viewport, scenario: null })),
    ...page.scenarios.flatMap((scenario) => scenario.viewports.map((viewport) => ({ page, viewport, scenario }))),
  ]);
  const entry = {
    base,
    startedAt: new Date().toISOString(),
    finishedAt: null,
    limited: options.limit !== undefined,
    shots: replace ? {} : { ...previous?.shots },
  };
  log(`${label}: ${base} - ${planned.length} pages, ${queue.length} shots`);

  const contexts = {};
  const credentials = basicCredentials(side, config.root, env);
  for (const name of new Set(queue.map((item) => item.viewport))) {
    contexts[name] = await openContext(browser, { base, viewport: visual.viewports[name], credentials, cookies: visual.cookies, userAgent: agent });
  }

  const gate = new Gate(config.request.delay);
  const progress = new Progress(label, log);
  try {
    await pool(visual.concurrency, () => queue.shift(), async ({ page, viewport, scenario }) => {
      await gate.pass();
      const name = join(viewport, `${slug(page.key)}${scenario ? `--${scenario.name}` : ''}.png`);
      const url = urlFor(page.key, base);
      const record = await capture(contexts[viewport], {
        url,
        file: join(temporary, name),
        viewport: visual.viewports[viewport],
        hide: page.hide.map((css) => css[side]),
        mask: page.mask.map((css) => css[side]),
        maxHeight: visual.maxHeight,
        timeout: visual.timeout,
        delay: visual.settle,
        steps: scenario?.steps.map((item) => (item.selector ? { ...item, selector: item.selector[side] } : item)) ?? [],
        target: scenario ? scenario.target[side] : 'page',
      });
      entry.shots[shotId(page.key, viewport, scenario?.name)] = {
        key: page.key,
        viewport,
        scenario: scenario?.name ?? null,
        url,
        file: record.error ? null : [side, site.id, ...name.split(sep)].join('/'),
        ...record,
      };
      progress.page({ failed: Boolean(record.error) || (record.status ?? 0) >= 400, queued: queue.length });
    });
  } finally {
    await Promise.all(Object.values(contexts).map((context) => context.close()));
  }
  progress.finish();

  entry.publish = () => publish(temporary, target, replace);
  entry.shots = Object.fromEntries(Object.entries(entry.shots).sort(([a], [b]) => a.localeCompare(b)));
  entry.finishedAt = new Date().toISOString();
  return entry;
}

/**
 * Takes the screenshots of one side of all configured sites and writes the manifest <output>/visual/<side>.json.
 * Sites of an earlier manifest that are not part of this run (--site) are kept. If the run aborts, the earlier
 * screenshots and the manifest stay untouched.
 *
 * @param {object} config
 * @param {'reference'|'test'} side
 * @param {{all?: boolean, page?: string, viewport?: string, limit?: number, log?: (message: string) => void, env?: object}} options
 */
export async function shoot(config, side, { log = () => {}, env = process.env, ...options } = {}) {
  if (!config.visual) {
    throw new VisualError(`${config.file}: no section "visual" - see tools/site-audit/site-audit.example.json`);
  }
  if (options.viewport !== undefined && !Object.hasOwn(config.visual.viewports, options.viewport)) {
    throw new VisualError(`--viewport: unknown viewport "${options.viewport}" (configured: ${Object.keys(config.visual.viewports).join(', ')})`);
  }
  const previous = readManifest(config.output, side);
  let browser;
  try {
    browser = await launchBrowser();
  } catch (error) {
    throw new VisualError(error.message);
  }
  try {
    const manifest = {
      tool: `site-audit ${VERSION}`,
      side,
      browser: `Chromium ${browser.version()}`,
      createdAt: new Date().toISOString(),
      sites: { ...previous?.sites },
    };
    const agent = await userAgent(browser, config.request.userAgent);
    const finished = [];
    for (const site of config.sites) {
      const { publish: done, ...entry } = await shootSite({ config, browser, agent, site, side, previous: previous?.sites?.[site.id], options, log, env });
      manifest.sites[site.id] = entry;
      finished.push(done);
    }
    // Only now the images of all sites replace the earlier ones, right before the manifest that names them
    finished.forEach((done) => done());
    writeJson(manifestFile(config.output, side), manifest);
    return manifest;
  } finally {
    await browser.close();
  }
}
