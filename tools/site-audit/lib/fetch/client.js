import { setTimeout as sleep } from 'node:timers/promises';
import { Gate } from './gate.js';

const MAX_REDIRECTS = 10;
// Waiting longer than this for a "Retry-After" aborts the crawl instead
const MAX_RETRY_AFTER = 60_000;
// Default wait after 429/503 without "Retry-After"
const DEFAULT_RETRY_AFTER = 5_000;
// Additional attempts after 429/503 (on top of "retries", which covers network errors and other 5xx)
const THROTTLE_RETRIES = 2;
// Responses that count as "the server blocks us"
const BLOCKING_STATUS = new Set([403, 429, 503]);
// Response headers kept in the result
const KEEP_HEADERS = ['content-type', 'x-robots-tag', 'link'];

/** The crawl must stop (server blocks or asks for too long a pause); the old snapshot stays. */
export class CrawlAbortedError extends Error {
  constructor(message) {
    super(message);
    this.name = 'CrawlAbortedError';
  }
}

/** Milliseconds from a Retry-After header (seconds or HTTP date), or null. */
export function retryAfter(value, now = Date.now()) {
  if (value === null || value === undefined || value.trim() === '') {
    return null;
  }
  if (/^\d+$/.test(value.trim())) {
    return Number(value.trim()) * 1000;
  }
  const date = Date.parse(value);
  return Number.isNaN(date) ? null : Math.max(0, date - now);
}

const describe = (error) => {
  if (error?.name === 'TimeoutError') {
    return 'timeout';
  }
  return error?.cause?.code ?? error?.cause?.message ?? error?.message ?? String(error);
};

/**
 * HTTP client of one side of one site: only GET, only below the site's origin, throttled.
 *
 * @param {object} options
 * @param {string} options.origin the only origin requests go to (also redirects)
 * @param {object} options.request request settings of the configuration
 * @param {string|null} [options.auth] Authorization header value, sent to `origin` only
 * @param {(message: string) => void} [options.log]
 */
export function createClient({ origin, request, auth = null, log = () => {} }) {
  const gate = new Gate(request.delay);
  let blocked = 0;

  const headers = { 'user-agent': request.userAgent, accept: 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8' };
  if (auth) {
    headers.authorization = auth;
  }

  /** One request incl. retries; returns the response or {error}. */
  async function attempt(url) {
    let failures = 0;
    let throttled = 0;
    for (;;) {
      await gate.pass();
      let response;
      try {
        response = await fetch(url, { headers, redirect: 'manual', signal: AbortSignal.timeout(request.timeout) });
      } catch (error) {
        if (failures++ < request.retries) {
          await sleep(1000 * 2 ** (failures - 1));
          continue;
        }
        return { error: describe(error) };
      }

      if ((response.status === 429 || response.status === 503) && throttled < THROTTLE_RETRIES) {
        const wait = retryAfter(response.headers.get('retry-after')) ?? DEFAULT_RETRY_AFTER * 2 ** throttled;
        await response.body?.cancel();
        if (wait > MAX_RETRY_AFTER) {
          throw new CrawlAbortedError(`${origin} asks to wait ${Math.round(wait / 1000)} s (HTTP ${response.status}) - try again later`);
        }
        throttled++;
        log(`${origin}: HTTP ${response.status}, pausing ${Math.round(wait / 1000)} s`);
        gate.pauseUntil(Date.now() + wait);
        continue;
      }
      if (response.status >= 500 && response.status !== 503 && failures++ < request.retries) {
        await response.body?.cancel();
        await sleep(1000 * 2 ** (failures - 1));
        continue;
      }
      return { response };
    }
  }

  async function readBody(response, as) {
    const type = response.headers.get('content-type') ?? '';
    if (as === 'buffer') {
      return Buffer.from(await response.arrayBuffer());
    }
    if (as === 'html' && /html/i.test(type)) {
      return response.text();
    }
    await response.body?.cancel();
    return null;
  }

  function track(result) {
    if (result.error || BLOCKING_STATUS.has(result.finalStatus ?? result.status)) {
      blocked++;
      if (request.abortAfterBlocked > 0 && blocked >= request.abortAfterBlocked) {
        throw new CrawlAbortedError(`${origin}: ${blocked} blocked or failed requests in a row (last: ${result.url} ${result.error ?? `HTTP ${result.finalStatus ?? result.status}`})`);
      }
    } else {
      blocked = 0;
    }
    return result;
  }

  /**
   * GET with the redirect chain followed manually (only within the origin).
   *
   * @param {string} url
   * @param {{as?: 'html'|'buffer'|'none'}} options html = body only for HTML responses
   * @returns {Promise<object>} {url, status, redirects: [{status, location}], finalUrl, finalStatus, headers, body, durationMs, error}
   */
  async function get(url, { as = 'html' } = {}) {
    const started = Date.now();
    const result = { url, status: null, redirects: [], finalUrl: url, finalStatus: null, headers: {}, body: null, durationMs: 0, error: null };
    const seen = new Set();
    let current = url;

    for (;;) {
      if (new URL(current).origin !== origin) {
        // Never leave the site: a redirect to another host is recorded, not followed
        result.finalUrl = current;
        result.error = result.redirects.length ? null : `outside ${origin}`;
        break;
      }
      if (seen.has(current) || result.redirects.length > MAX_REDIRECTS) {
        result.finalUrl = current;
        result.error = 'redirect loop';
        break;
      }
      seen.add(current);

      const { response, error } = await attempt(current);
      if (error) {
        result.finalUrl = current;
        result.error = error;
        break;
      }
      result.status ??= response.status;
      const location = response.headers.get('location');
      if (response.status >= 300 && response.status < 400 && location) {
        await response.body?.cancel();
        const next = new URL(location, current).href;
        result.redirects.push({ status: response.status, location: next });
        current = next;
        continue;
      }
      result.finalUrl = current;
      result.finalStatus = response.status;
      for (const name of KEEP_HEADERS) {
        const value = response.headers.get(name);
        if (value !== null) {
          result.headers[name] = value;
        }
      }
      try {
        result.body = await readBody(response, as);
      } catch (bodyError) {
        result.error = describe(bodyError);
      }
      break;
    }
    result.durationMs = Date.now() - started;
    return track(result);
  }

  return {
    get,
    gate,
    /** Applies a Crawl-delay (seconds) from robots.txt. */
    crawlDelay(seconds) {
      gate.slowDown(seconds * 1000);
    },
  };
}
