<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
$m0 = date('Y-m-01 00:00:00'); $pm0 = date('Y-m-01 00:00:00', strtotime('first day of last month')); $today = date('Y-m-d');
$valid = "status <> 'annulee'";
$caMonth = (float)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE $valid AND created_at >= ?", [$m0]);
$caPrev = (float)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE $valid AND created_at >= ? AND created_at < ?", [$pm0, $m0]);
$nMonth = (int)val("SELECT COUNT(*) FROM orders WHERE $valid AND created_at >= ?", [$m0]);
$nNew = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'nouvelle'");
$nRun = (int)val("SELECT COUNT(*) FROM orders WHERE status IN ('confirmee','preparation','expediee')");
$nToday = (int)val("SELECT COUNT(*) FROM orders WHERE created_at >= ?", [$today . ' 00:00:00']);
$rdvNext = (int)val("SELECT COUNT(*) FROM appointments WHERE date >= ? AND status IN ('demande','confirme')", [$today]);
$low = (int)setting('low_stock', '2');
$alerts = all("SELECT p.id, p.name_fr, s.size, s.qty FROM stock s JOIN products p ON p.id = s.product_id WHERE p.active = 1 AND s.qty <= ? ORDER BY s.qty, p.name_fr", [$low]);
// CA 30 jours
$days = []; for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0.0;
foreach (all("SELECT SUBSTR(created_at,1,10) d, SUM(total) t FROM orders WHERE $valid AND created_at >= ? GROUP BY SUBSTR(created_at,1,10)", [array_key_first($days) . ' 00:00:00']) as $r) if (isset($days[$r['d']])) $days[$r['d']] = (float)$r['t'];
$max = max(1, max($days));
$last = all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');
$next = all("SELECT a.*, p.name_fr FROM appointments a LEFT JOIN products p ON p.id = a.product_id WHERE a.date >= ? AND a.status IN ('demande','confirme') ORDER BY a.date, a.time LIMIT 6", [$today]);
$top = all("SELECT i.name, SUM(i.qty) q, SUM(i.qty*i.unit_price) ca FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.status <> 'annulee' AND o.created_at >= ? GROUP BY i.name ORDER BY q DESC LIMIT 5", [$m0]);
$topMax = max(1, ...array_map(fn($r) => (int)$r['q'], $top ?: [['q' => 1]]));
$evol = $caPrev > 0 ? round(($caMonth - $caPrev) / $caPrev * 100) : null;
layout_top('Tableau de bord', 'dash');
?>
<script>document.body.dataset.refresh = 1</script>
<?php
$todoList = [
  [(int)val('SELECT COUNT(*) FROM products WHERE active = 1') > 0, 'Indiquer le prix et le stock de vos pièces, puis cocher « En ligne »', 'products.php', 'Produits & stock'],
  [shop_whatsapp() !== '', 'Indiquer le vrai numéro WhatsApp de la boutique', 'settings.php', 'Réglages'],
  [(string)setting('notify_email', '') !== '', 'Choisir l’e-mail qui reçoit les nouvelles commandes, puis l’essayer', 'settings.php', 'Réglages'],
  [!is_file(ROOT . '/install.php'), 'Supprimer le fichier install.php de l’hébergement', null, ''],
];
$left = count(array_filter($todoList, fn($t) => !$t[0]));
if ($left): ?><div class="card todo"><h2>Avant d’ouvrir : <?= $left ?> point<?= $left > 1 ? 's' : '' ?> à régler</h2><ul><?php foreach ($todoList as [$ok, $t, $u, $b]): ?><li class="<?= $ok ? 'ok' : '' ?>"><span><?= e($t) ?></span><?php if (!$ok && $u): ?><a class="btn sm ghost" href="<?= $u ?>"><?= e($b) ?></a><?php endif; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="kpis">
  <a class="kpi hl" href="orders.php?status=nouvelle"><small>À traiter</small><b><?= $nNew ?></b><span>nouvelle<?= $nNew > 1 ? 's' : '' ?> commande<?= $nNew > 1 ? 's' : '' ?> · <?= $nToday ?> aujourd’hui</span></a>
  <div class="kpi"><small>Chiffre du mois</small><b><?= money0($caMonth) ?></b><span><?= $evol === null ? 'premier mois' : (($evol >= 0 ? '+' : '') . $evol . ' % vs mois dernier') ?></span></div>
  <div class="kpi"><small>Commandes du mois</small><b><?= $nMonth ?></b><span>panier moyen <?= $nMonth ? money0(round($caMonth / $nMonth)) : '—' ?></span></div>
  <a class="kpi" href="orders.php?status=confirmee"><small>En cours</small><b><?= $nRun ?></b><span>confirmées, en préparation, expédiées</span></a>
  <a class="kpi" href="appointments.php"><small>Essayages à venir</small><b><?= $rdvNext ?></b><span>au showroom Lac 2</span></a>
  <a class="kpi" href="products.php"><small>Alertes stock</small><b style="color:<?= $alerts ? 'var(--bad)' : 'inherit' ?>"><?= count($alerts) ?></b><span>tailles à <?= $low ?> pièces ou moins</span></a>
</div>
<div class="g2">
  <div class="card"><h2>Ventes des 30 derniers jours <a href="stats.php">Statistiques</a></h2>
    <div class="bars"><?php foreach ($days as $d => $t): ?><div style="height:<?= round($t / $max * 100, 1) ?>%" data-t="<?= date('d/m', strtotime($d)) ?> · <?= money0($t) ?>"></div><?php endforeach; ?></div>
    <div class="axis"><span><?= date('d/m', strtotime(array_key_first($days))) ?></span><span>aujourd’hui</span></div></div>
  <div class="card"><h2>Meilleures ventes du mois</h2>
    <?php if (!$top): ?><div class="empty">Pas encore de ventes ce mois-ci.</div><?php endif; ?>
    <?php foreach ($top as $r): ?><div class="hbar"><span><?= e($r['name']) ?></span><i style="width:<?= round($r['q'] / $topMax * 100) ?>%"></i><span><?= (int)$r['q'] ?> pcs</span></div><?php endforeach; ?></div>
</div>
<div class="g2 mt">
  <div class="card"><h2>Dernières commandes <a href="orders.php">Toutes</a></h2><div class="scroll"><table>
    <tr><th>Réf.</th><th>Cliente</th><th class="hide-m">Ville</th><th>Statut</th><th class="r">Total</th></tr>
    <?php foreach ($last as $o): ?><tr data-href="order.php?id=<?= $o['id'] ?>"><td><b><?= e($o['ref']) ?></b><div class="sub"><?= fdate($o['created_at']) ?></div></td><td><?= e($o['name']) ?><div class="sub"><?= e($o['phone']) ?></div></td><td class="hide-m"><?= e($o['city']) ?></td><td><?= badge($o['status'], ORDER_STATUS) ?></td><td class="r"><?= money0($o['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$last): ?><tr><td colspan="5" class="empty">Aucune commande pour l’instant.</td></tr><?php endif; ?>
  </table></div></div>
  <div>
    <div class="card"><h2>Prochains essayages <a href="appointments.php">Agenda</a></h2>
      <?php foreach ($next as $a): ?><div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0e8dc"><span><b><?= e($a['name']) ?></b><div class="sub" style="font-size:12.5px;color:var(--muted)"><?= e($a['name_fr'] ?? 'Sans pièce choisie') ?><?= $a['size'] ? ' · T' . e($a['size']) : '' ?></div></span><span style="text-align:right"><?= fdate($a['date'], false) ?><div><?= badge($a['status'], RDV_STATUS) ?></div></span></div><?php endforeach; ?>
      <?php if (!$next): ?><div class="empty">Aucun essayage prévu.</div><?php endif; ?></div>
    <div class="card mt"><h2>Alertes stock <a href="products.php">Gérer</a></h2>
      <?php foreach (array_slice($alerts, 0, 8) as $s): ?><div style="display:flex;justify-content:space-between;padding:6px 0;font-size:14px"><span><?= e($s['name_fr']) ?> · T<?= e($s['size']) ?></span><b style="color:<?= $s['qty'] <= 0 ? 'var(--bad)' : 'var(--warn)' ?>"><?= $s['qty'] <= 0 ? 'Épuisé' : (int)$s['qty'] . ' restant' . ($s['qty'] > 1 ? 's' : '') ?></b></div><?php endforeach; ?>
      <?php if (!$alerts): ?><div class="empty">Stock suffisant partout.</div><?php endif; ?></div>
  </div>
</div>
<?php layout_bottom();
