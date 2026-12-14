<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
if (post()) {
    check_csrf();
    if (isset($_POST['set'], $_POST['id']) && isset(RDV_STATUS[$_POST['set']])) { q('UPDATE appointments SET status = ? WHERE id = ?', [$_POST['set'], (int)$_POST['id']]); flash('Essayage mis à jour.'); }
    if (isset($_POST['new'])) {
        $ph = normalize_phone($_POST['phone'] ?? ''); $dt = $_POST['date'] ?? '';
        if (mb_strlen(trim($_POST['name'] ?? '')) >= 2 && preg_match('/^\d{8}$/', $ph) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
            q('INSERT INTO appointments (name, phone, date, time, product_id, size, note, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
              [trim($_POST['name']), $ph, $dt, $_POST['time'] ?: null, (int)$_POST['product_id'] ?: null, $_POST['size'] ?: null, trim($_POST['note'] ?? ''), 'confirme', now()]);
            flash('Essayage ajouté.');
        } else flash('Vérifiez le nom, le téléphone (8 chiffres) et la date.');
    }
    redirect('appointments.php' . (isset($_GET['v']) ? '?v=' . urlencode($_GET['v']) : ''));
}
$v = $_GET['v'] ?? 'next'; $today = date('Y-m-d');
$where = $v === 'past' ? 'a.date < ?' : ($v === 'all' ? '1=1 OR a.date = ?' : 'a.date >= ?');
$rows = all("SELECT a.*, p.name_fr FROM appointments a LEFT JOIN products p ON p.id = a.product_id WHERE $where ORDER BY a.date " . ($v === 'past' ? 'DESC' : 'ASC') . ", a.time LIMIT 300", [$today]);
$byDay = []; foreach ($rows as $r) $byDay[$r['date']][] = $r;
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
layout_top('Essayages au showroom', 'rdv');
?>
<div class="chips"><a href="?v=next" class="<?= $v === 'next' ? 'on' : '' ?>">À venir</a><a href="?v=past" class="<?= $v === 'past' ? 'on' : '' ?>">Passés</a><a href="?v=all" class="<?= $v === 'all' ? 'on' : '' ?>">Tous</a>
<a href="export.php?t=rdv">Exporter</a></div>
<div class="g2">
<div class="days">
<?php foreach ($byDay as $d => $list): $t = strtotime($d); ?>
  <div class="card day"><h3><?= ucfirst($jours[(int)date('w', $t)]) ?> <?= date('d/m/Y', $t) ?><?= $d === $today ? ' — aujourd’hui' : '' ?></h3><div class="scroll"><table>
  <?php foreach ($list as $a): ?><tr><td style="width:70px"><b><?= e($a['time'] ?: '—') ?></b></td><td><b><?= e($a['name']) ?></b><div class="sub"><?= e($a['phone']) ?></div></td>
  <td><?= e($a['name_fr'] ?? 'Pièce non choisie') ?><?= $a['size'] ? ' · T' . e($a['size']) : '' ?><?php if ($a['note']): ?><div class="sub"><?= e($a['note']) ?></div><?php endif; ?></td>
  <td><?= badge($a['status'], RDV_STATUS) ?></td>
  <td style="white-space:nowrap"><form method="post" style="display:inline-flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
    <?php if ($a['status'] === 'demande'): ?><button class="btn sm" name="set" value="confirme">Confirmer</button><?php endif; ?>
    <?php if (in_array($a['status'], ['demande', 'confirme'], true)): ?><button class="btn sm ghost" name="set" value="honore">Venue</button><button class="btn sm ghost" name="set" value="annule">Annuler</button><?php endif; ?></form>
    <a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($a['phone'], "Bonjour {$a['name']}, c’est ATHAR. Nous confirmons votre essayage au showroom des Berges du Lac 2 le " . date('d/m', $t) . ($a['time'] ? " à {$a['time']}" : '') . '. À bientôt !')) ?>">WhatsApp</a></td></tr><?php endforeach; ?>
  </table></div></div>
<?php endforeach; ?>
<?php if (!$byDay): ?><div class="card empty">Aucun essayage <?= $v === 'past' ? 'passé' : 'prévu' ?>.</div><?php endif; ?>
</div>
<div class="card" style="align-self:start"><h2>Ajouter un essayage</h2><form method="post" style="display:grid;gap:10px"><?= csrf_field() ?><input type="hidden" name="new" value="1">
  <input name="name" placeholder="Prénom" required><input name="phone" placeholder="Téléphone (8 chiffres)" required>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px"><input type="date" name="date" min="<?= $today ?>" required><input type="time" name="time" step="900"></div>
  <select name="product_id"><option value="">Pièce (facultatif)</option><?php foreach (products(false) as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name_fr']) ?></option><?php endforeach; ?></select>
  <select name="size"><option value="">Taille</option><?php foreach (SIZES as $s): ?><option><?= $s ?></option><?php endforeach; ?></select>
  <textarea name="note" rows="2" placeholder="Note"></textarea><button class="btn">Ajouter</button></form></div>
</div>
<?php layout_bottom();
