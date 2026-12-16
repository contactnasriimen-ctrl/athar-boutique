// Construit tout à partir de boutique/ :
//   dist/            site d'aperçu pour GitHub Pages (page d'accueil rapide) + dist/demo/ (vrai tableau de bord, PHP dans le navigateur)
//   ../ATHAR_boutique_hostinger_v2.zip   fichiers à envoyer chez l'hébergeur (six modèles masqués, sans prix ; aucune donnée d'exemple)
//   ../A-ENVOYER-FILEZILLA/athar         les mêmes fichiers, à glisser dans www/ chez OVH
// node tools/build.mjs [url-publique]
import { readFileSync, writeFileSync, mkdirSync, cpSync, rmSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, relative, sep, dirname } from 'node:path';
import { spawn, execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(dirname(fileURLToPath(import.meta.url))), SHOP = join(ROOT, 'boutique'), DIST = join(ROOT, 'dist'), TMP = join(ROOT, '.tmp');
const NM = 'D:/Projects/fitnesstn-erp-demo/node_modules'; // moteur PHP navigateur déjà installé ici
const URL_PUB = process.argv[2] || 'https://contactnasriimen-ctrl.github.io/athar-boutique/';
const walk = (d) => readdirSync(d).flatMap((n) => { const p = join(d, n); return statSync(p).isDirectory() ? walk(p) : [p]; });
const rel = (p) => relative(SHOP, p).split(sep).join('/');
if (existsSync(join(SHOP, 'config.php'))) throw new Error('boutique/config.php présent : ne jamais publier une configuration réelle.');
rmSync(DIST, { recursive: true, force: true }); rmSync(TMP, { recursive: true, force: true }); mkdirSync(DIST, { recursive: true });

// 1. page d'accueil : calculée une fois par PHP avec les pièces d'exemple, puis figée
const www = join(TMP, 'www'); cpSync(SHOP, www, { recursive: true });
execFileSync('C:/xampp/php/php.exe', [join(ROOT, 'demo/php/demo-init.php'), www.split(sep).join('/')]);
const srv = spawn('C:/xampp/php/php.exe', ['-S', 'localhost:8198', '-t', www], { stdio: 'ignore' });
let html = ''; for (let i = 0; i < 40 && !html; i++) { await new Promise((r) => setTimeout(r, 250)); html = await fetch('http://localhost:8198/').then((r) => r.text()).catch(() => ''); }
srv.kill();
const must = (a, b) => { if (!html.includes(a)) throw new Error('introuvable : ' + a); html = html.split(a).join(b); };
must('https://athar-tn.com/assets/img/og.jpg', URL_PUB + 'assets/img/og.jpg'); must('<link rel="canonical" href="https://athar-tn.com/">', '<meta name="robots" content="noindex">');
must('property="og:url" content="https://athar-tn.com/"', `property="og:url" content="${URL_PUB}"`);
html = html.replace(/"csrf":"[^"]*"/, '"csrf":""').replace(/<script type="application\/ld\+json">.*?<\/script>\n/, '');
must('<!-- bandeau :', `<div class="demo-bar"><span><span class="fr">Site d’essai : prix, stock et commandes d’exemple.</span><span class="ar">نسخة تجريبية: الأسعار والمخزون والطلبات أمثلة.</span></span><a href="demo/"><span class="fr">Voir le tableau de bord</span><span class="ar">لوحة التحكم</span></a></div>
<style>.demo-bar{background:#D9AE78;color:#33241B;display:flex;justify-content:center;gap:4px 18px;flex-wrap:wrap;padding:8px 16px;font-size:14.5px;line-height:1.4}.demo-bar a{font-weight:500;border-bottom:1px solid}</style>
<!-- bandeau :`);
html = html.replace(/<script src="assets\/js\/shop\.js/, '<script src="demo-api.js"></script>\n$&');
writeFileSync(join(DIST, 'index.html'), html);
for (const f of ['assets', 'favicon.svg', 'apple-touch-icon.png']) cpSync(join(SHOP, f), join(DIST, f), { recursive: true });
cpSync(join(SHOP, 'uploads/products'), join(DIST, 'assets/demo'), { recursive: true }); cpSync(join(ROOT, 'demo/site/demo-api.js'), join(DIST, 'demo-api.js'));

// 2. demo/ : code PHP réel + moteur PHP WebAssembly
const D = join(DIST, 'demo'), APP = join(D, 'app'); mkdirSync(APP, { recursive: true });
const text = {}; walk(SHOP).filter((p) => p.endsWith('.php') && !p.endsWith('install.php')).forEach((p) => (text[rel(p)] = readFileSync(p, 'utf8')));
text['demo-init.php'] = readFileSync(join(ROOT, 'demo/php/demo-init.php'), 'utf8');
const config = "<?php\nreturn ['db' => ['driver' => 'sqlite', 'sqlite' => '/www/data/athar.sqlite'], 'site_url' => 'https://athar-tn.com'];\n";
writeFileSync(join(D, 'php-files.json'), JSON.stringify({ text, config }));
for (const f of ['assets', 'admin/assets', 'favicon.svg', 'apple-touch-icon.png']) cpSync(join(SHOP, f), join(APP, f), { recursive: true });
cpSync(join(SHOP, 'uploads/products'), join(APP, 'assets/demo'), { recursive: true });
for (const m of ['asyncify', 'jspi']) cpSync(join(NM, '@php-wasm/web-8-3', m), join(D, 'vendor/web-8-3', m), { recursive: true, filter: (s) => !s.includes('extensions') });
cpSync(join(NM, '@php-wasm/web-8-3/index.js'), join(D, 'vendor/web-8-3/index.js')); cpSync(join(NM, 'wasm-feature-detect/dist/esm/index.js'), join(D, 'vendor/wasm-feature-detect/index.js'));
for (const f of ['index.html', 'sw.js']) cpSync(join(ROOT, 'demo/host', f), join(D, f));
const { build } = createRequire(NM + '/')('esbuild');
const ext = ['5-2', '7-4', '8-0', '8-1', '8-2', '8-3', '8-4', '8-5'].map((v) => '@php-wasm/web-' + v);
await build({ entryPoints: [join(ROOT, 'demo/host/host.js')], outfile: join(D, 'host.js'), bundle: true, format: 'esm', platform: 'browser', target: 'es2022', minify: true, nodePaths: [NM], logLevel: 'warning', legalComments: 'none',
  external: [...ext, '*.dat', 'worker_threads', 'fs', 'path', 'os', 'crypto', 'url', 'module', 'child_process', 'net', 'http', 'https', 'stream', 'util', 'events', 'buffer', 'zlib', 'node:*'] });
{ // table d'en-têtes d'un service tiers embarquée par la bibliothèque, inutile ici
  const f = join(D, 'host.js'), s = readFileSync(f, 'utf8'); writeFileSync(f, s.replace(/\["api\.anthropic\.com",\{[^{}]*\}\],?/g, '')); }
writeFileSync(join(DIST, '.nojekyll'), '');

// 3. archive pour l'hébergeur
const zip = join(dirname(ROOT), 'ATHAR_boutique_hostinger_v2.zip'); rmSync(zip, { force: true });
execFileSync('C:/Windows/System32/tar.exe', ['-a', '-c', '-f', zip, '-C', SHOP, ...readdirSync(SHOP)]);
{ // dossier à glisser dans www/ chez OVH, avec passage forcé en HTTPS
  const O = join(dirname(ROOT), 'A-ENVOYER-FILEZILLA', 'athar'); cpSync(SHOP, O, { recursive: true });
  const f = join(O, '.htaccess'), a = '  RewriteEngine On\n'; let s = readFileSync(f, 'utf8'); if (s.split(a).length !== 2) throw new Error('.htaccess');
  writeFileSync(f, s.replace(a, () => a + '  # HTTPS obligatoire (OVH : le port 80 = HTTP)\n  RewriteCond %{SERVER_PORT} ^80$\n  RewriteCond %{HTTP_HOST} !^(localhost|127\\.0\\.0\\.1)\n  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]\n')); }
rmSync(TMP, { recursive: true, force: true });
console.log(`dist : ${(walk(DIST).reduce((s, p) => s + statSync(p).size, 0) / 1048576).toFixed(1)} Mo ; zip : ${(statSync(zip).size / 1048576).toFixed(1)} Mo`);
