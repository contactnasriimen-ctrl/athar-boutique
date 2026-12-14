// Croquis d'atelier pour la DÉMO (aucune photo de collection n'existe encore) : SVG → JPEG via Chrome.
// node tools/croquis.mjs
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';
const require = createRequire('D:/Projects/_e2e-tools/');
const puppeteer = require('puppeteer-core');
const OUT = 'D:/Projects/athar/athar-boutique/demo/img/';
mkdirSync(OUT, { recursive: true });

// Chaque pièce : moitié droite (x ≥ 400) ; la gauche est son miroir. body = silhouette, det = détails miroir, free = détails non miroir.
const G = {
  'robe-ceinturee': { bg: ['#E9DCC6', '#D3BD9C'], c: '#6E4632', hook: 1,
    back: 'M399 214 C 420 214 438 206 446 194 L 452 230 L 399 300 Z',
    body: ['M512 216 C 548 232 568 290 584 372 L 606 486 C 592 498 566 504 548 502 C 536 440 518 372 490 318 Z', 'M399 318 L448 192 C 470 200 494 208 514 217 C 506 262 496 300 492 340 C 488 382 474 412 466 442 L 470 474 C 494 566 552 752 582 868 C 530 894 462 902 399 902 Z'],
    det: ['l M448 192 L 399 318', 's M456 197 L 406 326', 'l M490 250 C 486 290 488 320 492 340', 's M576 856 C 526 880 460 888 399 888', 's M599 474 C 588 484 566 490 549 489', 'f M440 486 C 450 620 476 760 500 884', 'f M418 486 C 420 640 428 780 440 896', 'f M460 486 C 486 600 526 740 556 872'],
    free: '<path d="M334 440 C 372 450 428 450 466 440 L 471 476 C 428 486 372 486 329 476 Z" fill="#3B2A21"/><path d="M388 452 q-26 -20 -44 -2 q14 26 44 14 Z M412 452 q26 -20 44 -2 q-14 26 -44 14 Z" fill="#4a3529"/><path d="M392 462 C 380 520 366 560 352 604 L 374 610 C 388 560 398 520 404 464 Z M408 462 C 418 510 424 550 426 590 L 404 594 C 406 550 402 510 398 464 Z" fill="#3B2A21"/><rect x="386" y="446" width="28" height="26" rx="5" fill="#4a3529"/>' },
  'veste-velours': { bg: ['#E6D3B6', '#C9A97E'], c: '#3B2A21', hook: 1,
    back: 'M399 236 C 424 232 440 222 448 208 L 462 250 L 399 420 Z', backc: '#B7814A',
    body: ['M538 236 C 584 256 604 330 614 430 L 628 640 C 608 652 578 654 562 648 C 556 540 548 430 512 340 Z', 'M392 500 L 452 206 C 482 216 514 224 540 238 C 530 300 520 350 516 400 C 508 450 504 480 508 520 C 516 590 534 660 544 726 C 498 746 440 748 392 738 Z'],
    det: ['p M452 206 C 470 236 486 262 498 300 L 470 316 L 486 338 C 462 400 428 456 396 506 Z', 's M452 220 C 468 246 482 268 490 298 L 460 314 L 476 338 C 454 396 424 446 400 484', 'q M446 596 L 520 584 L 524 610 L 450 622 Z', 's M448 592 L 518 580', 'f M500 420 C 490 480 490 540 500 620', 's M538 712 C 496 732 440 734 399 726', 'l M612 600 L 562 606'],
    free: '<path d="M400 500 V 738" stroke="#1d130d" stroke-width="2.5" opacity=".6"/><circle cx="386" cy="528" r="9" fill="#C8A24A"/><circle cx="386" cy="528" r="5" fill="#8f6d2a"/><circle cx="386" cy="596" r="9" fill="#C8A24A"/><circle cx="386" cy="596" r="5" fill="#8f6d2a"/>' },
  'cape-brodee': { bg: ['#4A3529', '#33231A'], c: '#E4D2B3', hook: 1, dark: 1,
    back: 'M399 222 C 420 220 436 212 444 200 L 452 240 L 399 290 Z', backc: '#B99F76',
    body: ['M399 262 C 420 250 436 228 444 198 C 486 208 520 224 544 254 C 590 330 624 520 640 716 C 570 752 480 766 399 768 Z'],
    det: ['f M470 262 C 510 400 540 560 552 736', 'f M444 280 C 462 420 476 600 480 758', 'f M520 270 C 566 400 592 560 604 724', 'g M452 214 C 444 240 426 262 408 274 L 408 766', 's M634 700 C 566 736 480 750 412 752', 's M632 684 C 564 720 480 734 412 736', 'o'],
    free: '<path d="M400 268 V 768" stroke="#5b4631" stroke-width="2.5" opacity=".7"/><circle cx="400" cy="276" r="11" fill="#C8A24A"/><circle cx="400" cy="276" r="6" fill="#8f6d2a"/>' },
  'abaya-soir': { bg: ['#EFE5D3', '#D8C3A5'], c: '#2E2019', hook: 1,
    back: 'M399 204 C 418 202 432 196 440 186 L 446 216 L 399 244 Z', backc: '#6E4632',
    body: ['M399 236 C 416 226 430 208 438 184 C 474 194 506 204 530 222 C 590 290 634 400 668 520 C 644 556 604 584 566 594 C 572 690 590 800 604 908 C 540 930 466 936 399 936 Z'],
    det: ['f M528 226 C 544 330 556 470 566 594', 'f M470 250 C 490 460 500 720 512 924', 'f M440 260 C 446 480 448 720 454 932', 'g M446 200 C 440 222 424 240 410 250 L 410 934', 's M660 516 C 636 548 600 572 566 582', 's M652 508 C 630 536 598 558 562 568', 's M602 892 C 540 914 466 920 412 920'],
    free: '<path d="M400 240 V 936" stroke="#0f0906" stroke-width="2.5" opacity=".7"/>' },
  'chemise-popeline': { bg: ['#B98A58', '#9A6C3C'], c: '#FAF5EC', hook: 1, dark: 1,
    back: 'M399 214 C 420 212 434 204 440 192 L 448 224 L 399 262 Z', backc: '#D9CBB2',
    body: ['M524 222 C 570 240 594 310 608 410 L 634 612 C 612 628 586 632 566 628 C 556 530 540 420 504 330 Z', 'M399 252 L 442 196 C 474 206 502 212 526 224 C 516 280 510 330 510 380 C 510 500 518 620 526 716 C 500 752 440 770 399 762 Z'],
    det: ['p M442 190 C 456 206 462 224 462 246 L 428 282 L 399 250 Z', 's M446 204 C 453 218 455 230 454 243 L 428 270 L 408 250', 'f M496 270 C 486 400 488 560 496 720', 'f M460 300 C 452 440 454 600 458 748', 's M518 708 C 494 738 440 754 408 749', 'q M633 586 L 564 600 L 566 630 C 590 632 616 628 636 614 Z', 's M630 592 L 566 605'],
    free: '<path d="M384 262 V 764 M416 262 V 764" stroke="#b9a88a" stroke-width="2" opacity=".8"/>' + [300, 372, 444, 516, 588, 660, 722].map((y) => `<circle cx="400" cy="${y}" r="6.5" fill="#B7814A"/><circle cx="398" cy="${y - 1}" r="2" fill="#f3dcb8"/>`).join('') },
  'pantalon-large': { bg: ['#F3EBDD', '#DCC9AC'], c: '#B7814A', clips: 1,
    body: ['M399 250 L 486 250 C 492 290 504 330 514 372 C 534 520 556 720 566 904 C 528 920 464 920 430 912 C 426 760 416 590 399 470 Z'],
    det: ['f M470 300 C 486 480 498 700 504 916', 'l M486 250 L 490 284 L 399 284', 's M488 276 L 399 276', 's M486 258 L 399 258', 'l M462 296 C 470 330 488 352 508 360', 's M456 298 C 466 336 486 360 510 368', 's M564 890 C 528 904 464 904 431 898', 'f M418 480 C 440 620 450 780 452 914'],
    free: '<path d="M400 284 V 470" stroke="#6a4219" stroke-width="2.5" opacity=".7"/><path d="M408 286 C 418 350 416 400 402 436" fill="none" stroke="#6a4219" stroke-width="2" stroke-dasharray="7 5" opacity=".8"/><circle cx="400" cy="267" r="7" fill="#3B2A21"/>' },
  'pochette-signee': { bg: ['#7A5039', '#573524'], c: '#D8B88C', acc: 1, dark: 1,
    body: ['M399 360 L 628 360 C 640 360 648 368 648 380 L 648 640 C 648 654 638 664 624 664 L 399 664 Z'],
    det: ['s M399 650 L 622 650 C 630 650 634 646 634 638 L 634 384'],
    free: '<path d="M152 372 C 152 362 160 356 170 356 H 630 C 640 356 648 362 648 372 L 420 546 C 408 556 392 556 380 546 Z" fill="#CFAB7C"/><path d="M152 372 L 380 546 C 392 556 408 556 420 546 L 648 372" fill="none" stroke="#8a6238" stroke-width="2.5"/><path d="M176 372 L 388 532 C 396 538 404 538 412 532 L 624 372" fill="none" stroke="#6E4632" stroke-width="3" stroke-dasharray="11 7" stroke-linecap="round"/><circle cx="400" cy="548" r="17" fill="#C8A24A"/><circle cx="400" cy="548" r="10" fill="#a37f33"/><path d="M160 366 C 120 250 250 150 400 150 C 550 150 680 250 640 366" fill="none" stroke="#C8A24A" stroke-width="7" stroke-dasharray="3 9" stroke-linecap="round"/>' },
  'foulard-soie': { bg: ['#DCC6A4', '#C1A176'], c: '#EEE3D0', acc: 1,
    body: ['M399 240 L 640 480 C 648 488 648 496 640 504 L 399 748 Z'],
    det: ['g M399 276 L 606 484 C 612 490 612 494 606 500 L 399 710', 'b M399 300 L 590 492 L 399 686 Z', 's M399 330 L 560 492 L 399 654'],
    free: '<g transform="translate(400 492) scale(2.1)"><circle r="46" fill="none" stroke="#6E4632" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="5.17 3.59"/><circle r="38" fill="none" stroke="#B7814A" stroke-width=".9"/><path fill="#6E4632" d="M-5.12 -20.38L-2.77 14.4C-2.72 14.9 -2.46 15.2 -2.02 15.28C-1.57 15.37 -1.23 15.21 -1.01 14.82L5.21 5.08L2.86 -29.78C2.8 -30.29 2.55 -30.58 2.1 -30.67C1.65 -30.75 1.29 -30.6 1.01 -30.2Z"/><path fill="#B7814A" d="M3.3 -13C4.05 -13 4.8 -13.05 5.55 -13.16C6.31 -13.27 6.9 -13.44 7.33 -13.68C8.29 -14.24 9.09 -14.93 9.71 -15.77L12.3 -19.52C12.6 -21.1 12 -21.73 9.17 -23.22C10.4 -23.9 11.8 -24.34 12.05 -24.52L13.53 -26.72C14.1 -28.1 13.5 -28.8 9.28 -26.28C7 -24 5.21 -21 5.21 -20.13C5.3 -18.5 6.8 -17.6 8.45 -17.28L4.6 -15.66C1.3 -14 1.4 -13 3.3 -13Z"/></g><path d="M210 380 C 320 430 460 420 590 350 M180 560 C 320 600 480 590 610 540" fill="none" stroke="#6E4632" stroke-width="16" opacity=".1" filter="url(#soft)"/>' },
};
const M = 'matrix(-1 0 0 1 800 0)';
function svg(k, vb = '48 40 704 880') {
  const g = G[k], st = g.dark && g.c > '#C' ? '#B7814A' : (g.c < '#8' ? '#D9AE78' : '#6E4632');
  const ln = g.c < '#8' ? '#000' : '#4a2c12';
  const both = (x) => `<g>${x}</g><g transform="${M}">${x}</g>`;
  const det = (g.det || []).map((d) => { const t = d[0], p = d.slice(2);
    if (t === 'l') return `<path d="${p}" fill="none" stroke="${ln}" stroke-width="2.5" opacity=".45"/>`;
    if (t === 's') return `<path d="${p}" fill="none" stroke="${st}" stroke-width="2.6" stroke-dasharray="9 6.5" stroke-linecap="round" opacity=".95"/>`;
    if (t === 'f') return `<path d="${p}" fill="none" stroke="#000" stroke-width="15" opacity=".2" filter="url(#soft)"/><path d="${p}" fill="none" stroke="#fff" stroke-width="9" opacity=".16" filter="url(#soft)" transform="translate(-13 0)"/>`;
    if (t === 'p') return `<path d="${p}" fill="${g.c}" stroke="${ln}" stroke-opacity=".5" stroke-width="2"/><path d="${p}" fill="#fff" opacity=".07"/>`;
    if (t === 'q') return `<path d="${p}" fill="${g.c}" stroke="${ln}" stroke-opacity=".5" stroke-width="2"/>`;
    if (t === 'g') return `<path d="${p}" fill="none" stroke="#B7814A" stroke-width="13" opacity=".95"/><path d="${p}" fill="none" stroke="#F0D2A2" stroke-width="3" stroke-dasharray="5 6" stroke-linecap="round"/>`;
    if (t === 'b') return `<path d="${p}" fill="#D8C3A5" opacity=".65"/>`;
    if (t === 'o') return [[448, 330], [448, 420], [448, 510], [448, 600], [448, 690]].map(([x, y]) => `<g transform="translate(${x} ${y})" fill="none" stroke="#B7814A" stroke-width="3" stroke-linecap="round"><path d="M0 -26 C 18 -12 18 12 0 26 C -18 12 -18 -12 0 -26 Z"/><path d="M0 -12 V 12 M-8 0 H 8"/><path d="M20 -18 q12 6 10 18 M20 18 q12 -6 10 -18" stroke-dasharray="4 5"/></g>`).join('');
    return ''; }).join('');
  const edge = g.acc ? '' : `stroke="${ln}" stroke-opacity=".35" stroke-width="2"`;
  const sil = g.body.map((p) => `<path d="${p}"/>`).join('');
  const hanger = g.hook ? `<g fill="none" stroke="#C8A24A" stroke-width="7" stroke-linecap="round"><path d="M400 190 V 150 C 400 138 424 134 424 112 C 424 92 396 86 384 102"/></g><path d="M400 176 C 360 190 320 204 286 214 L 290 226 C 330 216 370 206 400 206 C 430 206 470 216 510 226 L 514 214 C 480 204 440 190 400 176 Z" fill="#8E6444"/>`
    : g.clips ? `<g fill="none" stroke="#C8A24A" stroke-width="7" stroke-linecap="round"><path d="M400 214 V 150 C 400 138 424 134 424 112 C 424 92 396 86 384 102"/></g><rect x="306" y="208" width="188" height="13" rx="6" fill="#8E6444"/><rect x="326" y="216" width="26" height="46" rx="4" fill="#C8A24A"/><rect x="448" y="216" width="26" height="46" rx="4" fill="#C8A24A"/>` : '';
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vb}" width="800" height="1000"><defs>
  <linearGradient id="bg" x1="0" y1="0" x2=".5" y2="1"><stop offset="0" stop-color="${g.bg[0]}"/><stop offset="1" stop-color="${g.bg[1]}"/></linearGradient>
  <linearGradient id="sh" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity=".22"/><stop offset=".42" stop-color="#fff" stop-opacity=".03"/><stop offset="1" stop-color="#1a0d05" stop-opacity=".34"/></linearGradient>
  <linearGradient id="sv" x1="0" y1="0" x2="0" y2="1"><stop offset=".6" stop-color="#1a0d05" stop-opacity="0"/><stop offset="1" stop-color="#1a0d05" stop-opacity=".2"/></linearGradient>
  <filter id="soft" filterUnits="userSpaceOnUse" x="0" y="0" width="800" height="1000"><feGaussianBlur stdDeviation="8"/></filter><filter id="wide" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="26"/></filter>
  <filter id="tex" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".85 .55" numOctaves="2" seed="4"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 .55 -.16"/></filter>
  <clipPath id="cl">${g.body.map((p) => `<path d="${p}"/><path d="${p}" transform="${M}"/>`).join('')}</clipPath></defs>
  <rect width="800" height="1000" fill="url(#bg)"/>
  <g filter="url(#wide)" fill="#fff" opacity="${g.dark ? .1 : .38}"><path d="M470 40 L 640 0 L 640 470 L 470 520 Z"/><path d="M670 -10 L 800 -40 L 800 420 L 670 460 Z"/></g>
  <g transform="translate(26 30)" filter="url(#wide)" opacity=".38" fill="#1a0d05">${both(sil)}</g>
  ${hanger}${g.back ? both(`<path d="${g.back}" fill="${g.backc || g.c}"/><path d="${g.back}" fill="#000" opacity=".28"/>`) : ''}
  ${both(g.body.map((p) => `<path d="${p}" fill="${g.c}" ${edge}/>`).join(''))}
  <g clip-path="url(#cl)">${both(det)}<rect width="800" height="1000" fill="url(#sh)"/><rect width="800" height="1000" fill="url(#sv)"/></g>
  ${g.free || ''}<g clip-path="url(#cl)"><rect width="800" height="1000" filter="url(#tex)" opacity=".3"/></g></svg>`;
}
const ZOOM = { 'robe-ceinturee': '230 330 320 400', 'veste-velours': '300 200 320 400', 'cape-brodee': '330 190 320 400', 'abaya-soir': '360 360 340 425', 'chemise-popeline': '280 170 320 400', 'pantalon-large': '270 190 320 400', 'pochette-signee': '260 420 320 400', 'foulard-soie': '300 330 360 450' };
const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
const p = await b.newPage(); await p.setViewport({ width: 800, height: 1000 });
for (const k of Object.keys(G)) for (const [s, vb] of [['', undefined], ['-detail', ZOOM[k]]]) {
  const full = ['robe-ceinturee','abaya-soir','pantalon-large'].includes(k) ? '24 48 760 950' : undefined;
  await p.setContent(`<body style="margin:0">${svg(k, vb || full)}</body>`); await p.screenshot({ path: `${OUT}${k}${s}.jpg`, type: 'jpeg', quality: 84 });
}
await b.close(); console.log('croquis :', Object.keys(G).length * 2);
