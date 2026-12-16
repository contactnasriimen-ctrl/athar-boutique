// Parcours complet sur l'aperçu : commande sur le site → arrivée dans le tableau de bord → confirmation → suivi par la cliente.
// node tools/test.mjs <dossier des captures> [url en ligne]
import http from 'node:http';
import { createReadStream, statSync, mkdirSync } from 'node:fs';
import { join, extname, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';
const pp = createRequire('D:/Projects/_e2e-tools/')('puppeteer-core');
const DIST = join(dirname(dirname(fileURLToPath(import.meta.url))), 'dist'), OUT = process.argv[2]; mkdirSync(OUT, { recursive: true });
const T = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css', '.json': 'application/json', '.wasm': 'application/wasm', '.jpg': 'image/jpeg', '.png': 'image/png', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' };
let U = process.argv[3];
if (!U) { const B = '/athar-boutique/'; http.createServer((q, r) => { let p = decodeURIComponent(q.url.split('?')[0]); if (!p.startsWith(B)) { r.writeHead(404); return r.end(); } let f = join(DIST, p.slice(B.length)); try { if (statSync(f).isDirectory()) f = join(f, 'index.html'); statSync(f); } catch { r.writeHead(404); return r.end('404'); } r.writeHead(200, { 'Content-Type': T[extname(f)] || 'application/octet-stream' }); createReadStream(f).pipe(r); }).listen(8199); U = 'http://localhost:8199' + B; }
const b = await pp.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--hide-scrollbars'] });
const errs = []; let n = 0; const ok = (c, m) => { console.log(c ? 'OK  ' : 'KO  ', m); if (!c) n++; };
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const mk = async (w, h, mobile) => { const p = await b.newPage(); await p.setViewport({ width: w, height: h, isMobile: !!mobile, hasTouch: !!mobile }); p.on('pageerror', (e) => errs.push(e.message)); p.on('response', (r) => r.status() >= 400 && errs.push(r.status() + ' ' + r.url())); p.on('dialog', (d) => d.accept()); return p; };
const full = async (p, f) => { await p.evaluate(async () => { document.documentElement.style.scrollBehavior = 'auto'; for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } scrollTo(0, 0); }); await wait(500); await p.screenshot({ path: join(OUT, f), fullPage: true }); };
const click = (p, s) => p.evaluate((s) => document.querySelector(s).click(), s);
const txt = (p, s) => p.evaluate((s) => document.querySelector(s)?.innerText || '', s);

// 1. ordinateur
const d = await mk(1440, 900); await d.goto(U, { waitUntil: 'networkidle2' }); await wait(1600); await d.screenshot({ path: join(OUT, 'd-couture.png') }); await wait(2600); await d.screenshot({ path: join(OUT, 'd-hero.png') }); await full(d, 'd-full.png');
ok(await d.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'pas de débordement horizontal (1440)');
ok((await d.$$('.card')).length === 9, '9 modèles affichés');
await d.select('#fSize', '42'); ok((await d.$$('#grid .card')).length === 8, 'filtre taille 42'); await d.select('#fSize', '');
await click(d, '[data-s="robe-safran"] [data-open]'); await wait(700); await d.screenshot({ path: join(OUT, 'd-fiche.png') });
await click(d, '#pAdd'); ok(await d.evaluate(() => !document.querySelector('#cart').classList.contains('on')), 'taille obligatoire avant ajout');
await click(d, '#prod [data-page=tailles]'); await wait(400); await d.type('#fit-b', '91'); await d.type('#fit-h', '99'); ok(/40/.test(await txt(d, '#fitR')), 'calcul de taille → 40'); await d.screenshot({ path: join(OUT, 'd-taille.png') });
await click(d, '#pgClose'); await wait(500); ok((await txt(d, '#pSizes .on')) === '40', 'retour à la fiche avec la taille trouvée');
await click(d, '#pAdd'); await wait(700); await d.screenshot({ path: join(OUT, 'd-panier.png') });
await click(d, '#ckGo'); await wait(300); await d.type('#ck [name=name]', 'Cliente Essai'); await click(d, '#ckSend'); await wait(200);
ok((await d.$$('#ck .fe')).length === 4 && (await d.$eval('#ck [name=name]', (i) => i.value)) === 'Cliente Essai', 'erreurs sous les champs, saisie conservée'); await d.screenshot({ path: join(OUT, 'd-erreurs.png') });
await d.type('#ck [name=phone]', '60000099'); ok((await d.$eval('#ck [name=phone]', (i) => i.value)) === '60 000 099', 'numéro mis en forme'); await d.select('#ck [name=gouvernorat]', 'Sousse'); await d.type('#ck [name=city]', 'Sousse'); await d.type('#ck [name=address]', 'Rue d’essai 1'); await click(d, '#ckSend'); await wait(500);
ok(/ATH-ESSAI-1/.test(await txt(d, '#cartBody')), 'commande d’essai enregistrée'); await d.screenshot({ path: join(OUT, 'd-merci.png') });

// 2. tableau de bord
await d.goto(U + 'demo/', { waitUntil: 'load' }); await d.waitForFunction(() => document.body.classList.contains('ready') || document.querySelector('#boot.error'), { timeout: 180000 }); await wait(2500);
ok(!(await d.$('#boot.error')), 'démo démarrée ' + (await txt(d, '#boot-text'))); await d.screenshot({ path: join(OUT, 'demo.png') });
const fr = (id) => d.frames().find((f) => f.parentFrame() && f.url().includes(id === 'admin' ? '/app/admin/' : '/app/') && (id === 'admin' || !f.url().includes('/admin/')));
let A = fr('admin'); ok(/Cliente Essai/.test(await A.evaluate(() => document.body.innerText)), 'la commande du site est dans le tableau de bord');
await A.evaluate(() => document.querySelector('.ord form button').click()); await wait(2500); A = fr('admin'); const at = await A.evaluate(() => document.body.innerText); ok(/Prévenir Cliente Essai sur WhatsApp/.test(at), 'confirmée en un clic + message WhatsApp prêt'); await d.screenshot({ path: join(OUT, 'demo-confirmee.png') });
const ref = await A.evaluate(() => document.querySelector('.ord tr:nth-child(2) b').innerText);
// commande dans la boutique de la démo pendant que le tableau de bord est ouvert
const S = fr('shop'); await S.evaluate(async () => { const z = (ms) => new Promise((r) => setTimeout(r, ms)), q = (s) => document.querySelector(s); q('[data-s="veste-feston"] [data-open]').click(); await z(300); [...document.querySelectorAll('#pSizes button')][1].click(); q('#pAdd').click(); await z(300); q('#ckGo').click(); await z(200);
  const v = { name: 'Deuxième Essai', phone: '60000098', gouvernorat: 'Tunis', city: 'La Marsa', address: 'Rue d’essai 2' }; for (const k in v) { const i = q(`#ck [name=${k}]`); i.value = v[k]; } q('#ckSend').click(); }); await wait(5000);
ok(await fr('admin').evaluate(() => document.querySelector('#pop').classList.contains('on') && /Deuxième Essai/.test(document.querySelector('#pop').innerText)), 'alerte « Nouvelle commande » en direct'); await d.screenshot({ path: join(OUT, 'demo-alerte.png') });
await S.evaluate((r) => { localStorage.setItem('athar-last', JSON.stringify({ ref: r, phone: '60000099' })); location.hash = ''; location.hash = '#suivi'; }, ref); await wait(2500); ok(/Confirmée avec vous/.test(await S.evaluate(() => document.querySelector('.tl .ok:last-of-type, .tl [aria-current]')?.innerText || '')), 'la cliente voit « Confirmée » dans le suivi'); await d.screenshot({ path: join(OUT, 'demo-suivi.png') });
for (const [pg, f] of [['index.php', 'index'], ['order.php?id=12', 'order'], ['products.php', 'products'], ['product.php?id=2', 'product'], ['appointments.php', 'rdv'], ['customers.php', 'cust'], ['stats.php', 'stats'], ['settings.php', 'settings'], ['subscribers.php', 'subs']]) {
  await fr('admin').evaluate((p) => { location.href = p; }, pg); await wait(1500); const t = await fr('admin').evaluate(() => document.body.innerText); ok(!/Warning|Notice|Deprecated|Fatal|Erreur/.test(t) && t.length > 100, 'page ' + pg); if (['index', 'order', 'settings'].includes(f)) { const h = await d.$('#admin'); await h.screenshot({ path: join(OUT, 'adm-' + f + '.png') }); } }
// pas de vente sans prix
await fr('admin').evaluate(() => { location.href = 'products.php'; }); await wait(1500); await fr('admin').evaluate(() => { document.querySelector('[name="price[2]"]').value = '0'; [...document.querySelectorAll('button')].find((x) => /Enregistrer/.test(x.innerText)).click(); }); await wait(2500);
ok(await fr('admin').evaluate(() => /il manque le prix/.test(document.body.innerText) && !document.querySelector('[name="active[2]"]').checked), 'une pièce à 0 DT reste masquée'); { const h = await d.$('#admin'); await h.screenshot({ path: join(OUT, 'adm-products.png') }); }
// ajout d'une photo
await fr('admin').evaluate(async () => { location.href = 'product.php'; }); await wait(1500); A = fr('admin'); const up = await A.$('input[type=file]'); await up.uploadFile('D:/Projects/athar/athar-boutique/boutique/assets/img/og.jpg'); await A.type('[name=name_fr]', 'Pièce ajoutée'); await A.evaluate(() => { document.querySelector('[name=price]').value = '99'; document.querySelector('[name="stock[38]"]').value = 2; [...document.querySelectorAll('button')].find((x) => x.innerText === 'Enregistrer').click(); }); await wait(3000);
ok(await fr('admin').evaluate(() => /Pièce enregistrée/.test(document.body.innerText) && document.querySelector('.imgs img')?.naturalWidth > 100), 'pièce ajoutée avec photo');
await d.close();

// 3. téléphone, français puis arabe
const m = await mk(390, 844, true); await m.goto(U, { waitUntil: 'networkidle2' }); await wait(4200); await m.screenshot({ path: join(OUT, 'm-hero.png') }); await full(m, 'm-full.png'); ok(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'pas de débordement (390)');
await click(m, '#burger'); await wait(600); await m.screenshot({ path: join(OUT, 'm-menu.png') }); await click(m, '#mclose');
await click(m, '[data-s="robe-argent"] [data-open]'); await wait(700); await m.screenshot({ path: join(OUT, 'm-fiche.png') }); await click(m, '#pClose'); await wait(500);
await click(m, '.lang [data-l=ar]'); await wait(600); await m.screenshot({ path: join(OUT, 'm-ar.png') }); await full(m, 'm-ar-full.png'); ok(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'pas de débordement en arabe');
await m.goto(U + 'demo/'); await m.waitForFunction(() => document.body.classList.contains('ready'), { timeout: 180000 }); await wait(1500); const ma = m.frames().find((f) => f.url().includes('/app/admin/')); await ma.evaluate(() => { location.href = 'orders.php'; }); await wait(2000); await m.screenshot({ path: join(OUT, 'm-admin.png') });
ok(!errs.length, 'aucune erreur navigateur ' + [...new Set(errs)].slice(0, 6).join(' | ')); console.log(n ? n + ' échec(s)' : 'TOUT EST BON'); await b.close(); process.exit(n ? 1 : 0);
