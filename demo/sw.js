/* Service worker de la démo : les pages de app/ sont calculées par le PHP de la fenêtre principale. */
const SCOPE = new URL(self.registration.scope);
const APP_PATH = new URL('app/', SCOPE).pathname;
// fichiers fixes, servis directement par GitHub Pages
const FIXED = /^(assets\/|admin\/assets\/|favicon\.svg|apple-touch-icon\.png)/;

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin || !url.pathname.startsWith(APP_PATH)) return;
  if (FIXED.test(url.pathname.slice(APP_PATH.length))) return;
  event.respondWith(viaPhp(event.request));
});

async function findHost() {
  const all = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
  return all.find((c) => { const p = new URL(c.url).pathname; return p === SCOPE.pathname || p === SCOPE.pathname + 'index.html'; });
}
function page(title, text) {
  const html = `<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${title}</title>
<body style="font:17px system-ui;display:grid;place-items:center;min-height:90vh;background:#FBF8F3;color:#2E2019"><div style="max-width:420px;text-align:center;padding:24px"><h1 style="font-size:22px">${title}</h1><p>${text}</p>
<p><a href="${SCOPE.pathname}" target="_top" style="display:inline-block;background:#2E2019;color:#FBF8F3;padding:12px 18px;border-radius:3px;text-decoration:none">Ouvrir la démonstration</a></p></div>`;
  return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}
function ask(client, msg, transfer) {
  return new Promise((resolve) => {
    const ch = new MessageChannel(); const timer = setTimeout(() => resolve({ error: 'La démonstration ne répond pas. Rechargez la page.' }), 90000);
    ch.port1.onmessage = (e) => { clearTimeout(timer); resolve(e.data); };
    client.postMessage(msg, [ch.port2, ...transfer]);
  });
}
async function viaPhp(request) {
  const host = await findHost();
  if (!host) return page('Démonstration fermée', 'Cette page a besoin de la fenêtre principale de la démonstration.');
  const body = ['GET', 'HEAD'].includes(request.method) ? null : await request.arrayBuffer();
  const headers = {}; request.headers.forEach((v, k) => { if (k !== 'cookie') headers[k] = v; });
  const reply = await ask(host, { type: 'php-request', url: request.url, method: request.method, headers, body }, body ? [body] : []);
  if (reply.error) return page('Erreur', reply.error);
  const location = reply.headers.location || reply.headers.Location;
  if (reply.status >= 300 && reply.status < 400 && location) return Response.redirect(new URL(location, request.url).href, [301, 302, 303, 307, 308].includes(reply.status) ? reply.status : 302);
  const noBody = [101, 204, 205, 304].includes(reply.status) || request.method === 'HEAD';
  return new Response(noBody ? null : reply.body, { status: reply.status || 200, headers: reply.headers });
}
