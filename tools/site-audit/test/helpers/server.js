import { createServer } from 'node:http';

/**
 * Starts a local HTTP server for tests.
 *
 * routes: path (incl. query) -> response {status = 200, headers = {}, body = ''} or a function (request, server)
 * returning one (may be async). Unknown paths answer 404. Every request is recorded in server.requests.
 *
 * @returns {Promise<{url: string, origin: string, requests: object[], routes: object, close: () => Promise<void>}>}
 */
export async function startServer(routes = {}) {
  const server = {
    requests: [],
    routes,
  };
  const http = createServer(async (request, response) => {
    server.requests.push({ path: request.url, time: Date.now(), headers: request.headers });
    const route = server.routes[request.url];
    const answer = typeof route === 'function' ? await route(request, server) : route;
    if (answer === undefined) {
      response.writeHead(404, { 'content-type': 'text/html' });
      response.end('<html><head><title>Not found</title></head></html>');
      return;
    }
    if (answer.hang) {
      return;
    }
    response.writeHead(answer.status ?? 200, { 'content-type': 'text/html; charset=utf-8', ...answer.headers });
    response.end(answer.body ?? '');
  });
  await new Promise((resolve) => http.listen(0, '127.0.0.1', resolve));
  const { port } = http.address();
  server.origin = `http://127.0.0.1:${port}`;
  server.url = `${server.origin}/`;
  server.close = () =>
    new Promise((resolve) => {
      http.closeAllConnections();
      http.close(() => resolve());
    });
  return server;
}

/** Request settings as parseConfig() fills them in, without pauses (tests). */
export const fastRequest = (overrides = {}) => ({
  concurrency: 2,
  delay: 0,
  timeout: 2000,
  retries: 1,
  userAgent: 'ps14-site-audit/test',
  abortAfterBlocked: 20,
  ...overrides,
});

export const html = (head = '', body = '') => `<!DOCTYPE html><html lang="de"><head>${head}</head><body>${body}</body></html>`;
