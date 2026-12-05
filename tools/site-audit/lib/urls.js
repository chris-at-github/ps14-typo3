// URL helpers. A page is identified by its key: the path below the site's base URL (with a leading slash) plus the
// query string, e.g. base "https://example.org/" and URL "https://example.org/de/a/?p=2" give "/de/a/?p=2". The same
// key on the reference and the test side means the same page.

// Extensions of files that are no HTML pages (not followed as links)
const FILE_EXTENSION = /\.(?:pdf|zip|gz|rar|7z|docx?|xlsx?|pptx?|odt|ods|csv|txt|xml|json|jpe?g|png|gif|svg|webp|avif|ico|bmp|tiff?|mp3|mp4|m4v|mov|webm|ogg|wav|woff2?|ttf|otf|eot|css|js|map)$/i;

/**
 * Absolute http(s) URL without fragment, or null.
 *
 * @param {string} value
 * @param {string} [from] URL the value is relative to
 */
export function cleanUrl(value, from) {
  if (typeof value !== 'string' || value.trim() === '') {
    return null;
  }
  let url;
  try {
    url = new URL(value.trim(), from);
  } catch {
    return null;
  }
  if (url.protocol !== 'http:' && url.protocol !== 'https:') {
    return null;
  }
  url.hash = '';
  return url.href;
}

/**
 * Key of a URL below a base URL, or null if it lies outside.
 *
 * @param {string} url absolute URL
 * @param {string} base base URL ending with a slash
 */
export function pathKey(url, base) {
  const target = new URL(url);
  const root = new URL(base);
  if (target.origin !== root.origin) {
    return null;
  }
  // The base itself without trailing slash ("https://example.org/de") belongs to the site as well
  const basePath = root.pathname;
  let path = target.pathname;
  if (`${path}/` === basePath) {
    path = basePath;
  }
  if (!path.startsWith(basePath)) {
    return null;
  }
  return `/${path.slice(basePath.length)}${target.search}`;
}

/** Absolute URL of a key on a side. */
export function urlFor(key, base) {
  return new URL(key.slice(1), base).href;
}

/** True if the URL obviously points to a file, not to an HTML page. */
export function isFile(url) {
  return FILE_EXTENSION.test(new URL(url).pathname);
}

/**
 * Finds the site and key of a URL by the reference and test bases of all sites.
 *
 * @param {string} url absolute URL
 * @param {{id: string, reference: string, test: string}[]} sites
 * @returns {{site: object, side: string, key: string}|null}
 */
export function locate(url, sites) {
  // Longest base first, so "https://example.org/shop/" wins over "https://example.org/"
  const candidates = sites
    .flatMap((site) => [
      { site, side: 'reference', base: site.reference },
      { site, side: 'test', base: site.test },
    ])
    .sort((a, b) => b.base.length - a.base.length);
  for (const { site, side, base } of candidates) {
    const key = pathKey(url, base);
    if (key !== null) {
      return { site, side, key };
    }
  }
  return null;
}
