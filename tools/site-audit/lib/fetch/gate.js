import { setTimeout as sleep } from 'node:timers/promises';

/**
 * Spaces the requests to one host: two requests start at least `interval` ms apart, over all parallel workers.
 * pauseUntil() holds every request back, e.g. while a server asks to retry later.
 */
export class Gate {
  /**
   * @param {number} interval minimum ms between two request starts
   * @param {() => number} now clock (tests)
   */
  constructor(interval, now = Date.now) {
    this.interval = interval;
    this.now = now;
    this.next = 0;
    this.waited = 0;
  }

  /** Raises the interval (e.g. Crawl-delay from robots.txt); never lowers it. */
  slowDown(interval) {
    this.interval = Math.max(this.interval, interval);
  }

  pauseUntil(timestamp) {
    this.next = Math.max(this.next, timestamp);
  }

  /** Resolves when the caller may start its request; reserves the slot synchronously. */
  async pass() {
    const now = this.now();
    const start = Math.max(now, this.next);
    this.next = start + this.interval;
    if (start > now) {
      this.waited += start - now;
      await sleep(start - now);
    }
  }
}
