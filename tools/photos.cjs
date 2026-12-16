// Met les photos de modèles au même cadrage 4:5 (même marge au-dessus de la tête et sous les pieds), sans toucher aux couleurs.
// node tools/photos.cjs <dossier des photos> <dossier de sortie> [modèle,modèle]
const sharp = require('D:/Projects/supplements-flyers/node_modules/sharp'); sharp.cache(false);
const { execFileSync } = require('child_process'), fs = require('fs'), os = require('os');
const [, , IN, OUT, SEUL] = process.argv; const fait = (k) => !SEUL || SEUL.split(',').includes(k);
// fichier, [haut de tête, bas des pieds], zone de détail [centre x, haut, largeur], extraction préalable éventuelle
const L = {
  'robe-argent': ['Portrait glamour en robe argentée scintillante.png', [43, 1530], [478, 20, 620]],
  'robe-velours-bordeaux': ['Portrait studio glamour en velours bordeaux.png', [5, 1435], [530, 0, 640]],
  'robe-safran': ['Élégance dorée en satin dégradé.png', [12, 1520], [505, 0, 600]],
  'abaya-mosaique': ['Portrait en abaya noire à sequins colorés.png', [14, 1520], [497, 0, 640]],
  'ensemble-safran': ['Portrait studio en satin doré dégradé.png', [12, 1420], [525, 0, 680]],
  'veste-feston': ['Collage mode d’une veste blanche texturée.png', [8, 644], null, { left: 407, top: 2, width: 388, height: 652 }],
  'robe-emeraude': ['Robe émeraude scintillante à plumes.png', [10, 1536], [500, 0, 720]],
  'ensemble-sequins-or': ['Portrait de mode en sequins scintillants.png', [15, 1418], [530, 0, 680]],
  'ensemble-bleu-nuit': ['Portrait élégant en brocart bleu.png', [28, 1512], [492, 10, 640]],
};
const W = 1200, H = 1500, GRIS = 112;
// agrandissement ×4 des petites vues tirées des collages
async function x4(file, ex) { const a = os.tmpdir() + '/x4-in.png', b = os.tmpdir() + '/x4-out.png'; await sharp(file).removeAlpha().extract(ex).png().toFile(a);
  execFileSync('D:/Tools/realesrgan/realesrgan-ncnn-vulkan.exe', ['-i', a, '-o', b, '-n', 'realesrgan-x4plus', '-m', 'D:/Tools/realesrgan/models'], { stdio: 'ignore' }); const o = fs.readFileSync(b); fs.unlinkSync(a); fs.unlinkSync(b); return o; }
// même gris de fond partout : seul le fond (gris, relié aux bords) est assombri, la tenue et la peau ne changent pas
async function gris(buf, sol) { const { data: d, info: { width: w, height: h } } = await sharp(buf).removeAlpha().raw().toBuffer({ resolveWithObject: true });
  let m = 0, n = 0; for (let y = h * .3 | 0; y < h * .6; y++) for (let x = 10; x < w * .12; x++) { m += d[(y * w + x) * 3 + 1]; n++; } m /= n; const g = GRIS / m; if (g > .92) return buf;
  const ok = (i) => { const a = d[i * 3], b = d[i * 3 + 1], c = d[i * 3 + 2]; return Math.max(a, b, c) - Math.min(a, b, c) < 30 && b > m * .42 && b < m * (sol && i > w * h * .8 ? 1.75 : 1.25); };
  const M = Buffer.alloc(w * h), q = [], graines = []; const put = (i) => { if (!M[i] && ok(i)) { M[i] = 255; q.push(i); } };
  for (let x = 0; x < w; x++) { put(x); put((h - 1) * w + x); } for (let y = 0; y < h; y++) { put(y * w); put(y * w + w - 1); }
  for (let i = 0; i < w * h; i++) if (Math.abs(d[i * 3 + 1] - m) < m * .08 && Math.max(d[i * 3], d[i * 3 + 1], d[i * 3 + 2]) - Math.min(d[i * 3], d[i * 3 + 1], d[i * 3 + 2]) < 14) graines.push(i); // vides entre bras et taille
  const vide = (z) => { while (q.length) { const i = q.pop(), x = i % w; if (z) z.push(i); if (x) put(i - 1); if (x < w - 1) put(i + 1); if (i >= w) put(i - w); if (i < (h - 1) * w) put(i + w); } };
  vide(); for (const i of graines) if (!M[i]) { const z = []; put(i); vide(z); if (z.length < (g < .7 ? 150 : 1500)) for (const j of z) M[j] = 1; } // petits reflets (sequins, bijoux) : pas du fond
  for (let i = 0; i < w * h; i++) if (M[i] === 1) M[i] = 0;
  const E = Buffer.from(M); // fond clair : on mord de 3 px sur le contour pour effacer le liseré
  if (g < .7) for (let p = 0; p < 3; p++) { const S = Buffer.from(E); for (let y = 1; y < h - 1; y++) for (let x = 1; x < w - 1; x++) { const i = y * w + x; if (!S[i] && (S[i - 1] || S[i + 1] || S[i - w] || S[i + w])) E[i] = 255; } }
  const B = await sharp(E, { raw: { width: w, height: h, channels: 1 } }).blur(1.6).toColourspace('b-w').raw().toBuffer();
  // fond clair : cheveux et plumes laissent passer un peu de fond, on n'assombrit que cette part
  const N = g < .7 ? await sharp(M, { raw: { width: w, height: h, channels: 1 } }).blur(9).toColourspace('b-w').raw().toBuffer() : null;
  for (let i = 0; i < w * h; i++) { const R = d[i * 3], V = d[i * 3 + 1], U = d[i * 3 + 2]; let t = B[i] / 255 * V;
    if (N && !M[i] && N[i] > 12 && R - U < 38) t = Math.max(t, Math.min(1, Math.max(0, (Math.min(R, V, U) - 22) / (m - 22))) * m * Math.min(1, N[i] / 60));
    const k = 1 - (1 - g) * Math.min(1, t / Math.max(V, 1)); for (let c = 0; c < 3; c++) d[i * 3 + c] = Math.round(d[i * 3 + c] * k); }
  return sharp(d, { raw: { width: w, height: h, channels: 3 } }).png().toBuffer(); }
async function frame(buf, [a, b]) { // tête à 5 %, pieds à 96,5 %
  const m = await sharp(buf).metadata(), coupe = b >= m.height, h = Math.round((b - a) / (coupe ? .95 : .915)), w = Math.round(h * .8);
  const top = Math.max(0, Math.round(h * .05 - a)), bot = coupe ? 0 : Math.max(0, h - m.height - top), side = Math.max(0, w - m.width), l = side >> 1, r = side - l, s = Math.round(m.width * .12);
  const strip = (x, add) => sharp(buf).extract({ left: x, top: 0, width: s, height: m.height }).resize(s + add, m.height, { fit: 'fill', kernel: 'cubic' }).png().toBuffer();
  const mid = await sharp(buf).extract({ left: s, top: 0, width: m.width - 2 * s, height: m.height }).png().toBuffer();
  const wide = await sharp({ create: { width: m.width + side, height: m.height, channels: 3, background: '#666' } }).composite([{ input: await strip(0, l), left: 0, top: 0 }, { input: mid, left: s + l, top: 0 }, { input: await strip(m.width - s, r), left: m.width - s + l, top: 0 }]).png().toBuffer();
  const ww = m.width + side, parts = [{ input: wide, left: 0, top }];
  const cap = async (y, n) => sharp(await sharp(wide).extract({ left: 0, top: y, width: ww, height: 3 }).resize(ww, n, { fit: 'fill' }).png().toBuffer()).blur(40).png().toBuffer();
  if (top) parts.push({ input: await cap(0, top), left: 0, top: 0 }); if (bot) parts.push({ input: await cap(m.height - 3, bot), left: 0, top: top + m.height });
  return sharp({ create: { width: ww, height: top + m.height + bot, channels: 3, background: '#666' } }).composite(parts).png().toBuffer();
}
const save = async (b, f, sol) => sharp(await gris(await sharp(b).png().toBuffer(), sol)).resize(W, H, { fit: 'cover', kernel: 'lanczos3' }).jpeg({ quality: 84, mozjpeg: true }).toFile(`${OUT}/${f}.jpg`);
(async () => { for (const [k, [f, box, det, ex]] of Object.entries(L)) { if (!fait(k)) continue;
  let b = await sharp(`${IN}/${f}`).removeAlpha().toBuffer(), o = box;
  if (ex) { b = await x4(`${IN}/${f}`, ex); o = box.map((v) => (v - ex.top) * 4); }
  await save(await frame(b, o), k, true);
  if (det) { const [cx, t, w] = det; await save(await sharp(b).extract({ left: Math.round(cx - w / 2), top: t, width: w, height: Math.round(w * 1.25) }).toBuffer(), k + '-detail'); }
  const c = await sharp(`${OUT}/${k}.jpg`).extract({ left: 20, top: 500, width: 120, height: 400 }).toBuffer().then((x) => sharp(x).stats()); console.log(k, c.channels.map((x) => Math.round(x.mean)).join()); }
  if (fait('veste-feston')) await save(await sharp(`${IN}/Portrait élégant en veste blanche à bordures festonnées.png`).extract({ left: 0, top: 0, width: 1086, height: 1357 }).toBuffer(), 'veste-feston-detail');
  // vues de dos tirées des collages
  if (fait('veste-feston')) await save(await x4(`${IN}/Collage mode d’une veste blanche texturée.png`, { left: 3, top: 665, width: 396, height: 495 }), 'veste-feston-dos');
  if (fait('abaya-mosaique')) await save(await x4(`${IN}/Abaya noire en velours et sequins colorés.png`, { left: 4, top: 664, width: 384, height: 480 }), 'abaya-mosaique-dos');
})();
