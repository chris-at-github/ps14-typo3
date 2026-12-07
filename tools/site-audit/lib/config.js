import { existsSync, readFileSync } from 'node:fs';
import { isAbsolute, resolve } from 'node:path';
import { VERSION } from './version.js';
import { parseVisual } from './visual/config.js';

export const DEFAULT_CONFIG_FILE = 'config/site-audit.json';

export const SIDES = ['reference', 'test'];

// Applied before comparing unless "normalizeDefaults" is false.
export const DEFAULT_NORMALIZE = [
  {
    pattern: '(/_processed_/)(?:[0-9a-f]/[0-9a-f]/)?([^/"\\s]+_)[0-9a-f]{10}(\\.[a-z0-9]+)',
    replace: '$1$2#$3',
    why: 'TYPO3 derives the sub folders and the end of processed file names from a hash of the processing configuration',
  },
  {
    pattern: '(\\.(?:css|js|png|jpe?g|gif|svg|webp|avif|woff2?))\\?\\d+',
    replace: '$1',
    why: 'cache-busting timestamps on assets change with every deployment',
  },
];

const DEFAULTS = {
  sitemaps: true,
  urlLists: [],
  follow: { enabled: false, maxPages: 5000 },
  ignore: [],
  normalize: [],
  normalizeDefaults: true,
  fields: null,
  request: {
    concurrency: 2,
    delay: 250,
    timeout: 20000,
    retries: 1,
    userAgent: `ps14-site-audit/${VERSION}`,
    abortAfterBlocked: 20,
  },
  output: 'var/site-audit',
  visual: null,
};

const TOP_LEVEL_KEYS = ['sites', ...Object.keys(DEFAULTS)];

export class ConfigError extends Error {
  /**
   * @param {string} file
   * @param {string[]} problems
   */
  constructor(file, problems) {
    super(`Invalid configuration ${file}:\n${problems.map((problem) => `  - ${problem}`).join('\n')}`);
    this.name = 'ConfigError';
    this.problems = problems;
  }
}

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

const isNonEmptyString = (value) => typeof value === 'string' && value.trim() !== '';

const isCount = (value, min) => Number.isInteger(value) && value >= min;

function checkKeys(object, allowed, path, problems) {
  for (const key of Object.keys(object)) {
    if (!allowed.includes(key)) {
      problems.push(`${path}${key}: unknown key (allowed: ${allowed.join(', ')})`);
    }
  }
}

function baseUrl(value, path, problems) {
  if (!isNonEmptyString(value)) {
    problems.push(`${path}: base URL required`);
    return null;
  }
  let url;
  try {
    url = new URL(value);
  } catch {
    problems.push(`${path}: "${value}" is not an absolute URL`);
    return null;
  }
  if (url.protocol !== 'http:' && url.protocol !== 'https:') {
    problems.push(`${path}: only http and https are supported`);
    return null;
  }
  if (url.search || url.hash) {
    problems.push(`${path}: base URL must not contain a query or fragment`);
    return null;
  }
  // A base is a directory: "https://example.org/de" means "https://example.org/de/"
  if (!url.pathname.endsWith('/')) {
    url.pathname += '/';
  }
  return url.href;
}

function regex(value, flags, path, problems) {
  if (!isNonEmptyString(value)) {
    problems.push(`${path}: regular expression required`);
    return null;
  }
  try {
    return new RegExp(value, flags);
  } catch (error) {
    problems.push(`${path}: invalid regular expression (${error.message})`);
    return null;
  }
}

function sites(value, problems) {
  if (!Array.isArray(value) || value.length === 0) {
    problems.push('sites: at least one site {id, reference, test} required');
    return [];
  }
  const ids = new Set();
  return value.map((site, index) => {
    const path = `sites[${index}]`;
    if (!isObject(site)) {
      problems.push(`${path}: object {id, reference, test} expected`);
      return null;
    }
    checkKeys(site, ['id', ...SIDES], `${path}.`, problems);
    if (typeof site.id !== 'string' || !/^[a-z0-9][a-z0-9-]*$/.test(site.id)) {
      problems.push(`${path}.id: lower-case letters, digits and dashes expected`);
    } else if (ids.has(site.id)) {
      problems.push(`${path}.id: "${site.id}" is used twice`);
    }
    ids.add(site.id);
    return {
      id: site.id,
      reference: baseUrl(site.reference, `${path}.reference`, problems),
      test: baseUrl(site.test, `${path}.test`, problems),
    };
  });
}

function urlLists(value, root, problems) {
  if (!Array.isArray(value)) {
    problems.push('urlLists: list of files expected');
    return [];
  }
  return value.map((file, index) => {
    if (!isNonEmptyString(file)) {
      problems.push(`urlLists[${index}]: file name expected`);
      return null;
    }
    const path = isAbsolute(file) ? file : resolve(root, file);
    if (!existsSync(path)) {
      problems.push(`urlLists[${index}]: ${file} not found`);
    }
    return path;
  });
}

function follow(value, problems) {
  if (!isObject(value)) {
    problems.push('follow: object {enabled, maxPages} expected');
    return { ...DEFAULTS.follow };
  }
  checkKeys(value, Object.keys(DEFAULTS.follow), 'follow.', problems);
  const result = { ...DEFAULTS.follow, ...value };
  if (typeof result.enabled !== 'boolean') {
    problems.push('follow.enabled: true or false expected');
  }
  if (!isCount(result.maxPages, 1)) {
    problems.push('follow.maxPages: whole number >= 1 expected');
  }
  return result;
}

function normalize(value, withDefaults, problems) {
  if (!Array.isArray(value)) {
    problems.push('normalize: list of rules expected');
    return [];
  }
  const rules = withDefaults ? [...DEFAULT_NORMALIZE, ...value] : value;
  const offset = withDefaults ? DEFAULT_NORMALIZE.length : 0;
  return rules.map((rule, position) => {
    const path = position < offset ? `normalize (default ${position})` : `normalize[${position - offset}]`;
    if (!isObject(rule)) {
      problems.push(`${path}: object {pattern, replace, why} expected`);
      return null;
    }
    checkKeys(rule, ['pattern', 'replace', 'field', 'side', 'why'], `${path}.`, problems);
    if (!isNonEmptyString(rule.why)) {
      problems.push(`${path}.why: every rule needs a reason`);
    }
    if (rule.replace !== undefined && typeof rule.replace !== 'string') {
      problems.push(`${path}.replace: string expected`);
    }
    if (rule.field !== undefined && !isNonEmptyString(rule.field)) {
      problems.push(`${path}.field: field name expected`);
    }
    if (rule.side !== undefined && !SIDES.includes(rule.side)) {
      problems.push(`${path}.side: "reference" or "test" expected`);
    }
    return {
      pattern: regex(rule.pattern, 'g', `${path}.pattern`, problems),
      replace: rule.replace ?? '',
      field: rule.field ?? null,
      side: rule.side ?? null,
      why: rule.why,
    };
  });
}

function request(value, problems) {
  if (!isObject(value)) {
    problems.push('request: object expected');
    return { ...DEFAULTS.request };
  }
  checkKeys(value, Object.keys(DEFAULTS.request), 'request.', problems);
  const result = { ...DEFAULTS.request, ...value };
  const minimums = { concurrency: 1, delay: 0, timeout: 1, retries: 0, abortAfterBlocked: 0 };
  for (const [key, min] of Object.entries(minimums)) {
    if (!isCount(result[key], min)) {
      problems.push(`request.${key}: whole number >= ${min} expected`);
    }
  }
  if (!isNonEmptyString(result.userAgent)) {
    problems.push('request.userAgent: string expected');
  }
  return result;
}

/**
 * Validates a parsed configuration and fills in the defaults.
 *
 * @param {unknown} raw parsed JSON
 * @param {{root: string, file?: string}} options root = project root, base of relative paths
 * @returns {object} normalised configuration
 * @throws {ConfigError} listing every problem found
 */
export function parseConfig(raw, { root, file = DEFAULT_CONFIG_FILE }) {
  const problems = [];
  if (!isObject(raw)) {
    throw new ConfigError(file, ['object expected']);
  }
  checkKeys(raw, TOP_LEVEL_KEYS, '', problems);
  const value = (key) => raw[key] ?? DEFAULTS[key];

  if (typeof value('sitemaps') !== 'boolean') {
    problems.push('sitemaps: true or false expected');
  }
  if (typeof value('normalizeDefaults') !== 'boolean') {
    problems.push('normalizeDefaults: true or false expected');
  }
  const fields = value('fields');
  if (fields !== null && (!Array.isArray(fields) || fields.length === 0 || !fields.every(isNonEmptyString))) {
    problems.push('fields: null (all fields) or a list of field names expected');
  }
  const ignore = value('ignore');
  if (!Array.isArray(ignore)) {
    problems.push('ignore: list of regular expressions expected');
  }
  if (!isNonEmptyString(value('output'))) {
    problems.push('output: directory expected');
  }

  const config = {
    file,
    root,
    sites: sites(raw.sites, problems),
    sitemaps: value('sitemaps'),
    urlLists: urlLists(value('urlLists'), root, problems),
    follow: follow(value('follow'), problems),
    ignore: Array.isArray(ignore) ? ignore.map((pattern, index) => regex(pattern, '', `ignore[${index}]`, problems)) : [],
    normalize: normalize(value('normalize'), value('normalizeDefaults') !== false, problems),
    fields,
    request: request(value('request'), problems),
    output: isNonEmptyString(value('output')) ? resolve(root, value('output')) : null,
    visual: parseVisual(raw.visual, problems),
  };

  if (problems.length) {
    throw new ConfigError(file, problems);
  }
  return config;
}

/**
 * Reads and validates the configuration file.
 *
 * @param {string} file path, relative to root
 * @param {string} root project root
 */
export function loadConfig(file = DEFAULT_CONFIG_FILE, root = process.cwd()) {
  const path = isAbsolute(file) ? file : resolve(root, file);
  if (!existsSync(path)) {
    throw new ConfigError(file, ['file not found (template: tools/site-audit/site-audit.example.json)']);
  }
  let raw;
  try {
    raw = JSON.parse(readFileSync(path, 'utf8'));
  } catch (error) {
    throw new ConfigError(file, [`invalid JSON (${error.message})`]);
  }
  return parseConfig(raw, { root, file });
}

/**
 * Restricts the configuration to one site (option --site).
 */
export function selectSite(config, id) {
  if (id === undefined) {
    return config;
  }
  const site = config.sites.find((candidate) => candidate.id === id);
  if (!site) {
    throw new ConfigError(config.file, [`--site: unknown site "${id}" (configured: ${config.sites.map((s) => s.id).join(', ')})`]);
  }
  return { ...config, sites: [site] };
}
