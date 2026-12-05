import { existsSync, mkdirSync, readFileSync, renameSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

/** Path of the snapshot of a side. */
export const snapshotFile = (output, side) => join(output, `${side}.json`);

/**
 * @returns {object|null} the snapshot, null if there is none yet
 */
export function readSnapshot(output, side) {
  const file = snapshotFile(output, side);
  if (!existsSync(file)) {
    return null;
  }
  try {
    return JSON.parse(readFileSync(file, 'utf8'));
  } catch (error) {
    throw new Error(`${file}: unreadable snapshot (${error.message})`, { cause: error });
  }
}

/**
 * Writes a JSON file atomically (temporary file + rename), so an interrupted run never leaves half a file.
 */
export function writeJson(file, data) {
  const directory = join(file, '..');
  mkdirSync(directory, { recursive: true });
  const temporary = `${file}.${process.pid}.tmp`;
  // Indented like every JSON file of the project (.editorconfig), so a versioned reference passes the linters
  writeFileSync(temporary, `${JSON.stringify(data, null, 4)}\n`);
  renameSync(temporary, file);
}

export function writeSnapshot(output, side, snapshot) {
  writeJson(snapshotFile(output, side), snapshot);
}
