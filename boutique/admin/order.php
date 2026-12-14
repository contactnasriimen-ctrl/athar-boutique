<?php
require __DIR__ . '/../inc/admin.php';
$me = require_admin();
$id = (int)($_GET['id'] ?? 0);
$o = one('SELECT * FROM orders WHERE id = ?', [$id]);
if (!$o) { http_response_code(404); exit('Commande introuvable'); }
if (post()) {
    check_csrf();
    if (isset($_POST['status'])) { apply_status($id, $_POST['status'], $me['email']); flash_status($id); }
    if (isset($_POST['admin_note'])) { q('UPDATE orders SET admin_note = ?, updated_at = ? WHERE id = ?', [mb_substr($_POST['admin_note'], 0, 2000), now(), $id]); flash('Note enregistrée.'); }
    if (isset($_POST['address'])) {
        q('UPDATE orders SET name = ?, phone = ?, city = ?, gouvernorat = ?, address = ?, updated_at = ? WHERE id = ?',
          [mb_substr(trim($_POST['name']), 0, 160), normalize_phone($_POST['phone']), mb_substr(trim($_POST['city']), 0, 120), $_POST['gouvernorat'], mb_substr(trim($_POST['address']), 0, 500), now(), $id]);
        flash('Coordonnées mises à jour.');
    }
    redirect('order.php?id=' . $id);
}
$items = all('SELECT i.*, p.images FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE order_id = ?', [$id]);
$log = all('SELECT * FROM order_log WHERE order_id = ? ORDER BY id', [$id]);
$cust = $o['customer_id'] ? one('SELECT c.*, (SELECT COUNT(*) FROM orders WHERE customer_id = c.id) n FROM customers c WHERE id = ?', [$o['customer_id']]) : null;
$colName = fn($c) => PALETTE[$c][1] ?? $c;

if (isset($_GET['print'])): ?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Bon de livraison <?= e($o['ref']) ?></title><link rel="stylesheet" href="assets/admin.css">
<style>body{background:#fff;display:block;padding:30px;font-size:14px}.bl{max-width:760px;margin:auto}.bl h1{font:500 30px 'Cormorant Garamond',serif}.cols{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin:24px 0}.big{font-size:22px;font-weight:500}</style></head>
<body onload="window.print()"><div class="bl">
<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid var(--cafe);padding-bottom:14px"><div style="display:flex;gap:12px;align-items:center;color:var(--datte)"><?= mono_svg(54) ?><div><div style="font-family:'Aref Ruqaa';font-size:34px;line-height:1">أثر</div><div style="letter-spacing:.3em;font-size:11px">ATHAR · TUNIS</div></div></div>
<div style="text-align:right"><h1>Bon de livraison</h1><b><?= e($o['ref']) ?></b> · <?= fdate($o['created_at'], false) ?></div></div>
<div class="cols"><div><div class="sub" style="color:var(--muted)">LIVRER À</div><div class="big"><?= e($o['name']) ?></div><?= e($o['phone']) ?><br><?= nl2br(e($o['address'])) ?><br><?= e($o['city']) ?> — <?= e($o['gouvernorat']) ?><?php if ($o['note']): ?><br><i>Remarque : <?= e($o['note']) ?></i><?php endif; ?></div>
<div><div class="sub" style="color:var(--muted)">EXPÉDITEUR</div><b>ATHAR</b><br>Les Berges du Lac 2, Tunis<br><?= e(setting('whatsapp')) ?><br>athar-tn.com</div></div>
<table><tr><th>Pièce</th><th>Taille</th><th>Couleur</th><th class="r">Qté</th><th class="r">Prix</th><th class="r">Total</th></tr>
<?php foreach ($items as $it): ?><tr><td><?= e($it['name']) ?></td><td><?= e($it['size']) ?></td><td><?= e($colName($it['color'])) ?></td><td class="r"><?= (int)$it['qty'] ?></td><td class="r"><?= money($it['unit_price']) ?></td><td class="r"><?= money($it['qty'] * $it['unit_price']) ?></td></tr><?php endforeach; ?>
<tr><td colspan="5" class="r">Livraison</td><td class="r"><?= money($o['shipping']) ?></td></tr>
<tr><td colspan="5" class="r big">À encaisser à la livraison</td><td class="r big"><?= money($o['total']) ?></td></tr></table>
<p style="margin-top:40px;color:var(--muted);text-align:center;font-style:italic">Merci pour votre confiance — شكراً · L’empreinte couture, au quotidien.</p></div></body></html>
<?php exit; endif;

layout_top('Commande ' . $o['ref'], 'orders');
?>
<script>document.getElementById('topR').innerHTML = '<a class="btn ghost" href="order.php?id=<?= $id ?>&print=1" target="_blank">Imprimer le bon de livraison</a> <a class="btn wa" target="_blank" rel="noopener" href="<?= e(wa_link($o['phone'], status_message($o))) ?>">Écrire sur WhatsApp</a>';</script>
<div class="g2">
<div>
  <div class="card"><h2>Pièces commandées <span><?= badge($o['status'], ORDER_STATUS) ?></span></h2><div class="scroll"><table>
  <tr><th></th><th>Pièce</th><th>Taille</th><th>Couleur</th><th class="r">Qté</th><th class="r">Total</th></tr>
  <?php foreach ($items as $it): $im = json_decode($it['images'] ?? '[]', true)[0] ?? null; ?>
  <tr><td><?php if ($im): ?><img class="thumb" src="../<?= e($im) ?>" alt=""><?php endif; ?></td><td><b><?= e($it['name']) ?></b><div class="sub"><?= money0($it['unit_price']) ?> l’unité</div></td><td><?= e($it['size']) ?></td>
  <td><?php if (isset(PALETTE[$it['color']])): ?><i style="display:inline-block;width:14px;height:14px;border-radius:50%;background:<?= PALETTE[$it['color']][0] ?>;vertical-align:-2px;border:1px solid #0002"></i> <?php endif; ?><?= e($colName($it['color'])) ?></td>
  <td class="r"><?= (int)$it['qty'] ?></td><td class="r"><?= money0($it['qty'] * $it['unit_price']) ?></td></tr>
  <?php endforeach; ?>
  <tr><td colspan="5" class="r">Sous-total</td><td class="r"><?= money0($o['subtotal']) ?></td></tr>
  <tr><td colspan="5" class="r">Livraison</td><td class="r"><?= $o['shipping'] > 0 ? money0($o['shipping']) : 'Offerte' ?></td></tr>
  <tr><td colspan="5" class="r"><b>Total à encaisser</b><div class="sub">Paiement à la livraison</div></td><td class="r"><b style="font-size:18px"><?= money0($o['total']) ?></b></td></tr>
  </table></div></div>
  <div class="card mt"><h2>Note interne</h2><form method="post"><?= csrf_field() ?><textarea name="admin_note" rows="3" placeholder="Ex. : appelée le 12/12, livraison souhaitée l’après-midi"><?= e($o['admin_note']) ?></textarea><button class="btn sm" style="margin-top:10px">Enregistrer la note</button></form></div>
</div>
<div>
  <div class="card"><h2>Où en est la commande</h2>
    <?php $flow = ['nouvelle', 'confirmee', 'preparation', 'expediee', 'livree']; $at = array_search($o['status'], $flow, true); ?>
    <?php if ($at !== false): ?><ol class="flow"><?php foreach ($flow as $i => $k): ?><li class="<?= $i <= $at ? 'ok' : '' ?>"><?= e(ORDER_STATUS[$k][0]) ?></li><?php endforeach; ?></ol><?php endif; ?>
    <?php if (isset(NEXT_STATUS[$o['status']])): ?><form method="post"><?= csrf_field() ?><button class="btn big-next" name="status" value="<?= NEXT_STATUS[$o['status']][0] ?>"><?= e(NEXT_STATUS[$o['status']][1]) ?></button></form>
    <p class="sub" style="margin:8px 0 14px;font-size:13px;color:var(--muted)"><?= ['nouvelle' => 'Appelez d’abord la cliente pour confirmer la taille et l’adresse.', 'confirmee' => 'La cliente a confirmé : l’atelier peut préparer le colis.', 'preparation' => 'Imprimez le bon de livraison et remettez le colis au livreur.', 'expediee' => 'Une fois les ' . money0($o['total']) . ' encaissés.'][$o['status']] ?></p><?php endif; ?>
    <details><summary style="cursor:pointer;color:var(--datte);margin-bottom:8px">Changer autrement (annuler, revenir en arrière)</summary><form method="post" style="display:flex;gap:8px"><?= csrf_field() ?><select name="status" style="flex:1"><?php foreach (ORDER_STATUS as $k => [$l]): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><button class="btn ghost">Mettre à jour</button></form>
    <p class="sub" style="margin-top:8px;font-size:12.5px;color:var(--muted)">Passer en « Annulée » remet automatiquement les pièces en stock.</p></details>
    <div class="timeline" style="margin-top:12px"><?php foreach ($log as $l): ?><div><?= fdate($l['at']) ?> — <b><?= e(ORDER_STATUS[$l['status']][0] ?? $l['status']) ?></b> <span>(<?= e($l['by_admin']) ?>)</span></div><?php endforeach; ?></div></div>
  <div class="card mt"><h2>Cliente</h2>
    <dl class="info"><dt>Nom</dt><dd><b><?= e($o['name']) ?></b></dd><dt>Téléphone</dt><dd><a href="tel:+216<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></dd>
    <?php if ($o['email']): ?><dt>E-mail</dt><dd><?= e($o['email']) ?></dd><?php endif; ?>
    <dt>Adresse</dt><dd><?= nl2br(e($o['address'])) ?><br><?= e($o['city']) ?> — <?= e($o['gouvernorat']) ?></dd>
    <?php if ($o['note']): ?><dt>Remarque</dt><dd><i><?= e($o['note']) ?></i></dd><?php endif; ?>
    <dt>Langue</dt><dd><?= $o['lang'] === 'ar' ? 'Arabe' : 'Français' ?></dd>
    <?php if ($cust): ?><dt>Historique</dt><dd><a href="orders.php?q=<?= e($o['phone']) ?>" style="border-bottom:1px dashed var(--caramel)"><?= (int)$cust['n'] ?> commande<?= $cust['n'] > 1 ? 's' : '' ?></a></dd><?php endif; ?></dl>
    <details style="margin-top:12px"><summary style="cursor:pointer;color:var(--datte)">Modifier les coordonnées</summary>
      <form method="post" style="display:grid;gap:8px;margin-top:10px"><?= csrf_field() ?><input name="name" value="<?= e($o['name']) ?>"><input name="phone" value="<?= e($o['phone']) ?>">
      <select name="gouvernorat"><?php foreach (GOUVERNORATS as $g): ?><option <?= $o['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select>
      <input name="city" value="<?= e($o['city']) ?>"><textarea name="address" rows="2"><?= e($o['address']) ?></textarea><button class="btn sm">Enregistrer</button></form></details>
  </div>
</div></div>
<?php layout_bottom();
