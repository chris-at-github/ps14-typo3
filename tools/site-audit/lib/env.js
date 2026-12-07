import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { parseEnv } from 'node:util';

/** Name of the variable holding "user:password" for HTTP Basic Auth of a side. */
export const authVariable = (side) => `SITE_AUDIT_AUTH_${side.toUpperCase()}`;

/**
 * HTTP Basic Auth credentials of a side, or null.
 *
 * Read from the environment, else from the project's .env (gitignored). Only the SITE_AUDIT_AUTH_* keys are taken
 * from the file; nothing else of it is used. The values are never logged or written to a snapshot.
 *
 * @param {'reference'|'test'} side
 * @param {string} root project root
 * @param {NodeJS.ProcessEnv} env
 * @returns {{username: string, password: string}|null}
 */
export function basicCredentials(side, root, env = process.env) {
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
  const colon = value.indexOf(':');
  if (colon < 0) {
    throw new Error(`${name}: "user:password" expected`);
  }
  return { username: value.slice(0, colon), password: value.slice(colon + 1) };
}

/**
 * HTTP Basic Auth header value of a side, or null (see basicCredentials()).
 */
export function basicAuth(side, root, env = process.env) {
  const credentials = basicCredentials(side, root, env);
  return credentials ? `Basic ${Buffer.from(`${credentials.username}:${credentials.password}`).toString('base64')}` : null;
}
