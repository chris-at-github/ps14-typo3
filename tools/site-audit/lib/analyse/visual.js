import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';

// Categories per shot, most severe first:
//   error     a side has no image (load or screenshot failed, file missing, widths differ)
//   status    both images exist, the HTTP status differs (e.g. 200 -> 404)
//   height    the page height differs; the pixels are compared over the common height
//   changed   same height, more than maxDiffRatio of the pixels differ
//   unpaired  shot on one side only (not shot on the other, e.g. --limit, --page, other viewports)
//   matched   no difference beyond the tolerance
export const VISUAL_CATEGORIES = ['error', 'status', 'height', 'changed', 'unpaired', 'matched'];

// Categories that count as open differences (exit code 1)
export const VISUAL_OPEN_CATEGORIES = ['error', 'status', 'height', 'changed'];

// Colour of differing pixels in the diff image
const DIFF_COLOR = [255, 0, 0];

function readPng(directory, file) {
  const path = join(directory, file);
  if (!existsSync(path)) {
    throw new Error(`image ${file} not found`);
  }
  return PNG.sync.read(readFileSync(path));
}

/** Top `height` rows of an image (same width). */
function crop(png, height) {
  if (png.height === height) {
    return png.data;
  }
  return png.data.subarray(0, png.width * height * 4);
}

/**
 * Compares two images pixel by pixel over their common height.
 *
 * @returns {{diffPixels: number, ratio: number, diff: {width: number, height: number, data: Buffer}}}
 */
export function diffImages(reference, test, { threshold }) {
  if (reference.width !== test.width) {
    throw new Error(`widths differ (${reference.width} px / ${test.width} px)`);
  }
  const { width } = reference;
  const height = Math.min(reference.height, test.height);
  // A plain buffer, not "new PNG()": pngjs keeps the buffer of every PNG it constructs alive (in a run over 588 pages
  // the process grew to 12 GB); PNG.sync.write() takes {width, height, data} as well
  const diff = { width, height, data: Buffer.alloc(width * height * 4) };
  const diffPixels = pixelmatch(crop(reference, height), crop(test, height), diff.data, width, height, {
    threshold,
    alpha: 0.2,
    diffColor: DIFF_COLOR,
    diffColorAlt: DIFF_COLOR,
  });
  return { diffPixels, ratio: width * height ? diffPixels / (width * height) : 0, diff };
}

/** Compares one shot of both sides; writes the diff image of a difference. */
function compareShot({ id, ref, test, directory, diffFile, visual }) {
  const result = {
    id,
    key: (ref ?? test).key,
    viewport: (ref ?? test).viewport,
    scenario: (ref ?? test).scenario ?? null,
    category: 'matched',
    urls: { reference: ref?.url ?? null, test: test?.url ?? null },
    status: { reference: ref?.status ?? null, test: test?.status ?? null },
    heights: { reference: ref?.height ?? null, test: test?.height ?? null },
    truncated: Boolean(ref?.truncated || test?.truncated),
    files: { reference: ref?.file ?? null, test: test?.file ?? null, diff: null },
    diffPixels: null,
    ratio: null,
    error: null,
  };
  if (!ref || !test) {
    result.category = 'unpaired';
    return result;
  }
  if (ref.error || test.error || !ref.file || !test.file) {
    result.category = 'error';
    result.error = [ref.error && `reference: ${ref.error}`, test.error && `test: ${test.error}`].filter(Boolean).join('; ') || 'image missing';
    return result;
  }

  let compared;
  try {
    compared = diffImages(readPng(directory, ref.file), readPng(directory, test.file), visual);
  } catch (error) {
    result.category = 'error';
    result.error = error.message;
    return result;
  }
  result.diffPixels = compared.diffPixels;
  result.ratio = compared.ratio;
  if (ref.status !== test.status) {
    result.category = 'status';
  } else if (ref.height !== test.height) {
    result.category = 'height';
  } else if (compared.ratio > visual.maxDiffRatio) {
    result.category = 'changed';
  }
  if (result.category !== 'matched' && compared.diffPixels > 0) {
    const path = join(directory, diffFile);
    mkdirSync(join(path, '..'), { recursive: true });
    writeFileSync(path, PNG.sync.write(compared.diff));
    result.files.diff = diffFile;
  }
  return result;
}

const emptySummary = () => Object.fromEntries(VISUAL_CATEGORIES.map((category) => [category, 0]));

/** Severity first, then the share of differing pixels, then the path. */
function bySeverity(a, b) {
  return (
    VISUAL_CATEGORIES.indexOf(a.category) - VISUAL_CATEGORIES.indexOf(b.category) ||
    (b.ratio ?? 0) - (a.ratio ?? 0) ||
    a.key.localeCompare(b.key) ||
    a.id.localeCompare(b.id)
  );
}

/**
 * Compares the screenshots of the reference and the test manifest. Diff images go to <directory>/diff/; diff images
 * of an earlier comparison are removed first.
 *
 * @param {object} config
 * @param {object} reference manifest of the reference
 * @param {object} test manifest of the test
 * @param {string} directory visual directory (base of the file paths in the manifests)
 */
export function compareVisual(config, reference, test, directory) {
  rmSync(join(directory, 'diff'), { recursive: true, force: true });
  const report = {
    createdAt: new Date().toISOString(),
    reference: { createdAt: reference.createdAt, tool: reference.tool, browser: reference.browser },
    test: { createdAt: test.createdAt, tool: test.tool, browser: test.browser },
    browsersDiffer: reference.browser !== test.browser,
    tolerance: { threshold: config.visual.threshold, maxDiffRatio: config.visual.maxDiffRatio },
    sites: [],
  };

  for (const site of config.sites) {
    const refSite = reference.sites?.[site.id];
    const testSite = test.sites?.[site.id];
    const summary = emptySummary();
    if (!refSite || !testSite) {
      report.sites.push({ id: site.id, error: `no ${refSite ? 'test' : 'reference'} screenshots of this site`, summary, shots: [] });
      continue;
    }
    const ids = [...new Set([...Object.keys(refSite.shots), ...Object.keys(testSite.shots)])];
    const shots = ids.map((id) => {
      const ref = refSite.shots[id];
      const testShot = testSite.shots[id];
      const file = (ref ?? testShot).file?.split('/').slice(2).join('/') ?? `${id.replace(/[^a-z0-9._-]+/gi, '_')}.png`;
      return compareShot({ id, ref, test: testShot, directory, diffFile: `diff/${site.id}/${file}`, visual: config.visual });
    });
    shots.sort(bySeverity);
    shots.forEach((shot) => summary[shot.category]++);
    report.sites.push({
      id: site.id,
      reference: refSite.base,
      test: testSite.base,
      shot: { reference: Object.keys(refSite.shots).length, test: Object.keys(testSite.shots).length },
      limited: { reference: Boolean(refSite.limited), test: Boolean(testSite.limited) },
      summary,
      shots,
    });
  }

  report.summary = emptySummary();
  report.sites.forEach((site) => Object.entries(site.summary).forEach(([category, count]) => (report.summary[category] += count)));
  report.open = VISUAL_OPEN_CATEGORIES.reduce((total, category) => total + report.summary[category], 0);
  return report;
}
