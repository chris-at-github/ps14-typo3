// Chromium via Playwright: browser, one context per side and viewport, screenshots of single pages.
// Playwright is loaded only here and only on demand, so crawl and compare run without it.

import { mkdirSync } from 'node:fs';
import { dirname } from 'node:path';

// Colour of masked areas: rare in designs, so a mask stands out in the images
export const MASK_COLOR = '#FF00FF';

// Keeps the page still while it is scrolled and captured; CSS animations are stopped by the screenshot itself
const STABILIZE_CSS = `*, *::before, *::after {
  transition: none !important;
  scroll-behavior: auto !important;
}`;

/** Starts Chromium; the error explains what is missing. */
export async function launchBrowser() {
  let playwright;
  try {
    playwright = await import('playwright');
  } catch (error) {
    throw new Error('Playwright is not installed - run "npm install" (devDependency "playwright")', { cause: error });
  }
  try {
    return await playwright.chromium.launch();
  } catch (error) {
    throw new Error(
      `Chromium could not be started (${shortError(error)}) - it comes with the DDEV web image (.ddev/web-build/Dockerfile.playwright, "ddev restart" after a change)`,
      { cause: error },
    );
  }
}

/** User agent of the browser plus the one of site-audit, so the visits can be filtered from statistics. */
export async function userAgent(browser, suffix) {
  const page = await browser.newPage();
  try {
    return `${await page.evaluate(() => globalThis.navigator.userAgent)} ${suffix}`;
  } finally {
    await page.close();
  }
}

/**
 * Browser context of one side and viewport.
 *
 * @param {import('playwright').Browser} browser
 * @param {{base: string, viewport: {width: number, height: number}, credentials: object|null, cookies: object[], userAgent: string}} options
 */
export async function openContext(browser, { base, viewport, credentials, cookies, userAgent }) {
  const origin = new URL(base).origin;
  const context = await browser.newContext({
    viewport,
    deviceScaleFactor: 1,
    reducedMotion: 'reduce',
    userAgent,
    // Chromium does not trust the local CA of DDEV; certificates of every other host are checked
    ignoreHTTPSErrors: new URL(base).hostname.endsWith('.ddev.site'),
    httpCredentials: credentials ? { ...credentials, origin } : undefined,
  });
  if (cookies.length) {
    await context.addCookies(cookies.map((cookie) => ({ ...cookie, url: origin })));
  }
  return context;
}

/**
 * Prepares a loaded page for a screenshot: hides elements, loads lazy images by scrolling through the page, waits
 * for fonts, images and network.
 */
async function settle(page, { hide, maxHeight, timeout, delay }) {
  const hidden = hide.map((css) => `${css} { visibility: hidden !important; }`).join('\n');
  await page.addStyleTag({ content: `${STABILIZE_CSS}\n${hidden}` });
  await page.evaluate(
    async ({ limit, wait }) => {
      const document = globalThis.document;
      const window = globalThis.window;
      const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
      document.querySelectorAll('img[loading="lazy"]').forEach((image) => {
        image.loading = 'eager';
      });
      for (let y = 0; y < Math.min(document.documentElement.scrollHeight, limit); y += window.innerHeight) {
        window.scrollTo(0, y);
        await pause(100);
      }
      window.scrollTo(0, 0);
      await document.fonts.ready;
      const images = [...document.images]
        .filter((image) => !image.complete)
        .map(
          (image) =>
            new Promise((resolve) => {
              image.addEventListener('load', resolve, { once: true });
              image.addEventListener('error', resolve, { once: true });
            }),
        );
      await Promise.race([Promise.all(images), pause(wait)]);
    },
    { limit: maxHeight, wait: Math.min(timeout, 10000) },
  );
  await page.waitForLoadState('networkidle', { timeout: Math.min(timeout, 5000) }).catch(() => {});
  if (delay > 0) {
    await page.waitForTimeout(delay);
  }
}

/** Runs the steps of a scenario; an error names the failing step. */
async function runSteps(page, steps, { timeout, delay }) {
  const limit = Math.min(timeout, 10000);
  for (const [index, step] of steps.entries()) {
    try {
      switch (step.action) {
        case 'click':
          await page.locator(step.selector).first().click({ timeout: limit });
          break;
        case 'hover':
          await page.locator(step.selector).first().hover({ timeout: limit });
          break;
        case 'waitFor':
          await page.locator(step.selector).first().waitFor({ state: 'visible', timeout: limit });
          break;
        case 'scroll':
          await page.locator(step.selector).first().scrollIntoViewIfNeeded({ timeout: limit });
          break;
        case 'press':
          await page.keyboard.press(step.key);
          break;
        default:
          await page.waitForTimeout(step.ms);
      }
    } catch (error) {
      const argument = step.selector ?? step.key ?? step.ms;
      throw new Error(`step ${index + 1} (${step.action} ${argument}): ${shortError(error)}`, { cause: error });
    }
  }
  if (steps.length && delay > 0) {
    await page.waitForTimeout(delay);
  }
}

/** First line of an error message, without Playwright's call log. */
export const shortError = (error) => String(error?.message ?? error).split('\n')[0];

/**
 * Loads a page, runs the steps of a scenario and saves a screenshot of the target: the whole page ("page"), the
 * visible part ("viewport") or the first element matching a selector.
 *
 * @param {import('playwright').BrowserContext} context
 * @param {{url: string, file: string, viewport: object, hide: string[], mask: string[], maxHeight: number, timeout: number, delay: number, steps?: object[], target?: string}} shot
 * @returns {Promise<object>} record of the shot (status, final URL, size, error)
 */
export async function capture(context, { url, file, viewport, hide, mask, maxHeight, timeout, delay, steps = [], target = 'page' }) {
  const started = Date.now();
  const record = { status: null, finalUrl: null, width: null, height: null, pageHeight: null, truncated: false, error: null, durationMs: 0 };
  const page = await context.newPage();
  try {
    const response = await page.goto(url, { waitUntil: 'load', timeout });
    record.status = response?.status() ?? null;
    record.finalUrl = page.url();
    await settle(page, { hide, maxHeight, timeout, delay });
    await runSteps(page, steps, { timeout, delay });

    record.pageHeight = await page.evaluate(() => globalThis.document.documentElement.scrollHeight);
    record.truncated = record.pageHeight > maxHeight;
    mkdirSync(dirname(file), { recursive: true });
    const options = {
      path: file,
      animations: 'disabled',
      caret: 'hide',
      scale: 'css',
      mask: mask.map((css) => page.locator(css)),
      maskColor: MASK_COLOR,
      fullPage: true,
      timeout,
    };
    let image;
    if (target === 'page') {
      if (record.truncated) {
        // With fullPage the clip is measured on the whole page, not on the viewport
        options.clip = { x: 0, y: 0, width: viewport.width, height: maxHeight };
      }
      image = await page.screenshot(options);
    } else if (target === 'viewport') {
      record.truncated = false;
      image = await page.screenshot({ ...options, fullPage: false });
    } else {
      // Cut the element out of the whole page at scroll position 0, like a page shot: an element screenshot would
      // scroll to the element, and a sticky header would land in the image depending on the scroll position
      await page.evaluate(() => globalThis.window.scrollTo(0, 0));
      if (delay > 0) {
        await page.waitForTimeout(delay);
      }
      const box = await page.locator(target).first().boundingBox();
      if (!box || box.width < 1 || box.height < 1) {
        throw new Error(`target ${target}: element not found or not visible`);
      }
      const top = Math.max(0, Math.floor(box.y));
      const height = Math.ceil(box.y + box.height) - top;
      record.truncated = height > maxHeight;
      const left = Math.max(0, Math.floor(box.x));
      options.clip = { x: left, y: top, width: Math.ceil(box.x + box.width) - left, height: Math.min(height, maxHeight) };
      image = await page.screenshot(options);
    }
    // PNG header: width and height as 32 bit big endian at byte 16 and 20
    record.width = image.readUInt32BE(16);
    record.height = image.readUInt32BE(20);
  } catch (error) {
    record.error = shortError(error);
  } finally {
    await page.close();
    record.durationMs = Date.now() - started;
  }
  return record;
}
