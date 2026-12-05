/**
 * Reads the parts of a robots.txt site-audit needs: the Sitemap lines and the Crawl-delay that applies to us.
 *
 * A record is a run of User-agent lines followed by its rules. A record naming our agent wins over "*".
 *
 * @param {string} text
 * @param {string} agent product token of our user agent, e.g. "ps14-site-audit"
 * @returns {{sitemaps: string[], crawlDelay: number|null}} crawlDelay in seconds
 */
export function parseRobots(text, agent) {
  const sitemaps = [];
  const delay = { specific: null, wildcard: null };
  const token = agent.toLowerCase();
  let agents = [];
  let rulesStarted = false;

  for (const rawLine of String(text).split(/\r?\n/)) {
    const line = rawLine.replace(/#.*/, '').trim();
    const separator = line.indexOf(':');
    if (separator < 1) {
      continue;
    }
    const field = line.slice(0, separator).trim().toLowerCase();
    const value = line.slice(separator + 1).trim();

    if (field === 'sitemap') {
      if (value) {
        sitemaps.push(value);
      }
      continue;
    }
    if (field === 'user-agent') {
      if (rulesStarted) {
        agents = [];
        rulesStarted = false;
      }
      agents.push(value.toLowerCase());
      continue;
    }
    rulesStarted = true;
    if (field !== 'crawl-delay') {
      continue;
    }
    const seconds = Number.parseFloat(value.replace(',', '.'));
    if (!Number.isFinite(seconds) || seconds < 0) {
      continue;
    }
    if (agents.some((name) => name !== '*' && name !== '' && token.startsWith(name))) {
      delay.specific = seconds;
    } else if (agents.includes('*')) {
      delay.wildcard = seconds;
    }
  }
  return { sitemaps, crawlDelay: delay.specific ?? delay.wildcard };
}
