/* ATHAR · أثر — boutique en ligne (produits, panier, commande, suivi, essayage, liste).
   Les pièces, prix, stock et réglages viennent du tableau de bord (window.ATHAR). */
{
const B = window.ATHAR || { products: [], lines: {}, palette: {} };
const IMG = "assets/img/";
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const src = (s) => (s && s.includes("/") ? s : IMG + s);
const icon = (n) => `<svg aria-hidden="true"><use href="#i-${n}"/></svg>`;
let LANG = "fr";
const L = (fr, ar) => (LANG === "ar" ? ar || fr : fr || ar);
const fmt = (v) => (Math.round(v * 1000) % 1000 === 0 ? String(Math.round(v)).replace(/\B(?=(\d{3})+(?!\d))/g, " ") : v.toFixed(3).replace(".", ",")) + (LANG === "ar" ? " د.ت" : " DT");
const store = { get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }, set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }, json(k, d) { try { return JSON.parse(this.get(k)) || d; } catch (e) { return d; } } };
const wa = (t) => `https://wa.me/${B.whatsapp}?text=${encodeURIComponent(t)}`;
const toast = (m) => { const t = $("#toast"); t.textContent = m; t.classList.add("on"); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove("on"), 2600); };
const reduced = matchMedia("(prefers-reduced-motion:reduce)").matches;
const COL = B.palette || {};
const LINES = B.lines || {};
const SIZES = ["36", "38", "40", "42", "44"];
const P = (B.products || []).map((p) => ({ ...p, stock: p.stock || {}, img: p.img || [] }));
const total = (p) => Object.values(p.stock).reduce((s, n) => s + n, 0);
/* accessoires : le stock est tenu sur une seule taille → « taille unique » côté cliente */
const oneSize = (p) => p.line === "acc" && SIZES.filter((s) => s in p.stock && p.stock[s] > 0).length <= 1;
const sizeName = (p, s) => (p && p.line === "acc" && oneSize(p) ? L("Taille unique", "مقاس واحد") : L("Taille ", "المقاس ") + s);
const colsOf = (p) => p.cols.filter((c) => COL[c]);
const phone = (v) => { let d = String(v || "").replace(/\D+/g, ""); if (d.startsWith("00216")) d = d.slice(5); else if (d.length === 11 && d.startsWith("216")) d = d.slice(3); return d; };
const okPhone = (v) => /^[2-9]\d{7}$/.test(phone(v));
const okMail = (v) => /^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(v);
const api = async (a, body) => {
  let r; try { r = await fetch(`api.php?a=${a}`, { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": B.csrf }, body: JSON.stringify({ lang: LANG, ...body }) }); }
  catch (e) { throw new Error(L("Connexion interrompue. Vérifiez internet, puis réessayez : rien n’est perdu.", "انقطع الاتصال. تحقّقي من الإنترنت ثم حاولي مجدداً، لم يضع شيء.")); }
  const j = await r.json().catch(() => ({}));
  if (!j.ok) throw new Error(j.error === "session" ? L("La page est ouverte depuis longtemps. Rechargez-la : votre panier est conservé.", "الصفحة مفتوحة منذ مدة. أعيدي تحميلها، سلّتك محفوظة.") : j.error || L("Une erreur est survenue, réessayez.", "حدث خطأ، حاولي مجدداً."));
  return j; };

/* ---------- contenus ---------- */
const ANN = [["Vous payez <b>à la livraison</b>", "الدفع <b>عند الاستلام</b>"],
  ...(B.free > 0 ? [[() => `Livraison <b>offerte</b> dès ${fmt(B.free)}`, () => `التوصيل <b>مجاني</b> ابتداءً من ${fmt(B.free)}`]] : []),
  ["Essayage au <b>showroom du Lac 2</b>", "القياس في <b>البحيرة 2</b>"]];
const LINE_TXT = { ess: ["Chemises, pantalons et robes à porter du bureau au dîner.", "قمصان وسراويل وفساتين من العمل إلى العشاء."], sig: ["Les pièces qui portent la main de l’atelier : velours, galons, surpiqûres.", "قطع تحمل يد الورشة: قطيفة وسفيفة ودرز."],
  cer: ["Pour les mariages et les soirées, prêtes sans des semaines d’attente.", "للأعراس والسهرات، جاهزة دون أسابيع من الانتظار."], acc: ["Pochettes et foulards, à offrir ou à garder.", "حقائب صغيرة وفولارات، للإهداء أو لك."] };
const FIT = [["36", 84, 66, 92], ["38", 88, 70, 96], ["40", 92, 74, 100], ["42", 96, 78, 104], ["44", 100, 82, 108]];
const PAGES = {
  livraison: () => L(`<h2>Livraison et paiement</h2>
    <p>Nous livrons dans les 24 gouvernorats, en 48 à 72 heures ouvrées après la confirmation de votre commande.</p>
    <ul><li>Frais de livraison : ${B.shipping ? fmt(B.shipping) : "offerts"}${B.free > 0 ? `, offerts dès ${fmt(B.free)} d’achat` : ""}.</li>
    <li>Paiement en espèces, au livreur, à la réception.</li><li>Nous vous appelons ou vous écrivons pour confirmer chaque commande.</li>
    <li>Chaque pièce est expédiée dans son coffret ou sa pochette ATHAR.</li></ul>`,
    `<h2>التوصيل والدفع</h2><p>نوصّل إلى الولايات الـ24 خلال 48 إلى 72 ساعة عمل بعد تأكيد طلبك.</p>
    <ul><li>معلوم التوصيل: ${B.shipping ? fmt(B.shipping) : "مجاني"}${B.free > 0 ? `، مجاني ابتداءً من ${fmt(B.free)}` : ""}.</li><li>الدفع نقداً لعامل التوصيل عند الاستلام.</li>
    <li>نتصل بك أو نراسلك لتأكيد كل طلب.</li><li>كل قطعة تُرسل في علبتها أو كيسها من أثر.</li></ul>`),
  retours: () => L(`<h2>Échanges et retours</h2>
    <ul><li>Échange possible sous 7 jours après réception, pour une autre taille ou une autre pièce.</li><li>La pièce doit être non portée, avec ses étiquettes.</li>
    <li>L’échange se fait au showroom des Berges du Lac 2 ou par livraison (frais de retour à votre charge, sauf erreur de notre part).</li>
    <li>Les pièces Cérémonie retouchées à votre mesure ne sont ni reprises ni échangées.</li></ul><p>Pour toute demande, écrivez-nous avec votre numéro de commande.</p>`,
    `<h2>الاستبدال والإرجاع</h2><ul><li>يمكن الاستبدال خلال 7 أيام من الاستلام، بمقاس أو قطعة أخرى.</li><li>يجب أن تكون القطعة غير ملبوسة ومع بطاقاتها.</li>
    <li>يتمّ الاستبدال في صالة العرض بضفاف البحيرة 2 أو عبر التوصيل (معلوم الإرجاع على حسابك إلا في حالة خطأ منا).</li><li>قطع الأفراح المعدّلة على مقاسك لا تُسترجع ولا تُستبدل.</li></ul><p>لأي طلب، راسلينا مع رقم الطلب.</p>`),
  tailles: () => `<h2>${L("Trouver ma taille", "اعرفي مقاسك")}</h2>
    <p>${L("Entrez vos mesures en centimètres, même une seule. Nous vous indiquons la taille la plus confortable.", "أدخلي قياساتك بالسنتيمتر، حتى قياساً واحداً. نقترح عليك المقاس الأريح.")}</p>
    <div class="fit">${[["b", L("Poitrine", "الصدر"), 88], ["w", L("Tour de taille", "الخصر"), 70], ["h", L("Hanches", "الأرداف"), 96]].map(([k, l, ph]) => `<label>${l}<input id="fit-${k}" inputmode="numeric" maxlength="3" placeholder="${ph}"></label>`).join("")}</div><p class="fit-r" id="fitR" role="status"></p>
    <table><tr><th>${L("Taille", "المقاس")}</th><th>${L("Poitrine", "الصدر")}</th><th>${L("Tour de taille", "الخصر")}</th><th>${L("Hanches", "الأرداف")}</th></tr>
    ${FIT.map((r) => `<tr data-s="${r[0]}"><td><b>${r[0]}</b></td><td>${r[1]}</td><td>${r[2]}</td><td>${r[3]}</td></tr>`).join("")}</table>`,
  contact: () => `<h2>${L("Contact", "اتصال")}</h2>
    <p class="js-wa-p"${B.whatsapp ? "" : " hidden"}><b>WhatsApp</b> : <a class="u" href="${wa(L("Bonjour ATHAR,", "مرحباً أثر،"))}" target="_blank" rel="noopener">${L("nous écrire", "راسلينا")}</a></p>
    <p><b>E-mail</b> : <a class="u" href="mailto:contact@athar-tn.com">contact@athar-tn.com</a></p>
    <p><b>Showroom</b> : ${L("Les Berges du Lac 2, Tunis, sur rendez-vous.", "ضفاف البحيرة 2، تونس، بموعد مسبق.")}</p>
    ${B.instagram ? `<p><b>Instagram</b> : <a class="u" href="${esc(B.instagram)}" target="_blank" rel="noopener">@athar.tunis</a></p>` : ""}`,
  suivi: () => { const last = store.json("athar-last", {}); return `<h2>${L("Suivre ma commande", "تتبّع طلبي")}</h2>
    <p>${L("La référence vous a été donnée à la fin de la commande. Elle commence par ATH.", "الرقم المرجعي أُعطي لك عند نهاية الطلب، ويبدأ بـ ATH.")}</p>
    <form class="trk" id="trk" novalidate><div class="row2"><label>${L("Référence", "رقم الطلب")}<input id="tk-ref" dir="ltr" autocapitalize="characters" placeholder="ATH-261214-0001" value="${esc(last.ref)}"></label>
    <label>${L("Téléphone", "الهاتف")}<input id="tk-tel" class="js-tel" type="tel" inputmode="numeric" dir="ltr" placeholder="98 123 456" value="${esc(last.phone)}"></label></div>
    <button class="btn dark full">${L("Voir où elle en est", "أين وصل طلبي؟")}</button></form><div id="tkR" role="status"></div>`; },
};
const FLOW = [["nouvelle", "Reçue", "تمّ الاستلام"], ["confirmee", "Confirmée avec vous", "تمّ التأكيد معك"], ["preparation", "En préparation à l’atelier", "قيد التحضير في الورشة"], ["expediee", "En route vers vous", "في الطريق إليك"], ["livree", "Livrée", "تمّ التسليم"]];

/* ---------- langue ---------- */
function setLang(l) {
  LANG = l; document.documentElement.lang = l; document.documentElement.dir = l === "ar" ? "rtl" : "ltr";
  $$(".lang button").forEach((b) => { b.classList.toggle("on", b.dataset.l === l); b.setAttribute("aria-pressed", b.dataset.l === l); }); store.set("athar-lang", l);
  $("#q").placeholder = L("Rechercher une pièce", "ابحثي عن قطعة");
  $$("#sort option").forEach((o, i) => (o.textContent = [L("Nouveautés d’abord", "الأحدث أولاً"), L("Prix croissant", "السعر تصاعدياً"), L("Prix décroissant", "السعر تنازلياً")][i]));
  $("#fSize").innerHTML = `<option value="">${L("Toutes les tailles", "كل المقاسات")}</option>` + SIZES.map((s) => `<option value="${s}"${fSize === s ? " selected" : ""}>${L("Taille", "المقاس")} ${s}</option>`).join("");
  renderAnn(); renderLines(); renderChips(); renderGrid(); renderCart(); renderFav(); links();
  if (cur) drawProd(); if ($("#page").classList.contains("on") && pageKey) drawPage(pageKey);
}
$$(".lang button").forEach((b) => b.addEventListener("click", () => setLang(b.dataset.l)));

/* ---------- bandeau ---------- */
let aIdx = 0;
const tv = (x) => (typeof x === "function" ? x() : x);
function renderAnn() { $("#annIn").innerHTML = ANN.map(([f, a]) => `<div>${L(tv(f), tv(a))}</div>`).join(""); $("#annIn").style.transform = `translateY(${-38 * aIdx}px)`; }
if (!reduced) setInterval(() => { aIdx = (aIdx + 1) % ANN.length; $("#annIn").style.transform = `translateY(${-38 * aIdx}px)`; }, 5000);

/* ---------- « أثر » cousu au fil, une fois à l'ouverture ---------- */
(function sew() {
  const svg = $("#sew"); if (!svg || reduced || document.hidden) return;
  const fills = $$(".fills path", svg), sts = $$(".sts path", svg), tail = $(".tail", svg), needle = $("#needle");
  const NS = "http://www.w3.org/2000/svg", defs = $("defs", svg);
  // chaque trait est révélé par un masque qui avance avec l'aiguille
  const runs = [...sts, tail].map((p, i) => { const m = document.createElementNS(NS, "mask"); m.id = "mk" + i; m.setAttribute("maskUnits", "userSpaceOnUse"); ["x", "y", "width", "height"].forEach((a, j) => m.setAttribute(a, [-70, -20, 140, 140][j]));
    const c = document.createElementNS(NS, "path"), len = p.getTotalLength(); c.setAttribute("d", p.getAttribute("d")); c.setAttribute("style", `fill:none;stroke:#fff;stroke-width:2.4;stroke-dasharray:${len} ${len};stroke-dashoffset:${len}`);
    m.append(c); defs.append(m); p.setAttribute("mask", `url(#mk${i})`); return { p, c, len }; });
  fills.forEach((f) => { f.style.opacity = 0; f.style.transition = "opacity .7s"; });
  const all = runs.reduce((s, r) => s + r.len, 0), T = 3400; let t0 = null;
  const step = (t) => { t0 ??= t; const k = Math.min(1, (t - t0) / T); let d = all * (k < .5 ? 2 * k * k : 1 - (2 - 2 * k) ** 2 / 2); let at = null;
    runs.forEach((r, i) => { const x = Math.max(0, Math.min(r.len, d)); r.c.style.strokeDashoffset = r.len - x; if (d > 0 && d <= r.len) at = r.p.getPointAtLength(x); if (d >= r.len && fills[i]) fills[i].style.opacity = 1; d -= r.len; });
    if (at) { needle.style.opacity = 1; needle.setAttribute("transform", `translate(${at.x} ${at.y})`); }
    if (k < 1) requestAnimationFrame(step); else { needle.style.transition = "opacity .5s"; needle.style.opacity = 0; runs.forEach((r) => r.p.removeAttribute("mask")); } };
  requestAnimationFrame(step);
})();

/* ---------- en-tête, menu ---------- */
addEventListener("scroll", () => $("#hdr").classList.toggle("sc", scrollY > 10), { passive: true });
const menu = (on) => { const m = $("#mnav"); m.classList.toggle("open", on); m.inert = !on; document.body.style.overflow = on ? "hidden" : ""; (on ? $("#mclose") : $("#burger")).focus({ preventScroll: true }); };
$("#burger").onclick = () => menu(true); $("#mclose").onclick = () => menu(false);
document.addEventListener("click", (e) => {
  const f = e.target.closest("[data-f]"); if (f) { filter = f.dataset.f; fSize = ""; $("#fSize").value = ""; renderChips(); renderGrid(); }
  const pg = e.target.closest("[data-page]");
  if (e.target.closest("#mnav a") && $("#mnav").classList.contains("open")) menu(false);
  if (pg) { e.preventDefault(); openPage(pg.dataset.page); }
});

/* ---------- lignes ---------- */
function renderLines() {
  $("#catGrid").innerHTML = Object.entries(LINES).map(([k, [fr, ar]]) => { const n = P.filter((p) => p.line === k).length;
    return `<a href="#collection" data-f="${k}"><b>${esc(L(fr, ar))}</b><p>${esc(L(...(LINE_TXT[k] || ["", ""])))}</p><span class="o" lang="${LANG === "ar" ? "fr" : "ar"}">${esc(L(ar, fr))}</span>
      <span class="n">${n ? L(`${n} pièce${n > 1 ? "s" : ""}`, n === 1 ? "قطعة واحدة" : n === 2 ? "قطعتان" : `${n} قطع`) : L("Bientôt", "قريباً")}</span></a>`; }).join("");
}

/* ---------- collection ---------- */
let filter = "all", sort = "new", fSize = "";
function list() {
  let r = P.filter((p) => (filter === "all" || (filter === "new" ? p.new : p.line === filter)) && (!fSize || (p.stock[fSize] || 0) > 0 && p.line !== "acc"));
  if (sort === "asc") r = [...r].sort((a, b) => a.price - b.price); if (sort === "desc") r = [...r].sort((a, b) => b.price - a.price);
  return [...r.filter((p) => total(p) > 0), ...r.filter((p) => total(p) <= 0)]; // épuisées à la fin
}
function renderChips() {
  const cnt = (k) => (k === "all" ? P.length : k === "new" ? P.filter((p) => p.new).length : P.filter((p) => p.line === k).length);
  $("#chips").hidden = $("#sorts").hidden = !P.length; $("#chips").style.display = $("#sorts").style.display = P.length ? "" : "none";
  const opts = [["all", L("Tout", "الكل")], ["new", L("Nouveautés", "الجديد")], ...Object.entries(LINES).map(([k, v]) => [k, L(...v)])].filter(([k]) => cnt(k) || k === filter);
  $("#chips").innerHTML = opts.map(([k, l]) => `<button class="${filter === k ? "on" : ""}" aria-pressed="${filter === k}" data-c="${k}">${esc(l)}<i>${cnt(k)}</i></button>`).join("");
  $$("#chips button").forEach((b) => (b.onclick = () => { filter = b.dataset.c; renderChips(); renderGrid(); }));
  $("#collTitle").innerHTML = !P.length ? L("La première <i>collection</i>", "أول <i>مجموعة</i>") : filter === "all" ? L("La <i>collection</i>", "<i>المجموعة</i>") : filter === "new" ? L("Les <i>nouveautés</i>", "<i>الجديد</i>") : `<i>${esc(L(...LINES[filter]))}</i>`;
}
$("#sort").onchange = (e) => { sort = e.target.value; renderGrid(); };
$("#fSize").onchange = (e) => { fSize = e.target.value; renderGrid(); };
const card = (p) => { const out = total(p) <= 0, one = oneSize(p), nm = esc(L(p.fr, p.ar));
  const quick = out || !B.open ? "" : `<div class="qk"><span>${one ? L("Ajout rapide", "إضافة سريعة") : L("Ajouter ma taille", "أضيفي مقاسك")}</span>${(one ? SIZES.filter((s) => p.stock[s] > 0) : SIZES).map((s) => `<button data-q="${s}" ${(p.stock[s] || 0) > 0 ? "" : "disabled"}>${one ? L("Au panier", "إلى السلة") : s}</button>`).join("")}</div>`;
  return `<article class="card ${out ? "out" : ""}" data-s="${esc(p.slug)}"><div class="im">${p.img[0] ? `<img class="a" src="${esc(src(p.img[0]))}" alt="${nm}" loading="lazy">` : ""}${p.img[1] ? `<img class="b" src="${esc(src(p.img[1]))}" alt="" loading="lazy">` : ""}
    <button class="ov" data-open aria-label="${nm}"></button>
    <div class="tg">${out ? `<span class="so">${L("Épuisé", "نفد")}</span>` : p.new ? `<span>${L("Nouveau", "جديد")}</span>` : ""}</div>
    <button class="ic hf ${favs.includes(p.slug) ? "on" : ""}" data-fav="${esc(p.slug)}" aria-label="${L("Favori", "مفضّلة")}">${icon("heart")}</button>${quick}</div>
    <div class="meta"><h3>${nm}</h3><div class="pr">${fmt(p.price)}</div></div>
    <div class="sub"><span>${esc(L(...(LINES[p.line] || ["", ""])))}</span><span class="sw">${colsOf(p).map((x) => `<i style="background:${COL[x][0]}" title="${esc(L(COL[x][1], COL[x][2]))}"></i>`).join("")}</span></div></article>`; };
function renderGrid() {
  const r = list(), g = $("#grid");
  if (!P.length) g.innerHTML = `<div class="empty"><img src="${IMG}pk-open.jpg" alt=""><div><h3>${L("Elle se coud en ce moment", "تُخاط في هذه اللحظة")}</h3>
      <p>${L("Laissez votre e-mail ou votre numéro : vous la découvrirez avant tout le monde. Ou venez la voir au showroom du Lac 2.", "اتركي بريدك أو رقمك لتكتشفيها قبل الجميع، أو تعالي لرؤيتها في صالة العرض بالبحيرة 2.")}</p>
      <div class="ctas"><a class="btn dark" href="#newsForm">${L("Être prévenue", "أعلميني")}</a><a class="btn ghost" href="#rdv">${L("Prendre rendez-vous", "احجزي موعداً")}</a></div></div></div>`;
  else if (!r.length) { g.innerHTML = `<div class="none"><h3>${fSize ? L(`Rien en taille ${fSize} ici pour le moment`, `لا شيء بالمقاس ${fSize} هنا حالياً`) : L("Les premières pièces arrivent", "القطع الأولى في الطريق")}</h3><p>${L("Regardez le reste de la collection, ou prenez rendez-vous : l’atelier ajuste les pièces.", "شاهدي بقية المجموعة أو احجزي موعداً: الورشة تعدّل القطع.")}</p><button class="btn ghost" id="clr">${L("Voir toute la collection", "شاهدي كل المجموعة")}</button></div>`;
    $("#clr").onclick = () => { filter = "all"; fSize = ""; $("#fSize").value = ""; renderChips(); renderGrid(); }; }
  else g.innerHTML = r.map(card).join(""); g.classList.toggle("tri", r.length % 3 === 0 && r.length % 4 !== 0); // 3 par rangée quand 4 laisserait un trou
  bindCards(g);
}
function bindCards(root) {
  $$(".card[data-s]", root).forEach((c) => { $("[data-open]", c).onclick = () => openProd(c.dataset.s);
    $$("[data-q]", c).forEach((b) => (b.onclick = () => { const p = P.find((x) => x.slug === c.dataset.s); addCart({ id: p.id, slug: p.slug, size: b.dataset.q, color: colsOf(p)[0] || "", qty: 1 }); closeAll(); open("#cart"); })); });
  $$("[data-fav]", root).forEach((b) => (b.onclick = () => toggleFav(b.dataset.fav)));
}

/* ---------- favoris ---------- */
let favs = store.json("athar-fav", []).filter((s) => P.some((p) => p.slug === s));
function toggleFav(s) { favs = favs.includes(s) ? favs.filter((x) => x !== s) : [...favs, s]; store.set("athar-fav", JSON.stringify(favs)); $$(`[data-fav="${CSS.escape(s)}"]`).forEach((b) => b.classList.toggle("on", favs.includes(s))); if (cur) $("#pFav").classList.toggle("on", favs.includes(cur.slug)); renderFav(); toast(favs.includes(s) ? L("Ajoutée aux favoris", "أضيفت إلى المفضّلة") : L("Retirée des favoris", "حُذفت من المفضّلة")); }
function renderFav() {
  $("#favN").textContent = favs.length || ""; const items = P.filter((p) => favs.includes(p.slug));
  $("#favBody").innerHTML = items.length ? `<div class="grid two">${items.map(card).join("")}</div>` : `<div class="blank">${icon("heart")}${L("Touchez le cœur d’une pièce pour la garder ici.", "اضغطي على القلب لحفظ القطعة هنا.")}</div>`;
  bindCards($("#favBody"));
}

/* ---------- fiche produit ---------- */
let cur = null, gI = 0, size = null, cI = 0, qn = 1;
function openProd(slug) {
  const p = P.find((x) => x.slug === slug); if (!p) return; cur = p; gI = 0; cI = 0; qn = 1;
  const av = SIZES.filter((s) => (p.stock[s] || 0) > 0); size = av.length === 1 ? av[0] : null; // jamais de taille choisie à la place de la cliente
  $("#pGal").innerHTML = p.img.map((s, i) => `<img src="${esc(src(s))}" alt="${esc(L(p.fr, p.ar))}" data-i="${i}">`).join("");
  $("#pTh").innerHTML = p.img.length > 1 ? p.img.map((s, i) => `<button data-i="${i}" aria-label="Photo ${i + 1}"><img src="${esc(src(s))}" alt=""></button>`).join("") : "";
  $$("#pTh button").forEach((d) => (d.onclick = () => go(+d.dataset.i))); go(0);
  drawProd(); $("#pInf").scrollTop = 0; $("#prod").scrollTop = 0; open("#prod");
  if (location.hash !== "#p=" + p.slug) history.replaceState(null, "", "#p=" + p.slug);
}
function drawProd() {
  const p = cur, cols = colsOf(p), out = total(p) <= 0, one = oneSize(p);
  $("#pLine").textContent = L(...(LINES[p.line] || ["", ""])); $("#pName").textContent = L(p.fr, p.ar); $("#pName2").textContent = L(p.ar, p.fr);
  $("#pPrice").textContent = fmt(p.price); $("#pDesc").textContent = L(p.dfr, p.dar); $("#pMat").textContent = L(p.mfr, p.mar); $("#pMatBox").hidden = !L(p.mfr, p.mar);
  $("#pColBox").style.display = cols.length ? "" : "none";
  $("#pSw").innerHTML = cols.map((c, i) => `<button style="background:${COL[c][0]}" data-i="${i}" class="${i === cI ? "on" : ""}" aria-label="${esc(L(COL[c][1], COL[c][2]))}" aria-pressed="${i === cI}"></button>`).join("");
  $("#pColName").textContent = cols[cI] ? L(COL[cols[cI]][1], COL[cols[cI]][2]) : "";
  $$("#pSw button").forEach((s) => (s.onclick = () => { cI = +s.dataset.i; drawProd(); }));
  $("#pSizeBox").style.display = one ? "none" : "";
  $("#pSizes").innerHTML = SIZES.map((s) => `<button class="${s === size ? "on" : ""}" aria-pressed="${s === size}" ${(p.stock[s] || 0) > 0 ? "" : `disabled aria-label="${s} ${L("épuisée", "نفد")}"`}>${s}</button>`).join("");
  $$("#pSizes button").forEach((b) => (b.onclick = () => { size = b.textContent; qn = 1; drawProd(); }));
  const left = size ? p.stock[size] || 0 : 0;
  $("#pStock").textContent = size && left <= 2 ? L(left === 1 ? "dernière pièce" : `plus que ${left}`, left === 1 ? "آخر قطعة" : `بقي ${left} فقط`) : "";
  $("#pQn").textContent = qn; const add = $("#pAdd"); add.disabled = out || !B.open;
  add.textContent = !B.open ? L("Commandes fermées", "الطلبات مغلقة") : out ? L("Épuisé", "نفد") : size ? L("Ajouter au panier", "أضيفي إلى السلة") : L("Choisir ma taille", "اختاري مقاسك");
  $("#pFav").classList.toggle("on", favs.includes(p.slug)); $("#pWa").href = wa(L(`Bonjour ATHAR, j’ai une question sur « ${p.fr} » : `, `مرحباً أثر، لدي سؤال عن « ${p.ar || p.fr} »: `));
  const rel = [...P.filter((x) => x.line === p.line), ...P.filter((x) => x.line !== p.line)].filter((x) => x !== p && total(x) > 0).slice(0, 3);
  $("#pRel").innerHTML = rel.length ? `<h3>${L("À voir aussi", "شاهدي أيضاً")}</h3><div class="r">${rel.map((x) => `<button data-s="${esc(x.slug)}">${x.img[0] ? `<img src="${esc(src(x.img[0]))}" alt="" loading="lazy">` : ""}<span>${esc(L(x.fr, x.ar))}<br><em>${fmt(x.price)}</em></span></button>`).join("")}</div>` : "";
  $$("#pRel button").forEach((b) => (b.onclick = () => openProd(b.dataset.s)));
}
function go(i) { if (!cur || !cur.img.length) return; gI = (i + cur.img.length) % cur.img.length; $$("#pGal img").forEach((im) => im.classList.toggle("on", +im.dataset.i === gI)); $$("#pTh button").forEach((d) => d.classList.toggle("on", +d.dataset.i === gI)); }
let sx = 0; $("#pGal").addEventListener("touchstart", (e) => (sx = e.touches[0].clientX), { passive: true });
$("#pGal").addEventListener("touchend", (e) => { const d = e.changedTouches[0].clientX - sx; if (Math.abs(d) > 40) go(gI + (d < 0 ? 1 : -1) * (LANG === "ar" ? -1 : 1)); });
const askSize = () => { const z = $("#pSizes"); z.scrollIntoView({ block: "center", behavior: reduced ? "auto" : "smooth" }); z.classList.remove("ask"); void z.offsetWidth; z.classList.add("ask"); $("button:not(:disabled)", z)?.focus({ preventScroll: true }); toast(L("Choisissez d’abord votre taille", "اختاري مقاسك أولاً")); };
$$("#pQty button").forEach((b) => (b.onclick = () => { if (!cur) return; if (!size) return askSize(); qn = Math.max(1, Math.min(Math.min(10, cur.stock[size] || 0), qn + +b.dataset.d)); $("#pQn").textContent = qn; }));
$("#pAdd").onclick = () => { if (!cur) return; if (!size) return askSize(); addCart({ id: cur.id, slug: cur.slug, size, color: colsOf(cur)[cI] || "", qty: qn }); closeAll(); open("#cart"); };
$("#pFav").onclick = () => cur && toggleFav(cur.slug);
$("#pRdv").onclick = () => closeAll();
$("#pShare").onclick = async () => { const url = location.origin + location.pathname + "#p=" + cur.slug;
  try { if (navigator.share) { await navigator.share({ title: "ATHAR · " + cur.fr, url }); return; } } catch (e) { return; }
  try { await navigator.clipboard.writeText(url); toast(L("Lien copié", "تم نسخ الرابط")); } catch (e) { toast(url); } };

/* ---------- calques (le focus entre dans la fenêtre puis revient au bouton) ---------- */
const LAYERS = ["#prod", "#cart", "#fav", "#search", "#page"]; let back = null;
function open(sel) { const el = $(sel); if (!LAYERS.some((s) => $(s).classList.contains("on"))) back = document.activeElement;
  LAYERS.forEach((s) => { if (s !== sel) { $(s).classList.remove("on"); $(s).inert = true; } });
  el.inert = false; el.classList.add("on"); if (sel !== "#page") $("#ovl").classList.add("on"); else $("#ovl").classList.remove("on"); document.body.style.overflow = "hidden"; if (sel === "#cart") renderCart();
  setTimeout(() => (sel === "#search" ? $("#q") : $(".ic", el))?.focus({ preventScroll: true }), 60); }
function closeAll() { const was = LAYERS.some((s) => $(s).classList.contains("on")); LAYERS.forEach((s) => { $(s).classList.remove("on"); $(s).inert = true; }); $("#ovl").classList.remove("on"); document.body.style.overflow = "";
  if (/^#(p=|suivi|tailles)/.test(location.hash)) history.replaceState(null, "", location.pathname + location.search); cur = null; pageKey = null; if (was && back?.isConnected) back.focus({ preventScroll: true }); }
$("#ovl").onclick = closeAll; ["#pClose", "#cClose", "#fClose", "#sClose"].forEach((s) => ($(s).onclick = closeAll));
addEventListener("keydown", (e) => { if (e.key !== "Escape") return; if ($("#mnav").classList.contains("open")) menu(false); else if (pageKey) closePage(); else closeAll(); });
$("#cartBtn").onclick = () => open("#cart"); $("#favBtn").onclick = () => open("#fav"); $("#mFav").onclick = (e) => { e.preventDefault(); open("#fav"); };

/* pages : ouvertes depuis la fiche (guide des tailles), elles y reviennent à la fermeture */
let pageKey = null, pageBack = null;
function openPage(k) { if (!PAGES[k]) return; pageBack = cur && $("#prod").classList.contains("on") ? cur : null; pageKey = k; drawPage(k); open("#page"); $(".page-in").scrollTop = 0; }
function closePage() { const p = pageBack, s = size, c = cI; pageBack = null; pageKey = null; if (p) { cur = p; size = s; cI = c; drawProd(); open("#prod"); } else closeAll(); }
$("#pgClose").onclick = closePage; $("#page").onclick = (e) => e.target.id === "page" && closePage();
function drawPage(k) {
  $("#pgBody").innerHTML = PAGES[k]();
  if (k === "tailles") $$(".fit input").forEach((i) => (i.oninput = () => {
    const v = ["b", "w", "h"].map((x) => +$("#fit-" + x).value || 0), R = $("#fitR"); $$(".page-in tr").forEach((t) => t.classList.remove("hit"));
    if (!v.some((x) => x >= 55)) { R.textContent = ""; return; }
    const r = FIT.find((f) => v.every((x, j) => !x || x <= f[j + 1] + 1));
    if (!r) { R.textContent = L("Au-delà du 44 : prenez rendez-vous, l’atelier ajuste la pièce à vos mesures.", "أكبر من 44: احجزي موعداً والورشة تعدّل القطعة على قياسك."); return; }
    R.innerHTML = L(`Votre taille ATHAR : <b>${r[0]}</b>`, `مقاسك في أثر: <b>${r[0]}</b>`); $(`tr[data-s="${r[0]}"]`)?.classList.add("hit");
    if (pageBack && (pageBack.stock[r[0]] || 0) > 0 && !oneSize(pageBack)) size = r[0]; }));
  if (k === "suivi") { $("#trk").onsubmit = track; const l = store.json("athar-last", {}); if (l.ref && l.phone) track(); }
}
async function track(e) {
  e?.preventDefault(); const R = $("#tkR"), ref = $("#tk-ref").value.trim().toUpperCase(), tel = phone($("#tk-tel").value);
  if (!ref || !okPhone(tel)) { R.innerHTML = `<div class="err">${L("Entrez la référence et le numéro à 8 chiffres utilisés pour la commande.", "أدخلي رقم الطلب ورقم الهاتف (8 أرقام) المستعمل في الطلب.")}</div>`; return; }
  R.innerHTML = `<p style="margin-top:16px">${L("Recherche…", "جارٍ البحث…")}</p>`;
  try { const o = (await api("track", { ref, phone: tel })).order; const at = FLOW.findIndex((f) => f[0] === o.status);
    const when = (s) => { const x = (o.log || []).filter((l) => l.status === s).pop(); return x ? `<small dir="ltr">${esc(x.at)}</small>` : ""; };
    R.innerHTML = o.status === "annulee" ? `<div class="err">${L("Cette commande a été annulée. Écrivez-nous si ce n’était pas prévu.", "تمّ إلغاء هذا الطلب. راسلينا إن لم يكن ذلك مقصوداً.")}</div>`
      : `<ol class="tl">${FLOW.map((f, i) => `<li class="${i <= at ? "ok" : ""}"${i === at ? ' aria-current="step"' : ""}>${i === at ? `<b>${L(f[1], f[2])}</b>` : L(f[1], f[2])}${i <= at ? when(f[0]) : ""}</li>`).join("")}</ol>
      <p>${o.items.map((i) => `${i.qty} × ${esc(L(i.fr, i.ar))}`).join(", ")}</p><div class="tot big"><span>${at === 4 ? L("Payé à la livraison", "دُفع عند الاستلام") : L("À payer à la livraison", "المبلغ عند الاستلام")}</span><span>${fmt(o.total)}</span></div>`;
  } catch (er) { R.innerHTML = `<div class="err">${esc(er.message)}</div>`; }
}

/* ---------- recherche ---------- */
$("#searchBtn").onclick = () => { doSearch(); open("#search"); };
const plain = (s) => String(s || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
function doSearch() {
  const q = plain($("#q").value.trim()); const r = P.filter((p) => !q || plain([p.fr, p.ar, p.dfr, p.dar, ...(LINES[p.line] || []), ...colsOf(p).flatMap((c) => COL[c].slice(1))].join(" ")).includes(q));
  $("#sRes").innerHTML = !P.length ? `<div class="blank">${L("La collection arrive bientôt.", "المجموعة قريباً.")}</div>` : r.length ? r.slice(0, 10).map(card).join("") : `<div class="blank">${L("Aucune pièce ne correspond. Essayez un mot plus court, par exemple « robe ».", "لا توجد قطعة مطابقة. جرّبي كلمة أقصر مثل « فستان ».")}</div>`;
  bindCards($("#sRes"));
}
$("#q").oninput = doSearch;

/* ---------- panier et commande ---------- */
let cart = store.json("athar-cart", []).filter((l) => P.some((p) => p.id === l.id && (p.stock[l.size] || 0) > 0));
let step = "cart", done = null, err = "", form = store.json("athar-client", {}), bad = {};
const save = () => { store.set("athar-cart", JSON.stringify(cart)); $("#cartN").textContent = cart.reduce((s, l) => s + l.qty, 0) || ""; };
function addCart(l) { const p = P.find((x) => x.id === l.id), max = Math.min(10, p.stock[l.size] || 0), ex = cart.find((x) => x.id === l.id && x.size === l.size && x.color === l.color);
  if (ex) ex.qty = Math.min(max, ex.qty + l.qty); else cart.push({ ...l, qty: Math.min(max, l.qty) }); done = null; step = "cart"; save(); const b = $("#cartBtn"); b.classList.remove("bump"); void b.offsetWidth; b.classList.add("bump"); }
const sub = () => cart.reduce((s, l) => s + l.qty * (P.find((p) => p.id === l.id)?.price || 0), 0);
const ship = (s) => (B.free > 0 && s >= B.free ? 0 : B.shipping);
const CHECK = { name: (v) => v.trim().length >= 3 || L("Écrivez votre prénom et votre nom.", "اكتبي الاسم واللقب."), phone: (v) => okPhone(v) || L("Le numéro doit avoir 8 chiffres, par exemple 98 123 456.", "الرقم يتكوّن من 8 أرقام، مثل 98 123 456."), gouvernorat: (v) => !!v || L("Choisissez votre gouvernorat.", "اختاري الولاية."),
  city: (v) => v.trim().length >= 2 || L("Indiquez votre ville.", "اكتبي المدينة."), address: (v) => v.trim().length >= 5 || L("Rue, numéro ou repère pour le livreur.", "الشارع أو الرقم أو علامة لعامل التوصيل."), email: (v) => !v.trim() || okMail(v.trim()) || L("Cet e-mail semble incomplet.", "يبدو البريد غير مكتمل.") };
function renderCart() {
  const body = $("#cartBody"), foot = $("#cartFoot"); $("#cartTitle").textContent = done ? L("Merci !", "شكراً!") : step === "form" ? L("Votre livraison", "التوصيل") : L("Votre panier", "سلّتك");
  if (done) { body.innerHTML = `<div class="done"><svg aria-hidden="true"><use href="#mono"/></svg><div class="ref" dir="ltr">${esc(done.ref)}</div><p>${done.note ? esc(done.note) : L("Votre commande est enregistrée. Nous vous appelons pour la confirmer, puis elle part en livraison. Gardez cette référence pour la suivre.", "تمّ تسجيل طلبك. سنتصل بك لتأكيده ثم يُرسل للتوصيل. احتفظي بهذا الرقم لتتبّعه.")}</p></div>`;
    foot.innerHTML = `<div class="tot big"><span>${L("À payer à la livraison", "المبلغ عند الاستلام")}</span><span>${fmt(done.total)}</span></div>${done.cta ? `<a class="btn dark" href="${esc(done.cta[0])}">${esc(done.cta[1])}</a>` : `<button class="btn dark" data-page="suivi">${L("Suivre ma commande", "تتبّع طلبي")}</button>`}${B.whatsapp && done.wa ? `<a class="btn ghost" href="${esc(done.wa)}" target="_blank" rel="noopener">${L("Nous écrire sur WhatsApp", "راسلينا على واتساب")}</a>` : ""}<button class="u back" id="again">${L("Continuer mes achats", "مواصلة التسوق")}</button>`;
    $("#again").onclick = () => { done = null; step = "cart"; closeAll(); }; return; }
  if (!cart.length) { step = "cart"; body.innerHTML = `<div class="blank">${icon("bag")}${L("Votre panier est vide.", "سلّتك فارغة.")}</div>`; foot.innerHTML = `<a class="btn dark" href="#collection" id="toColl">${L("Voir la collection", "شاهدي المجموعة")}</a>`; $("#toColl").onclick = closeAll; return; }
  const st = sub(), sh = ship(st), stp = `<div class="stp"><span class="on">${L("Panier", "السلة")}</span><span class="${step === "form" ? "on" : ""}">${L("Livraison", "التوصيل")}</span><span>${L("Confirmation", "التأكيد")}</span></div>`;
  const bar = B.free > 0 ? `<div class="freebar">${st >= B.free ? L("La livraison vous est offerte", "التوصيل مجاني لك") : L(`Plus que ${fmt(B.free - st)} pour la livraison offerte`, `بقي ${fmt(B.free - st)} للتوصيل المجاني`)}<i><b style="width:${Math.min(100, (st / B.free) * 100)}%"></b></i></div>` : "";
  const tots = `<div class="tot"><span>${L("Sous-total", "المجموع الفرعي")}</span><span>${fmt(st)}</span></div><div class="tot"><span>${L("Livraison", "التوصيل")}</span><span>${sh ? fmt(sh) : L("Offerte", "مجاني")}</span></div><div class="tot big"><span>${L("Total", "المجموع")}</span><span>${fmt(st + sh)}</span></div>`;
  if (step === "cart") {
    body.innerHTML = stp + cart.map((l, i) => { const p = P.find((x) => x.id === l.id), c = COL[l.color];
      return `<div class="ci">${p.img[0] ? `<img src="${esc(src(p.img[0]))}" alt="">` : "<span></span>"}<div><h3>${esc(L(p.fr, p.ar))}</h3><div class="m">${sizeName(p, l.size)}${c ? ", " + esc(L(c[1], c[2])) : ""}</div>
      <div class="qty"><button data-i="${i}" data-d="-1" aria-label="${L("Moins", "أقل")}">−</button><span>${l.qty}</span><button data-i="${i}" data-d="1" aria-label="${L("Plus", "أكثر")}">+</button></div></div><div><div class="p">${fmt(l.qty * p.price)}</div><button class="rm" data-i="${i}">${L("Retirer", "حذف")}</button></div></div>`; }).join("");
    $$(".ci .qty button", body).forEach((b) => (b.onclick = () => { const l = cart[+b.dataset.i], p = P.find((x) => x.id === l.id), max = Math.min(10, p.stock[l.size] || 0); if (+b.dataset.d > 0 && l.qty >= max) toast(L(`Il n’en reste que ${max} dans cette taille`, `بقي ${max} فقط بهذا المقاس`)); l.qty = Math.max(1, Math.min(max, l.qty + +b.dataset.d)); save(); renderCart(); }));
    $$(".rm", body).forEach((b) => (b.onclick = () => { cart.splice(+b.dataset.i, 1); save(); renderCart(); }));
    foot.innerHTML = bar + tots + `<button class="btn dark" id="ckGo" ${B.open ? "" : "disabled"}>${B.open ? L("Commander", "اطلبي الآن") : L("Commandes fermées pour le moment", "الطلبات مغلقة حالياً")}</button>`;
    $("#ckGo").onclick = () => { step = "form"; renderCart(); body.scrollTop = 0; $("#ck [name=name]").focus({ preventScroll: true }); };
  } else {
    const F = (n, label, attrs, opt) => `<label>${label}${opt ? " " + L("(facultatif)", "(اختياري)") : ""}<input name="${n}" ${attrs} value="${esc(form[n])}" ${bad[n] ? 'aria-invalid="true"' : ""}>${bad[n] ? `<span class="fe">${esc(bad[n])}</span>` : ""}</label>`;
    body.innerHTML = stp + `<form class="ck" id="ck" novalidate>${err ? `<div class="err" role="alert">${esc(err)}</div>` : ""}${F("name", L("Prénom et nom", "الاسم واللقب"), 'autocomplete="name"')}
      ${F("phone", L("Téléphone", "الهاتف"), 'type="tel" class="js-tel" inputmode="numeric" dir="ltr" placeholder="98 123 456" autocomplete="tel"')}
      <div class="row2"><label>${L("Gouvernorat", "الولاية")}<select name="gouvernorat" ${bad.gouvernorat ? 'aria-invalid="true"' : ""}><option value="">${L("Choisir", "اختاري")}</option>${(B.gov || []).map((g) => `<option${form.gouvernorat === g ? " selected" : ""}>${esc(g)}</option>`).join("")}</select>${bad.gouvernorat ? `<span class="fe">${esc(bad.gouvernorat)}</span>` : ""}</label>
      ${F("city", L("Ville", "المدينة"), 'autocomplete="address-level2"')}</div>
      ${F("address", L("Adresse", "العنوان"), 'autocomplete="street-address"')}${F("email", L("E-mail", "البريد"), 'type="email" dir="ltr" autocomplete="email"', 1)}
      <label>${L("Remarque (facultatif)", "ملاحظة (اختياري)")}<textarea name="note" rows="2">${esc(form.note)}</textarea></label><input name="hp" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="cod">${icon("cash")}${L("Rien à payer maintenant. Nous vous appelons pour confirmer, vous payez en espèces à la réception.", "لا تدفعين شيئاً الآن. نتصل بك للتأكيد وتدفعين نقداً عند الاستلام.")}</div></form>`;
    $$("#ck [name]").forEach((i) => { i.addEventListener("input", () => { form[i.name] = i.value; if (bad[i.name] && CHECK[i.name]?.(i.value) === true) { delete bad[i.name]; i.removeAttribute("aria-invalid"); i.parentElement.querySelector(".fe")?.remove(); } }); });
    $("#ck").onsubmit = (e) => { e.preventDefault(); send(); };
    foot.innerHTML = tots + `<button class="btn dark" id="ckSend">${L("Confirmer la commande", "تأكيد الطلب")}</button><button class="u back" id="ckBack">${L("Retour au panier", "العودة إلى السلة")}</button>`;
    $("#ckBack").onclick = () => { step = "cart"; err = ""; renderCart(); }; $("#ckSend").onclick = send;
  }
}
async function send() {
  const d = Object.fromEntries(new FormData($("#ck")).entries()); form = { ...d }; bad = {}; err = "";
  Object.entries(CHECK).forEach(([k, f]) => { const r = f(d[k] || ""); if (r !== true) bad[k] = r; });
  if (Object.keys(bad).length) { renderCart(); $('#ck [aria-invalid="true"]')?.focus(); return; }
  const b = $("#ckSend"); b.disabled = true; b.textContent = L("Envoi…", "جارٍ الإرسال…");
  try { const r = await api("order", { hp: d.hp, customer: { ...d, phone: phone(d.phone) }, items: cart.map((l) => ({ id: l.id, size: l.size, color: l.color, qty: l.qty })) });
    const { hp, note, ...keep } = d; form = keep; store.set("athar-client", JSON.stringify(keep)); store.set("athar-last", JSON.stringify({ ref: r.ref, phone: d.phone }));
    cart.forEach((l) => { const p = P.find((x) => x.id === l.id); if (p) p.stock[l.size] = Math.max(0, (p.stock[l.size] || 0) - l.qty); });
    cart = []; save(); done = r; renderGrid();
  } catch (e) { err = e.message; } // la saisie est conservée
  renderCart(); $("#cartBody").scrollTop = 0;
}
/* 98123456 → 98 123 456 pendant la saisie */
document.addEventListener("input", (e) => { const i = e.target; if (!i.classList?.contains("js-tel") || i.selectionStart !== i.value.length) return; const d = phone(i.value).slice(0, 8); if (!i.value.trim().startsWith("+")) i.value = [d.slice(0, 2), d.slice(2, 5), d.slice(5)].filter(Boolean).join(" "); });

/* ---------- rendez-vous et liste ---------- */
{ const t = new Date(); t.setMinutes(t.getMinutes() - t.getTimezoneOffset()); $("#f-date").min = t.toISOString().slice(0, 10); }
const say = (m, html, isBad) => { m.classList.toggle("bad", !!isBad); m.innerHTML = html; };
$("#rdvForm").onsubmit = async (e) => { e.preventDefault(); const m = $("#rdvMsg"), n = $("#f-name"), t = $("#f-phone"), d = $("#f-date");
  const ko = [[n, n.value.trim().length >= 2], [t, okPhone(t.value)], [d, !!d.value && d.value >= d.min]]; ko.forEach(([i, ok]) => (ok ? i.removeAttribute("aria-invalid") : i.setAttribute("aria-invalid", "true")));
  const first = ko.find(([, ok]) => !ok); if (first) { first[0].focus(); return say(m, L("Il manque le prénom, un numéro à 8 chiffres ou une date à venir.", "ينقص الاسم أو رقم من 8 أرقام أو تاريخ قادم."), true); }
  say(m, L("Envoi…", "جارٍ الإرسال…"));
  try { const r = await api("rdv", { hp: $("#f-hp").value, name: n.value, phone: phone(t.value), date: d.value, time: $("[name=f-time]:checked").value });
    $("#rdvForm").reset(); say(m, (r.note ? esc(r.note) : L("Demande envoyée. Nous vous rappelons pour confirmer.", "تمّ الإرسال. سنتصل بك للتأكيد.")) + (B.whatsapp && r.wa ? ` <a class="u" href="${esc(r.wa)}" target="_blank" rel="noopener">WhatsApp</a>` : ""));
  } catch (er) { say(m, esc(er.message), true); } };
$("#newsForm").onsubmit = async (e) => { e.preventDefault(); const m = $("#newsMsg"), c = $("#n-contact"); if (!okMail(c.value.trim()) && !okPhone(c.value)) { c.focus(); return say(m, L("Entrez un e-mail ou un numéro à 8 chiffres.", "أدخلي بريداً إلكترونياً أو رقماً من 8 أرقام."), true); }
  try { const r = await api("sub", { hp: $("#n-hp").value, contact: c.value }); $("#newsForm").reset(); say(m, r.note ? esc(r.note) : L("C’est noté, vous serez prévenue en premier.", "تمّ التسجيل، ستكونين أول من يعلم.")); }
  catch (er) { say(m, esc(er.message), true); } };

function links() { document.body.classList.toggle("no-wa", !B.whatsapp); $$(".js-ig").forEach((a) => (a.href = B.instagram || "#")); $$(".js-wa").forEach((a) => (a.href = wa(L("Bonjour ATHAR, j’aimerais avoir des informations.", "مرحباً أثر، أريد بعض المعلومات.")))); }

/* ---------- démarrage ---------- */
if (!P.length) { const h = $("#heroCta"); h.href = "#newsForm"; $(".fr", h).textContent = "Être prévenue du lancement"; $(".ar", h).textContent = "أعلميني عند الإطلاق"; }
save();
const qp = new URLSearchParams(location.search).get("lang");
setLang(qp === "ar" || qp === "fr" ? qp : store.get("athar-lang") || "fr");
const hash = () => { const h = location.hash; if (h.startsWith("#p=")) openProd(decodeURIComponent(h.slice(3))); else if (h === "#suivi" || h === "#tailles") openPage(h.slice(1)); };
hash(); addEventListener("hashchange", hash);
}
