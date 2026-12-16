/* APERÇU GitHub Pages : pas de serveur ici. Les commandes passées restent dans CE navigateur ;
   la page demo/ les rejoue dans le vrai tableau de bord pour montrer comment elles arrivent. */
(() => {
  const real = window.fetch, KEY = "athar-demo-queue-2", B = window.ATHAR;
  const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
  const out = (o) => new Response(JSON.stringify(o), { headers: { "Content-Type": "application/json" } });
  window.fetch = async function (u, o) {
    const m = String(u).match(/^api\.php\?a=(\w+)/); if (!m) return real.apply(this, arguments);
    const a = m[1], b = JSON.parse(o.body || "{}"), ar = b.lang === "ar", q = read();
    if (a === "track") { const x = q.find((r) => r.ref === b.ref && r.body.customer?.phone === b.phone);
      return out(x ? { ok: true, order: { ref: x.ref, status: "nouvelle", total: x.total, items: x.items, log: [{ status: "nouvelle", at: x.at }] } } : { ok: false, error: ar ? "لا يوجد طلب مطابق لهذا الرقم وهذا الهاتف." : "Aucune commande ne correspond à cette référence et à ce numéro." }); }
    const it = { a, body: b, at: new Date().toLocaleString("fr-FR", { dateStyle: "short", timeStyle: "short" }) };
    if (a === "order") { const P = B.products, l = b.items.map((i) => ({ ...i, p: P.find((p) => p.id === i.id) })); const s = l.reduce((t, i) => t + i.qty * i.p.price, 0);
      it.total = s + (B.free > 0 && s >= B.free ? 0 : B.shipping); it.ref = "ATH-ESSAI-" + (q.filter((r) => r.a === "order").length + 1); it.items = l.map((i) => ({ fr: i.p.fr, ar: i.p.ar, qty: i.qty })); }
    q.push(it); try { localStorage.setItem(KEY, JSON.stringify(q.slice(-20))); } catch (e) {}
    const note = ar ? "نسخة تجريبية: لم يُرسل أي طلب حقيقي. شاهدي كيف يصل إلى لوحة التحكم." : "Ceci est un essai : aucune vraie commande n’est partie. Voyez maintenant comment la maison la reçoit.";
    return out({ ok: true, ref: it.ref, total: it.total, wa: "", note: a === "order" ? note : ar ? "تجربة ناجحة. في الموقع الحقيقي، تصل إلى لوحة التحكم." : "Essai réussi. Sur le vrai site, la demande arrive dans le tableau de bord.", cta: ["demo/", ar ? "شاهدي الطلب في لوحة التحكم" : "La voir dans le tableau de bord"] });
  };
})();
