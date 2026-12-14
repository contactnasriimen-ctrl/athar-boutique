<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
$per = (int)($_GET['m'] ?? 12); if (!in_array($per, [1, 3, 6, 12], true)) $per = 12;
$since = date('Y-m-01 00:00:00', strtotime('-' . ($per - 1) . ' month'));
$ok = "o.status <> 'annulee' AND o.created_at >= ?";
$months = []; for ($i = $per - 1; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = [0.0, 0];
foreach (all("SELECT SUBSTR(o.created_at,1,7) m, SUM(o.total) t, COUNT(*) n FROM orders o WHERE $ok GROUP BY SUBSTR(o.created_at,1,7)", [$since]) as $r) if (isset($months[$r['m']])) $months[$r['m']] = [(float)$r['t'], (int)$r['n']];
$mmax = max(1, ...array_values(array_map(fn($x) => $x[0], $months)));
$ca = array_sum(array_column($months, 0)); $nb = array_sum(array_column($months, 1));
$all = (int)val('SELECT COUNT(*) FROM orders o WHERE o.created_at >= ?', [$since]);
$cancel = (int)val("SELECT COUNT(*) FROM orders o WHERE o.status = 'annulee' AND o.created_at >= ?", [$since]);
$pcs = (int)val("SELECT COALESCE(SUM(i.qty),0) FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $ok", [$since]);
$byLine = all("SELECT p.line, SUM(i.qty*i.unit_price) ca, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id WHERE $ok GROUP BY p.line ORDER BY ca DESC", [$since]);
$top = all("SELECT i.name, SUM(i.qty) q, SUM(i.qty*i.unit_price) ca FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $ok GROUP BY i.name ORDER BY ca DESC LIMIT 10", [$since]);
$bySize = []; foreach (SIZES as $s) $bySize[$s] = 0; foreach (all("SELECT i.size, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $ok GROUP BY i.size", [$since]) as $r) $bySize[$r['size']] = (int)$r['q'];
$byGov = all("SELECT o.gouvernorat g, COUNT(*) n, SUM(o.total) t FROM orders o WHERE $ok GROUP BY o.gouvernorat ORDER BY n DESC LIMIT 10", [$since]);
$rdv = all('SELECT status, COUNT(*) n FROM appointments WHERE created_at >= ? GROUP BY status', [$since]);
$hb = function (array $rows, string $lab, string $v, callable $fmt) { $mx = max(1, ...array_values(array_map(fn($r) => (float)$r[$v], $rows ?: [[$v => 1]])));
    foreach ($rows as $r) echo '<div class="hbar"><span>' . e($r[$lab]) . '</span><i style="width:' . round($r[$v] / $mx * 100) . '%"></i><span>' . $fmt($r) . '</span></div>';
    if (!$rows) echo '<div class="empty">Pas encore de données.</div>'; };
layout_top('Statistiques', 'stats');
?>
<div class="chips"><?php foreach ([1 => 'Ce mois', 3 => '3 mois', 6 => '6 mois', 12 => '12 mois'] as $k => $l): ?><a href="?m=<?= $k ?>" class="<?= $per === $k ? 'on' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="kpis">
  <div class="kpi hl"><small>Chiffre d’affaires</small><b><?= money0($ca) ?></b><span>hors commandes annulées</span></div>
  <div class="kpi"><small>Commandes</small><b><?= $nb ?></b><span>panier moyen <?= $nb ? money0(round($ca / $nb)) : '—' ?></span></div>
  <div class="kpi"><small>Pièces vendues</small><b><?= $pcs ?></b><span><?= $nb ? round($pcs / $nb, 1) : 0 ?> par commande</span></div>
  <div class="kpi"><small>Annulations</small><b><?= $all ? round($cancel / $all * 100) : 0 ?> %</b><span><?= $cancel ?> commande<?= $cancel > 1 ? 's' : '' ?> annulée<?= $cancel > 1 ? 's' : '' ?></span></div>
</div>
<div class="card"><h2>Chiffre d’affaires par mois</h2>
  <div class="bars" style="height:200px"><?php foreach ($months as $m => [$t, $n]): ?><div style="height:<?= round($t / $mmax * 100, 1) ?>%" data-t="<?= e($m) ?> · <?= money0($t) ?> · <?= $n ?> cde"></div><?php endforeach; ?></div>
  <div class="axis"><?php foreach (array_keys($months) as $m): ?><span><?= substr($m, 5) ?>/<?= substr($m, 2, 2) ?></span><?php endforeach; ?></div></div>
<div class="g3 mt">
  <div class="card"><h2>Par ligne</h2><?php $hb(array_map(fn($r) => ['l' => LINES[$r['line']][0] ?? 'Autre', 'ca' => $r['ca'], 'q' => $r['q']], $byLine), 'l', 'ca', fn($r) => money0($r['ca'])); ?></div>
  <div class="card"><h2>Tailles vendues</h2><?php $hb(array_map(fn($s, $q) => ['s' => 'T' . $s, 'q' => $q], array_keys($bySize), $bySize), 's', 'q', fn($r) => $r['q'] . ' pcs'); ?></div>
  <div class="card"><h2>Gouvernorats</h2><?php $hb($byGov, 'g', 'n', fn($r) => $r['n'] . ' cde'); ?></div>
</div>
<div class="g2 mt">
  <div class="card"><h2>Pièces les plus vendues</h2><div class="scroll"><table><tr><th>Pièce</th><th class="r">Quantité</th><th class="r">Chiffre</th></tr>
  <?php foreach ($top as $r): ?><tr><td><?= e($r['name']) ?></td><td class="r"><?= (int)$r['q'] ?></td><td class="r"><?= money0($r['ca']) ?></td></tr><?php endforeach; ?>
  <?php if (!$top): ?><tr><td colspan="3" class="empty">Pas encore de ventes.</td></tr><?php endif; ?></table></div></div>
  <div class="card"><h2>Essayages demandés</h2><?php $hb(array_map(fn($r) => ['s' => RDV_STATUS[$r['status']][0] ?? $r['status'], 'n' => $r['n']], $rdv), 's', 'n', fn($r) => (int)$r['n']); ?>
    <div style="margin-top:16px"><a class="btn ghost sm" href="export.php?t=items">Exporter le détail des ventes</a></div></div>
</div>
<?php layout_bottom();
