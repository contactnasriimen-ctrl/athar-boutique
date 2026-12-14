<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
$s = trim($_GET['q'] ?? ''); $sort = $_GET['sort'] ?? 'last';
$order = ['last' => 'last_order DESC', 'total' => 'spent DESC', 'n' => 'n DESC', 'name' => 'c.name ASC'][$sort] ?? 'last_order DESC';
$w = '1=1'; $p = [];
if ($s !== '') { $w = '(c.name LIKE ? OR c.phone LIKE ? OR c.city LIKE ?)'; $p = ["%$s%", '%' . normalize_phone($s) . '%', "%$s%"]; }
$rows = all("SELECT c.*, COUNT(o.id) n, COALESCE(SUM(CASE WHEN o.status <> 'annulee' THEN o.total ELSE 0 END),0) spent, MAX(o.created_at) last_order
  FROM customers c LEFT JOIN orders o ON o.customer_id = c.id WHERE $w GROUP BY c.id, c.phone, c.name, c.email, c.city, c.gouvernorat, c.address, c.created_at, c.note ORDER BY $order LIMIT 500", $p);
$tot = (int)val('SELECT COUNT(*) FROM customers'); $rep = (int)val('SELECT COUNT(*) FROM (SELECT customer_id FROM orders WHERE status <> \'annulee\' GROUP BY customer_id HAVING COUNT(*) > 1) t');
layout_top('Clientes', 'customers');
?>
<script>document.getElementById('topR').innerHTML = '<a class="btn ghost" href="export.php?t=customers">Exporter (Excel)</a>';</script>
<div class="kpis"><div class="kpi"><small>Clientes</small><b><?= $tot ?></b><span>fichier constitué à chaque commande</span></div>
<div class="kpi"><small>Fidèles</small><b><?= $rep ?></b><span>au moins 2 commandes</span></div>
<div class="kpi"><small>Taux de fidélité</small><b><?= $tot ? round($rep / $tot * 100) : 0 ?> %</b><span>clientes revenues commander</span></div></div>
<form class="filters"><input name="q" value="<?= e($s) ?>" placeholder="Nom, téléphone, ville" style="min-width:240px">
<select name="sort" onchange="this.form.submit()"><?php foreach (['last' => 'Dernière commande', 'total' => 'Montant dépensé', 'n' => 'Nombre de commandes', 'name' => 'Nom'] as $k => $l): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>>Trier : <?= $l ?></option><?php endforeach; ?></select><button class="btn sm">Chercher</button></form>
<div class="card"><div class="scroll"><table>
<tr><th>Cliente</th><th>Téléphone</th><th class="hide-m">Ville</th><th class="r">Commandes</th><th class="r">Dépensé</th><th>Dernière</th><th></th></tr>
<?php foreach ($rows as $c): ?><tr data-href="orders.php?q=<?= e($c['phone']) ?>"><td><b><?= e($c['name']) ?></b><?php if ($c['n'] > 1): ?> <span class="badge" style="--c:#B7814A">fidèle</span><?php endif; ?><div class="sub"><?= e($c['email']) ?></div></td>
<td><?= e($c['phone']) ?></td><td class="hide-m"><?= e($c['city']) ?><div class="sub"><?= e($c['gouvernorat']) ?></div></td><td class="r"><?= (int)$c['n'] ?></td><td class="r"><b><?= money0($c['spent']) ?></b></td><td><?= fdate($c['last_order'], false) ?></td>
<td><a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($c['phone'], "Bonjour {$c['name']}, c’est ATHAR !")) ?>">WhatsApp</a></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">Aucune cliente pour l’instant.</td></tr><?php endif; ?>
</table></div></div>
<?php layout_bottom();
