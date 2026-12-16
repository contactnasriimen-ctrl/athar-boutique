<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
if (post()) {
    check_csrf();
    foreach ($_POST['stock'] ?? [] as $pid => $sizes) foreach ($sizes as $sz => $qv) {
        if (!in_array((string)$sz, SIZES, true)) continue;
        $qv = max(0, (int)$qv);
        if (one('SELECT qty FROM stock WHERE product_id = ? AND size = ?', [(int)$pid, $sz])) q('UPDATE stock SET qty = ? WHERE product_id = ? AND size = ?', [$qv, (int)$pid, $sz]);
        else q('INSERT INTO stock (product_id, size, qty) VALUES (?,?,?)', [(int)$pid, $sz, $qv]);
    }
    foreach ($_POST['price'] ?? [] as $pid => $pr) q('UPDATE products SET price = ? WHERE id = ?', [max(0, (float)str_replace(',', '.', $pr)), (int)$pid]);
    foreach (array_keys($_POST['price'] ?? []) as $pid) q('UPDATE products SET active = ? WHERE id = ?', [isset($_POST['active'][$pid]) ? 1 : 0, (int)$pid]);
    $zero = q('UPDATE products SET active = 0 WHERE active = 1 AND price <= 0')->rowCount(); // jamais en vente à 0 DT
    flash($zero ? "Enregistré. $zero pièce" . ($zero > 1 ? 's restent masquées' : ' reste masquée') . ' : il manque le prix.' : 'Stock, prix et visibilité enregistrés.'); redirect('products.php');
}
$P = products(false); $low = (int)setting('low_stock', '2');
$sold = []; foreach (all("SELECT product_id, SUM(qty) q FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.status <> 'annulee' GROUP BY product_id") as $r) $sold[$r['product_id']] = (int)$r['q'];
layout_top('Produits & stock', 'products');
?>
<script>document.getElementById('topR').innerHTML = '<a class="btn ghost" href="export.php?t=stock">Exporter le stock</a> <a class="btn" href="product.php">+ Ajouter une pièce</a>';</script>
<form method="post" class="card"><?= csrf_field() ?><div class="scroll"><table>
<tr><th></th><th>Pièce</th><th>Ligne</th><th class="r">Prix (DT)</th><?php foreach (SIZES as $s): ?><th class="r">T<?= $s ?></th><?php endforeach; ?><th class="r">Total</th><th class="r">Vendues</th><th>En ligne</th><th></th></tr>
<?php foreach ($P as $p): $tot = array_sum($p['stock']); ?>
<tr><td><img class="thumb" src="../<?= e($p['images'][0] ?? '') ?>" alt=""></td><td><b><?= e($p['name_fr']) ?></b><div class="sub ar"><?= e($p['name_ar']) ?></div></td><td><?= e(LINES[$p['line']][0] ?? '') ?></td>
<td class="r"><input class="stockin" style="width:84px" name="price[<?= $p['id'] ?>]" value="<?= e(rtrim(rtrim(number_format($p['price'], 3, '.', ''), '0'), '.')) ?>" inputmode="decimal"></td>
<?php foreach (SIZES as $s): ?><td class="r"><input class="stockin" data-low="<?= $low ?>" type="number" min="0" name="stock[<?= $p['id'] ?>][<?= $s ?>]" value="<?= (int)($p['stock'][$s] ?? 0) ?>"></td><?php endforeach; ?>
<td class="r"><b><?= $tot ?></b></td><td class="r"><?= $sold[$p['id']] ?? 0 ?></td>
<td><input type="checkbox" name="active[<?= $p['id'] ?>]" <?= $p['active'] ? 'checked' : '' ?> style="width:20px;height:20px"></td><td><a class="btn sm ghost" href="product.php?id=<?= $p['id'] ?>">Modifier</a></td></tr>
<?php endforeach; ?>
</table></div><div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;gap:10px;flex-wrap:wrap"><span class="sub" style="color:var(--muted);font-size:13px">Orange : <?= $low ?> pièces ou moins · Rouge : épuisé. Le stock baisse tout seul à chaque commande.</span><button class="btn">Enregistrer les modifications</button></div></form>
<?php layout_bottom();
