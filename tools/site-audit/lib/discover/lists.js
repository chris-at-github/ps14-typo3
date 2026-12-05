import { readFileSync } from 'node:fs';

/**
 * All http(s) URLs of URL list files: one per line or several per line (CSV/TSV); lines starting with # are comments.
 *
 * @param {string[]} files absolute paths
 * @returns {string[]}
 */
export function readUrlLists(files) {
  const urls = [];
  for (const file of files) {
    for (const line of readFileSync(file, 'utf8').split(/\r?\n/)) {
      if (/^\s*(#|$)/.test(line)) {
        continue;
      }
      for (const cell of line.split(/[,;\t]/)) {
        const value = cell.trim().replace(/^"(.*)"$/, '$1');
        if (/^https?:\/\//i.test(value)) {
          urls.push(value);
        }
      }
    }
  }
  return urls;
}
