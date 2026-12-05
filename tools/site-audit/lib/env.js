import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { parseEnv } from 'node:util';

/** Name of the variable holding "user:password" for HTTP Basic Auth of a side. */
export const authVariable = (side) => `SITE_AUDIT_AUTH_${side.toUpperCase()}`;

/**
 * HTTP Basic Auth header value for a side, or null.
 *
 * Read from the environment, else from the project's .env (gitignored). Only the SITE_AUDIT_AUTH_* keys are taken
 * from the file; nothing else of it is used. The value is never logged or written to a snapshot.
 *
 * @param {'reference'|'test'} side
 * @param {string} root project root
 * @param {NodeJS.ProcessEnv} env
 */
export function basicAuth(side, root, env = process.env) {
  const name = authVariable(side);
  let value = env[name];
  if (value === undefined) {
    const file = join(root, '.env');
    if (existsSync(file)) {
      value = parseEnv(readFileSync(file, 'utf8'))[name];
    }
  }
  if (value === undefined || value === '') {
    return null;
  }
  if (!value.includes(':')) {
    throw new Error(`${name}: "user:password" expected`);
  }
  return `Basic ${Buffer.from(value).toString('base64')}`;
}
