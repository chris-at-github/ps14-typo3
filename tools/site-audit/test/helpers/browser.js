import { PNG } from 'pngjs';

/** Reason to skip browser tests, or false if Chromium is available (DDEV web container). */
export const noBrowser = await (async () => {
  try {
    const { chromium } = await import('playwright');
    const browser = await chromium.launch();
    await browser.close();
    return false;
  } catch {
    return 'Playwright or Chromium is not available (run the tests in the DDEV web container)';
  }
})();

/** A PNG of one colour. */
export function solidPng(width, height, [red, green, blue]) {
  const png = new PNG({ width, height });
  for (let index = 0; index < png.data.length; index += 4) {
    png.data[index] = red;
    png.data[index + 1] = green;
    png.data[index + 2] = blue;
    png.data[index + 3] = 255;
  }
  return PNG.sync.write(png);
}

/** Colour [r, g, b] of a pixel of a decoded PNG. */
export function pixel(png, x, y) {
  const index = (png.width * y + x) * 4;
  return [png.data[index], png.data[index + 1], png.data[index + 2]];
}
