import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, describe, it } from 'node:test';
import { EXIT_ERROR, EXIT_OK, USAGE, UsageError, main, parseArguments } from '../lib/cli.js';
import { VERSION } from '../lib/version.js';

const root = mkdtempSync(join(tmpdir(), 'site-audit-cli-'));
after(() => rmSync(root, { recursive: true, force: true }));

/** Runs main() and collects its output. */
async function run(argv) {
  const out = [];
  const err = [];
  const code = await main(argv, { root, stdout: (text) => out.push(text), stderr: (text) => err.push(text) });
  return { code, stdout: out.join('\n'), stderr: err.join('\n') };
}

describe('parseArguments', () => {
  it('parses commands, sides and options', () => {
    assert.deepEqual(parseArguments(['crawl', 'reference']), {
      command: 'crawl',
      side: 'reference',
      options: { config: 'config/site-audit.json' },
    });
    assert.deepEqual(parseArguments(['compare', '--site', 'main', '--config', 'x.json']), {
      command: 'compare',
      side: null,
      options: { config: 'x.json', site: 'main' },
    });
    assert.equal(parseArguments(['crawl', 'test', '--limit', '20']).options.limit, 20);
  });

  it('parses the screenshot options', () => {
    assert.deepEqual(parseArguments(['shoot', 'test', '--page', '/de/', '--viewport', 'mobile']).options, {
      config: 'config/site-audit.json',
      page: '/de/',
      viewport: 'mobile',
    });
    assert.equal(parseArguments(['shoot', 'reference', '--all', '--limit', '5']).options.all, true);
    assert.throws(() => parseArguments(['crawl', 'test', '--all']), /--all: only for shoot and visual run/);
    assert.equal(parseArguments(['visual']).command, 'visual');
    assert.deepEqual(parseArguments(['visual', 'run', '--viewport', 'mobile']), {
      command: 'visual run',
      side: null,
      options: { config: 'config/site-audit.json', viewport: 'mobile' },
    });
    assert.throws(() => parseArguments(['visual', '--page', '/de/']), /--page: only for shoot and visual run/);
    assert.throws(() => parseArguments(['visual', 'test']), /unexpected argument "test"/);
    assert.throws(() => parseArguments(['shoot', 'test', '--page', 'de/']), /--page: path with a leading slash/);
    assert.throws(() => parseArguments(['shoot', 'test', '--page', '/de/', '--all']), /exclude each other/);
    assert.throws(() => parseArguments(['shoot']), /side "reference" or "test" expected/);
  });

  it('rejects wrong input', () => {
    const cases = [
      [[], /command missing/],
      [['audit'], /unknown command "audit"/],
      [['crawl'], /side "reference" or "test" expected/],
      [['crawl', 'live'], /side "reference" or "test" expected/],
      [['compare', 'test'], /unexpected argument "test"/],
      [['crawl', 'test', 'more'], /unexpected argument "more"/],
      [['crawl', 'test', '--limit', '0'], /--limit: whole number/],
      [['crawl', 'test', '--limit', '2x'], /--limit: whole number/],
      [['run', '--unknown'], /Unknown option/],
    ];
    for (const [argv, message] of cases) {
      assert.throws(() => parseArguments(argv), (error) => error instanceof UsageError && message.test(error.message), argv.join(' '));
    }
  });
});

describe('main', () => {
  it('prints help and version', async () => {
    assert.deepEqual(await run(['--help']), { code: EXIT_OK, stdout: USAGE, stderr: '' });
    assert.deepEqual(await run(['-v']), { code: EXIT_OK, stdout: VERSION, stderr: '' });
  });

  it('prints the usage on wrong arguments', async () => {
    const result = await run(['crawl']);
    assert.equal(result.code, EXIT_ERROR);
    assert.match(result.stderr, /^Error: crawl: side .*\n\nsite-audit /s);
  });

  it('stops with an error when the configuration is missing or invalid', async () => {
    const missing = await run(['compare']);
    assert.equal(missing.code, EXIT_ERROR);
    assert.match(missing.stderr, /config\/site-audit\.json:\n {2}- file not found/);

    writeFileSync(join(root, 'invalid.json'), JSON.stringify({ sites: [] }));
    const invalid = await run(['compare', '--config', 'invalid.json']);
    assert.equal(invalid.code, EXIT_ERROR);
    assert.match(invalid.stderr, /sites: at least one site/);
  });

  it('rejects an unknown site before running the command', async () => {
    writeFileSync(join(root, 'valid.json'), JSON.stringify({ sites: [{ id: 'main', reference: 'https://a.org', test: 'https://b.org' }] }));
    const result = await run(['crawl', 'test', '--config', 'valid.json', '--site', 'shop']);
    assert.equal(result.code, EXIT_ERROR);
    assert.match(result.stderr, /unknown site "shop"/);
  });

  it('compare asks for the missing snapshots', async () => {
    const result = await run(['compare', '--config', 'valid.json']);
    assert.equal(result.code, EXIT_ERROR);
    assert.equal(result.stderr, 'Error: no reference snapshot in var/site-audit - run "crawl reference" first');
  });
});
