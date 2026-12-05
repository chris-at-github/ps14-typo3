/**
 * Progress of one site: logs a line every `every` ms and once at the end.
 */
export class Progress {
  /**
   * @param {string} label e.g. "[main] test"
   * @param {(message: string) => void} log
   * @param {{every?: number, now?: () => number}} options
   */
  constructor(label, log, { every = 5000, now = Date.now } = {}) {
    this.label = label;
    this.log = log;
    this.every = every;
    this.now = now;
    this.started = now();
    this.lastLog = this.started;
    this.done = 0;
    this.errors = 0;
    this.queued = 0;
  }

  /** Called after each page. */
  page({ failed, queued }) {
    this.done++;
    this.queued = queued;
    if (failed) {
      this.errors++;
    }
    // Nothing queued: the last pages are running, finish() reports the end
    if (this.queued > 0 && this.now() - this.lastLog >= this.every) {
      this.log(this.line());
      this.lastLog = this.now();
    }
  }

  line(final = false) {
    const seconds = Math.max((this.now() - this.started) / 1000, 0.001);
    const rate = this.done / seconds;
    const total = this.done + this.queued;
    const parts = [`${this.label}: ${this.done}/${total} pages`];
    if (total > 0) {
      parts.push(`${Math.floor((this.done / total) * 100)} %`);
    }
    parts.push(`${rate.toFixed(1)} pages/s`);
    if (final) {
      parts.push(`${formatDuration(seconds)}`);
    } else if (rate > 0 && this.queued > 0) {
      parts.push(`~${formatDuration(this.queued / rate)} left`);
    }
    parts.push(`${this.errors} errors`);
    return parts.join(', ');
  }

  finish() {
    this.log(this.line(true));
  }
}

export function formatDuration(seconds) {
  if (seconds < 60) {
    return `${Math.round(seconds)} s`;
  }
  const minutes = Math.round(seconds / 60);
  return minutes < 60 ? `${minutes} min` : `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
}
