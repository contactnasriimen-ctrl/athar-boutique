/* Démo ATHAR sur GitHub Pages : le vrai code PHP de la boutique tourne dans le navigateur (PHP 8.3 WebAssembly).
   Le service worker (sw.js) envoie ici les pages de app/ ; la base SQLite et les photos ajoutées restent dans IndexedDB. */
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import { loadWebRuntime } from '@php-wasm/web';

const BASE = new URL('./', location.href), APP = new URL('app/', BASE), WWW = '/www';
const PERSIST = [WWW + '/data', WWW + '/uploads'], DB_NAME = 'athar-demo-v3', QUEUE = 'athar-demo-queue-2';
const $ = (s) => document.querySelector(s);
const setStatus = (t, pct) => { $('#boot-text').textContent = t; if (pct != null) $('#boot-bar').style.width = pct + '%'; };
const fail = (m) => { $('#boot').classList.add('error'); setStatus(m); };

const idb = () => new Promise((ok, ko) => { const r = indexedDB.open(DB_NAME, 1); r.onupgradeneeded = () => r.result.createObjectStore('snap'); r.onsuccess = () => ok(r.result); r.onerror = () => ko(r.error); });
const idbGet = async (k) => { const db = await idb(); return new Promise((ok, ko) => { const r = db.transaction('snap').objectStore('snap').get(k); r.onsuccess = () => ok(r.result); r.onerror = () => ko(r.error); }); };
const idbPut = async (k, v) => { const db = await idb(); return new Promise((ok, ko) => { const tx = db.transaction('snap', 'readwrite'); tx.objectStore('snap').put(v, k); tx.oncomplete = () => ok(); tx.onerror = () => ko(tx.error); }); };

const cookieStore = { jar: {},
  rememberCookiesFromResponseHeaders(h) { for (const line of h['set-cookie'] || []) { const pair = line.split(';')[0], i = pair.indexOf('='); this.jar[pair.slice(0, i).trim()] = pair.slice(i + 1).trim(); } },
  getCookieRequestHeader() { return Object.entries(this.jar).map(([k, v]) => `${k}=${v}`).join('; '); } };

let php, handler, queue = Promise.resolve(), timer = null;
const walk = (dir, out = []) => { if (!php.isDir(dir)) return out; for (const n of php.listFiles(dir)) { const p = dir + '/' + n; if (php.isDir(p)) walk(p, out); else out.push(p); } return out; };
const mkdirp = (path) => { let cur = ''; for (const part of path.split('/').filter(Boolean)) { cur += '/' + part; if (!php.isDir(cur)) php.mkdir(cur); } };
const put = (full, content) => { mkdirp(full.slice(0, full.lastIndexOf('/'))); php.writeFile(full, content); };
const snapshot = () => idbPut('files', { at: Date.now(), files: PERSIST.flatMap((d) => walk(d)).filter((p) => !p.endsWith('.htaccess')).map((p) => [p, php.readFileAsBuffer(p)]) });

async function boot() {
  if (!('serviceWorker' in navigator) || !window.indexedDB) return fail('Ce navigateur ne peut pas ouvrir la démonstration. Utilisez Chrome, Edge, Safari ou Firefox récents.');
  setStatus('Préparation…', 6);
  navigator.serviceWorker.addEventListener('message', onWorkerMessage); navigator.serviceWorker.startMessages();
  await navigator.serviceWorker.register('./sw.js', { scope: './' }); await navigator.serviceWorker.ready;
  setStatus('Téléchargement, une seule fois (environ 18 Mo)…', 18);
  const [runtime, files] = await Promise.all([loadWebRuntime('8.3'), fetch('./php-files.json', { cache: 'no-cache' }).then((r) => r.json())]);
  php = new PHP(runtime); setStatus('Installation de la boutique…', 62);
  for (const [p, c] of Object.entries(files.text)) put(WWW + '/' + p, c);
  const saved = await idbGet('files');
  if (saved?.files?.length) { for (const [p, b] of saved.files) put(p, b); put(WWW + '/config.php', files.config); }
  else { setStatus('Ajout des pièces et commandes d’exemple…', 78); const r = await php.run({ scriptPath: WWW + '/demo-init.php' }); if (!/ok$/.test(r.text || '')) throw new Error(((r.text || '') + (r.errors || '')).slice(0, 300)); }
  PERSIST.forEach(mkdirp); mkdirp(WWW + '/uploads/products');
  await php.run({ code: `<?php require '${WWW}/inc/bootstrap.php'; q('DELETE FROM rate');` });
  await snapshot();
  handler = new PHPRequestHandler({ php, documentRoot: WWW, absoluteUrl: APP.href.replace(/\/$/, ''), cookieStore });
  setStatus('Ouverture…', 92);
  await login(); const n = await replay();
  $('#admin').src = new URL(n ? 'admin/orders.php' : 'admin/index.php', APP).href; $('#shop').src = new URL('index.php', APP).href;
  if (n) $('#tip').textContent = n > 1 ? `Vos ${n} commandes d’essai viennent d’arriver dans le tableau de bord.` : 'Votre commande d’essai vient d’arriver : elle est en haut de la liste. Cliquez sur « Confirmer ».';
  $('#admin').addEventListener('load', () => document.body.classList.add('ready'), { once: true });
}

const req = (path, method = 'GET', headers = {}, body) => handler.request({ url: new URL(path, APP).href, method, headers, body: body ? new TextEncoder().encode(body) : undefined });
const tokenOf = (html, re) => (html.match(re) || [])[1] || '';
async function login() { // la démo ouvre le tableau de bord directement
  const t = tokenOf((await req('admin/login.php')).text, /name="csrf" value="([^"]+)"/);
  await req('admin/login.php', 'POST', { 'content-type': 'application/x-www-form-urlencoded' }, new URLSearchParams({ csrf: t, email: 'demo@athar.test', pass: 'demo-athar' }).toString());
}
async function replay() { // commandes passées sur la page d'accueil du site d'aperçu
  let q = []; try { q = JSON.parse(localStorage.getItem(QUEUE)) || []; } catch { /* rien */ }
  const todo = q.filter((x) => !x.sent); if (!todo.length) return 0;
  const t = tokenOf((await req('index.php')).text, /"csrf":"([^"]+)"/); let n = 0;
  for (const x of todo) { const r = await req('api.php?a=' + x.a, 'POST', { 'content-type': 'application/json', 'x-csrf': t }, JSON.stringify(x.body)); x.sent = true; if (x.a === 'order' && r.httpStatusCode === 200) n++; }
  localStorage.setItem(QUEUE, JSON.stringify(q)); await snapshot(); return n;
}

const flat = (h) => Object.fromEntries(Object.entries(h || {}).filter(([k]) => k.toLowerCase() !== 'set-cookie').map(([k, v]) => [k, Array.isArray(v) ? v.join(', ') : String(v)]));
async function onWorkerMessage({ data: msg, ports: [port] }) {
  if (msg?.type !== 'php-request') return;
  const job = async () => { try {
    while (!handler) await new Promise((r) => setTimeout(r, 50));
    const res = await handler.request({ url: msg.url, method: msg.method, headers: msg.headers, body: msg.body ? new Uint8Array(msg.body) : undefined });
    const body = res.bytes.buffer.slice(res.bytes.byteOffset, res.bytes.byteOffset + res.bytes.byteLength);
    if (msg.method !== 'GET' && msg.method !== 'HEAD') { clearTimeout(timer); await snapshot(); }
    port.postMessage({ status: res.httpStatusCode, headers: flat(res.headers), body }, [body]);
    if (/api\.php\?a=(order|rdv)/.test(msg.url) && res.httpStatusCode === 200) setTimeout(() => $('#admin').contentWindow?.dispatchEvent(new Event('focus')), 700); // le tableau de bord regarde tout de suite
  } catch (e) { console.error(e); port.postMessage({ error: String(e?.message || e) }); } };
  queue = queue.then(job, job);
}

document.querySelectorAll('.tabs button').forEach((b) => (b.onclick = () => { document.querySelectorAll('.tabs button').forEach((x) => x.setAttribute('aria-selected', x === b)); ['admin', 'shop'].forEach((id) => $('#' + id).classList.toggle('on', id === b.dataset.v)); if (b.dataset.v === 'admin') $('#admin').contentWindow?.dispatchEvent(new Event('focus')); }));
$('#reset').onclick = () => { if (!confirm('Effacer vos essais et revenir aux données d’exemple ?')) return; localStorage.removeItem(QUEUE); localStorage.removeItem('athar-cart'); localStorage.removeItem('athar-last'); idbPut('files', null).then(() => location.reload()); };

const start = () => boot().catch((e) => { console.error(e); fail('Démarrage impossible : ' + (e.message || e)); });
if (navigator.locks) navigator.locks.request('athar-demo-host', { ifAvailable: true }, async (lock) => { if (!lock) return fail('La démonstration est déjà ouverte dans un autre onglet. Fermez-le, puis rechargez cette page.'); await start(); await new Promise(() => {}); });
else start();
