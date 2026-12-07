import { writeFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import { parseArgs } from 'node:util';
import { compare } from './analyse/compare.js';
import { ConfigError, DEFAULT_CONFIG_FILE, SIDES, loadConfig, selectSite } from './config.js';
import { crawl } from './crawl.js';
import { CrawlAbortedError } from './fetch/client.js';
import { renderMarkdown } from './report/markdown.js';
import { VisualError, manifestFile, readManifest, shoot, visualDirectory } from './shoot.js';
import { readSnapshot, snapshotFile, writeJson } from './snapshot.js';
import { VERSION } from './version.js';

// Exit codes: no differences / open differences / error
export const EXIT_OK = 0;
export const EXIT_DIFFERENCES = 1;
export const EXIT_ERROR = 2;

export const USAGE = `site-audit ${VERSION} - crawl a reference and a test site and compare them

Usage:
  site-audit crawl reference|test   crawl one side, write <output>/<side>.json
  site-audit compare                compare both snapshots, write the report
  site-audit run                    crawl test, then compare (reference stays frozen)
  site-audit shoot reference|test   take screenshots of one side, write <output>/visual/<side>.json
  site-audit visual                 compare the screenshots, write <output>/visual/report.{md,html,json}
  site-audit visual run             shoot test, then visual (reference stays frozen)

Options:
  --config <file>   configuration (default: ${DEFAULT_CONFIG_FILE})
  --site <id>       only this site
  --limit <n>       crawl or shoot at most n pages per site (trial run)
  --all             shoot, visual run: every HTML page of the reference snapshot instead of visual.pages
  --page <path>     shoot, visual run: only this page, e.g. /de/ (adds to the earlier shots)
  --viewport <name> shoot, visual run: only this viewport (adds to the earlier shots)
  -h, --help        show this help
  -v, --version     show the version

Exit codes: ${EXIT_OK} = no differences, ${EXIT_DIFFERENCES} = differences, ${EXIT_ERROR} = error`;

export class UsageError extends Error {
  constructor(message) {
    super(message);
    this.name = 'UsageError';
  }
}

/** Expected failure: the message is enough, no stack trace. */
export class CommandError extends Error {
  constructor(message) {
    super(message);
    this.name = 'CommandError';
  }
}

const COMMANDS = {
  crawl: { sides: true, visual: false },
  compare: { sides: false, visual: false },
  run: { sides: false, visual: false },
  shoot: { sides: true, visual: true },
  visual: { sides: false, visual: true, sub: ['run'] },
};

// Options that only the screenshot commands know
const VISUAL_OPTIONS = ['all', 'page', 'viewport'];

/**
 * @param {string[]} argv arguments without node and script
 * @returns {{command: string, side: string|null, options: {config: string, site?: string, limit?: number}}}
 */
export function parseArguments(argv) {
  let parsed;
  try {
    parsed = parseArgs({
      args: argv,
      allowPositionals: true,
      options: {
        config: { type: 'string', default: DEFAULT_CONFIG_FILE },
        site: { type: 'string' },
        limit: { type: 'string' },
        all: { type: 'boolean' },
        page: { type: 'string' },
        viewport: { type: 'string' },
        help: { type: 'boolean', short: 'h' },
        version: { type: 'boolean', short: 'v' },
      },
    });
  } catch (error) {
    throw new UsageError(error.message);
  }
  const { values, positionals } = parsed;
  if (values.help) {
    return { command: 'help', side: null, options: values };
  }
  if (values.version) {
    return { command: 'version', side: null, options: values };
  }

  const [command, side = null, ...rest] = positionals;
  if (command === undefined) {
    throw new UsageError('command missing');
  }
  if (!Object.hasOwn(COMMANDS, command)) {
    throw new UsageError(`unknown command "${command}"`);
  }
  if (COMMANDS[command].sides && !SIDES.includes(side)) {
    throw new UsageError(`${command}: side "reference" or "test" expected`);
  }
  const sub = COMMANDS[command].sub?.includes(side) ? side : null;
  if (!COMMANDS[command].sides && side !== null && sub === null) {
    throw new UsageError(`${command}: unexpected argument "${side}"`);
  }
  if (rest.length) {
    throw new UsageError(`unexpected argument "${rest[0]}"`);
  }

  const options = { config: values.config };
  if (values.site !== undefined) {
    options.site = values.site;
  }
  if (values.limit !== undefined) {
    if (!/^[1-9]\d*$/.test(values.limit)) {
      throw new UsageError('--limit: whole number >= 1 expected');
    }
    options.limit = Number(values.limit);
  }
  for (const name of VISUAL_OPTIONS) {
    if (values[name] === undefined) {
      continue;
    }
    if (!COMMANDS[command].visual || (command === 'visual' && sub === null)) {
      throw new UsageError(`--${name}: only for shoot and visual run`);
    }
    options[name] = values[name];
  }
  if (options.page !== undefined && !options.page.startsWith('/')) {
    throw new UsageError('--page: path with a leading slash expected, e.g. /de/');
  }
  if (options.page !== undefined && options.all) {
    throw new UsageError('--page and --all exclude each other');
  }
  if (sub !== null) {
    return { command: `${command} ${sub}`, side: null, options };
  }
  return { command, side, options };
}

const shown = (config, path) => relative(config.root, path) || '.';

async function crawlSide({ config, side, options, stdout }) {
  await crawl(config, side, { limit: options.limit, log: stdout });
  stdout(`Snapshot written: ${shown(config, snapshotFile(config.output, side))}`);
  return EXIT_OK;
}

async function compareSides({ config, stdout }) {
  const snapshots = {};
  for (const side of SIDES) {
    snapshots[side] = readSnapshot(config.output, side);
    if (!snapshots[side]) {
      throw new CommandError(`no ${side} snapshot in ${shown(config, config.output)} - run "crawl ${side}" first`);
    }
  }
  const report = compare(config, snapshots.reference, snapshots.test);
  const markdown = join(config.output, 'report.md');
  writeJson(join(config.output, 'report.json'), report);
  writeFileSync(markdown, renderMarkdown(report));

  const { summary } = report;
  stdout(
    `Compared: ${summary.missing} missing, ${summary.status} status/redirect, ${summary.changed} changed, ` +
      `${summary.onlyTest} only in test, ${summary.notCrawled} not crawled, ${summary.matched} matched, ${summary.ignored} ignored`,
  );
  if (report.fieldsCompared === 0) {
    stdout('Note: fields were not compared, the snapshots hold status and redirects only.');
  }
  stdout(`Report: ${shown(config, markdown)} (all data: report.json)`);
  return report.open > 0 ? EXIT_DIFFERENCES : EXIT_OK;
}

async function shootSide({ config, side, options, stdout }) {
  const manifest = await shoot(config, side, { ...options, log: stdout });
  const shots = Object.values(manifest.sites).flatMap((site) => Object.values(site.shots));
  const failed = shots.filter((shot) => shot.error).length;
  stdout(`Screenshots: ${shots.length - failed} taken, ${failed} failed`);
  stdout(`Manifest written: ${shown(config, manifestFile(config.output, side))}`);
  return EXIT_OK;
}

async function compareScreenshots({ config, stdout }) {
  if (!config.visual) {
    throw new CommandError(`${config.file}: no section "visual" - see tools/site-audit/site-audit.example.json`);
  }
  const directory = visualDirectory(config.output);
  const manifests = {};
  for (const side of SIDES) {
    manifests[side] = readManifest(config.output, side);
    if (!manifests[side]) {
      throw new CommandError(`no ${side} screenshots in ${shown(config, directory)} - run "shoot ${side}" first`);
    }
  }
  // Loaded on demand: crawl and compare work without the image packages (pixelmatch, pngjs)
  const [{ compareVisual }, { renderVisualHtml }, { renderVisualMarkdown }] = await Promise.all([
    import('./analyse/visual.js'),
    import('./report/visual-html.js'),
    import('./report/visual-markdown.js'),
  ]);
  const report = compareVisual(config, manifests.reference, manifests.test, directory);
  writeJson(join(directory, 'report.json'), report);
  writeFileSync(join(directory, 'report.md'), renderVisualMarkdown(report));
  writeFileSync(join(directory, 'report.html'), renderVisualHtml(report));

  const { summary } = report;
  stdout(
    `Compared: ${summary.error} errors, ${summary.status} status, ${summary.height} height, ${summary.changed} changed, ` +
      `${summary.unpaired} one side only, ${summary.matched} matched`,
  );
  if (report.browsersDiffer) {
    stdout(`Warning: browser versions differ (${report.reference.browser} / ${report.test.browser})`);
  }
  stdout(`Report: ${shown(config, join(directory, 'report.html'))} (also report.md, report.json)`);
  return report.open > 0 ? EXIT_DIFFERENCES : EXIT_OK;
}

const handlers = {
  crawl: crawlSide,
  shoot: shootSide,
  visual: compareScreenshots,
  async 'visual run'(context) {
    await shootSide({ ...context, side: 'test' });
    return compareScreenshots(context);
  },
  compare: compareSides,
  async run(context) {
    await crawlSide({ ...context, side: 'test' });
    return compareSides(context);
  },
};

/**
 * Runs the CLI and returns the exit code.
 *
 * @param {string[]} argv
 * @param {{root?: string, stdout?: (text: string) => void, stderr?: (text: string) => void}} io
 */
export async function main(argv, { root = process.cwd(), stdout = console.log, stderr = console.error } = {}) {
  let parsed;
  try {
    parsed = parseArguments(argv);
  } catch (error) {
    if (error instanceof UsageError) {
      stderr(`Error: ${error.message}\n\n${USAGE}`);
      return EXIT_ERROR;
    }
    throw error;
  }

  if (parsed.command === 'help') {
    stdout(USAGE);
    return EXIT_OK;
  }
  if (parsed.command === 'version') {
    stdout(VERSION);
    return EXIT_OK;
  }

  try {
    const config = selectSite(loadConfig(parsed.options.config, root), parsed.options.site);
    return await handlers[parsed.command]({ config, side: parsed.side, options: parsed.options, stdout, stderr });
  } catch (error) {
    if (error instanceof ConfigError || error instanceof CommandError || error instanceof CrawlAbortedError || error instanceof VisualError) {
      stderr(`Error: ${error.message}`);
      return EXIT_ERROR;
    }
    stderr(`Error: ${error.stack ?? error}`);
    return EXIT_ERROR;
  }
}
