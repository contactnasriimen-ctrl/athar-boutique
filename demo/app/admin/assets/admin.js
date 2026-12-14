// ATHAR admin — petits comportements
document.querySelectorAll("tr[data-href]").forEach((tr) => {
  tr.classList.add("click");
  tr.addEventListener("click", (e) => { if (!e.target.closest("a,button,input,select,form")) location.href = tr.dataset.href; });
});
document.querySelectorAll("form[data-confirm]").forEach((f) => f.addEventListener("submit", (e) => { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); }));
document.querySelectorAll(".stockin").forEach((i) => {
  const mark = () => { const v = +i.value; i.classList.toggle("zero", v <= 0); i.classList.toggle("low", v > 0 && v <= +(i.dataset.low || 2)); };
  i.addEventListener("input", mark); mark();
});
/* ---------- nouvelle commande : son, bandeau, titre de l'onglet, notification du système ---------- */
(() => {
  const bell = document.getElementById("bell"), pop = document.getElementById("pop"); if (!bell) return;
  const get = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };
  let on = get("athar-bell") === "1", ac = null, seen = Math.max(+document.body.dataset.last || 0, 0);
  const title = document.title;
  const ctx = () => { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); if (ac.state === "suspended") ac.resume(); return ac; };
  const chime = () => { try { const c = ctx(); [[784, 0], [1046.5, 0.16], [1318.5, 0.32]].forEach(([f, t]) => { const o = c.createOscillator(), g = c.createGain(); o.type = "sine"; o.frequency.value = f; o.connect(g); g.connect(c.destination); const s = c.currentTime + t; g.gain.setValueAtTime(0, s); g.gain.linearRampToValueAtTime(0.28, s + 0.02); g.gain.exponentialRampToValueAtTime(0.001, s + 0.9); o.start(s); o.stop(s + 1); }); } catch (e) {} };
  const draw = () => { bell.setAttribute("aria-pressed", on); bell.querySelector("span").textContent = on ? "Alerte sonore activée" : "Activer l’alerte sonore"; bell.title = bell.querySelector("span").textContent; };
  bell.onclick = async () => { on = !on; set("athar-bell", on ? "1" : "0"); draw(); if (on) { chime(); if ("Notification" in window && Notification.permission === "default") { try { await Notification.requestPermission(); } catch (e) {} } } };
  // les navigateurs n'autorisent le son qu'après un premier clic dans la page
  document.addEventListener("pointerdown", () => on && ctx(), { once: true }); draw();
  const badge = (page, n) => { const a = document.querySelector('.side a[href="' + page + '"]'); if (!a) return; let i = a.querySelector("i"); if (!n) { if (i) i.remove(); return; } if (!i) { i = document.createElement("i"); a.append(i); } i.textContent = n; };
  const tick = async () => {
    let j; try { const r = await fetch("pulse.php", { cache: "no-store" }); if (r.status === 401) { location.href = "login.php"; return; } j = await r.json(); } catch (e) { return; }
    badge("orders.php", j.new); badge("appointments.php", j.rdv);
    if (j.last > seen) { seen = j.last; if (on) chime(); document.title = "● Nouvelle commande — ATHAR";
      pop.innerHTML = '<b>Nouvelle commande</b><p></p><a class="btn sm">Ouvrir</a>'; pop.querySelector("p").textContent = [j.name, j.city, j.total].filter(Boolean).join(", "); pop.querySelector("a").href = "order.php?id=" + j.last; pop.classList.add("on");
      if (on && document.hidden && "Notification" in window && Notification.permission === "granted") { try { const n = new Notification("Nouvelle commande ATHAR", { body: j.name + ", " + j.total, icon: "../apple-touch-icon.png" }); n.onclick = () => { window.focus(); location.href = "order.php?id=" + j.last; }; } catch (e) {} } }
  };
  setInterval(tick, 20000);
  addEventListener("focus", () => tick());
  document.addEventListener("visibilitychange", () => { if (!document.hidden) { if (!pop.classList.contains("on")) document.title = title; tick(); } });
})();
