<?php
require __DIR__ . '/../inc/admin.php';
$me = require_admin();
if (post()) { check_csrf(); $oid = (int)($_POST['id'] ?? 0); apply_status($oid, (string)($_POST['next'] ?? ''), $me['email']); flash_status($oid); redirect('orders.php' . qs()); }
$st = $_GET['status'] ?? ''; $s = trim($_GET['q'] ?? ''); $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
$w = ['1=1']; $p = [];
if (isset(ORDER_STATUS[$st])) { $w[] = 'status = ?'; $p[] = $st; }
if ($s !== '') { $w[] = '(ref LIKE ? OR name LIKE ? OR phone LIKE ? OR city LIKE ?)'; array_push($p, "%$s%", "%$s%", '%' . normalize_phone($s) . '%', "%$s%"); }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w[] = 'created_at >= ?'; $p[] = "$from 00:00:00"; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w[] = 'created_at <= ?'; $p[] = "$to 23:59:59"; }
$where = implode(' AND ', $w);
$n = (int)val("SELECT COUNT(*) FROM orders WHERE $where", $p);
$per = 25; $pages = max(1, (int)ceil($n / $per)); $pg = max(1, min($pages, (int)($_GET['p'] ?? 1)));
$rows = all("SELECT o.*, (SELECT SUM(qty) FROM order_items i WHERE i.order_id = o.id) pcs FROM orders o WHERE $where ORDER BY o.id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $p);
$counts = []; foreach (all('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];
layout_top('Commandes', 'orders');
?>
<script>document.getElementById('topR').innerHTML = '<a class="btn ghost" href="export.php?t=orders<?= e(str_replace('?', '&', qs())) ?>">Exporter (Excel)</a>';</script>
<div class="chips"><a href="<?= e(qs(['status' => null, 'p' => null])) ?>" class="<?= $st === '' ? 'on' : '' ?>">Toutes<b><?= array_sum($counts) ?></b></a>
<?php foreach (ORDER_STATUS as $k => [$l]): ?><a href="<?= e(qs(['status' => $k, 'p' => null])) ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= e($l) ?><b><?= $counts[$k] ?? 0 ?></b></a><?php endforeach; ?></div>
<form class="filters"><input type="hidden" name="status" value="<?= e($st) ?>">
  <input name="q" value="<?= e($s) ?>" placeholder="Réf., nom, téléphone, ville" style="min-width:240px">
  <label>Du <input type="date" name="from" value="<?= e($from) ?>"></label><label>au <input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn sm">Filtrer</button><?php if ($s || $from || $to): ?><a href="orders.php?status=<?= e($st) ?>" class="btn sm ghost">Effacer</a><?php endif; ?></form>
<div class="card"><div class="scroll"><table class="ord">
<tr><th>Réf.</th><th>Date</th><th>Cliente</th><th class="hide-m">Livraison</th><th class="r">Pièces</th><th class="r">Total</th><th>Statut</th><th>Action</th></tr>
<?php foreach ($rows as $o): ?>
<tr data-href="order.php?id=<?= $o['id'] ?>"><td><b><?= e($o['ref']) ?></b></td><td><?= fdate($o['created_at']) ?></td>
<td><?= e($o['name']) ?><div class="sub"><?= e($o['phone']) ?></div></td><td class="hide-m"><?= e($o['city']) ?><div class="sub"><?= e($o['gouvernorat']) ?></div></td>
<td class="r"><?= (int)$o['pcs'] ?></td><td class="r"><b><?= money0($o['total']) ?></b></td><td><?= badge($o['status'], ORDER_STATUS) ?></td>
<td><a class="btn sm wa" href="<?= e(wa_link($o['phone'], status_message($o))) ?>" target="_blank" rel="noopener" >WhatsApp</a><?php if (isset(NEXT_STATUS[$o['status']])): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="btn sm" name="next" value="<?= NEXT_STATUS[$o['status']][0] ?>"><?= e(NEXT_STATUS[$o['status']][1]) ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="empty"><?= array_sum($counts) ? 'Aucune commande ne correspond à ces filtres.' : 'Aucune commande pour l’instant. Elles arrivent ici dès qu’une cliente valide son panier.' ?></td></tr><?php endif; ?>
</table></div>
<?php if ($pages > 1): ?><div class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $pg ? 'on' : '' ?>" href="<?= e(qs(['p' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div>
<?php layout_bottom();
