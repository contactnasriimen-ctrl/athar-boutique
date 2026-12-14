<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
if (post()) { check_csrf(); if (isset($_POST['del'])) { q('DELETE FROM subscribers WHERE id = ?', [(int)$_POST['del']]); flash('Contact retiré.'); } redirect('subscribers.php'); }
$rows = all('SELECT * FROM subscribers ORDER BY id DESC LIMIT 1000');
$nE = count(array_filter($rows, fn($r) => $r['kind'] === 'email')); $nP = count($rows) - $nE;
layout_top('Abonnées', 'subs');
?>
<script>document.getElementById('topR').innerHTML = '<a class="btn ghost" href="export.php?t=subs">Exporter (Excel)</a>';</script>
<div class="kpis"><div class="kpi hl"><small>Inscrites</small><b><?= count($rows) ?></b><span>via « Soyez la première informée »</span></div>
<div class="kpi"><small>Par e-mail</small><b><?= $nE ?></b><span>pour les newsletters</span></div><div class="kpi"><small>Par WhatsApp</small><b><?= $nP ?></b><span>pour les annonces et listes de diffusion</span></div></div>
<div class="card"><div class="scroll"><table><tr><th>Contact</th><th>Type</th><th>Langue</th><th>Inscrite le</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><b><?= e($r['contact']) ?></b></td><td><?= $r['kind'] === 'email' ? 'E-mail' : 'Téléphone' ?></td><td><?= $r['lang'] === 'ar' ? 'Arabe' : 'Français' ?></td><td><?= fdate($r['created_at']) ?></td>
<td style="white-space:nowrap"><?php if ($r['kind'] === 'phone'): ?><a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($r['contact'], 'Bonjour, c’est ATHAR !')) ?>">WhatsApp</a> <?php endif; ?>
<form method="post" style="display:inline" data-confirm="Retirer ce contact ?"><?= csrf_field() ?><button class="btn sm danger" name="del" value="<?= $r['id'] ?>">Retirer</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">Personne pour l’instant. Le formulaire est en bas de la boutique.</td></tr><?php endif; ?>
</table></div></div>
<?php layout_bottom();
