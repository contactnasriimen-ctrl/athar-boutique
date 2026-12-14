<?php
require __DIR__ . '/../inc/admin.php';
$me = require_admin();
if (post()) {
    check_csrf();
    if (isset($_POST['shop'])) {
        set_setting('whatsapp', preg_replace('/\D+/', '', $_POST['whatsapp'] ?? ''));
        set_setting('shipping_fee', (string)max(0, (float)str_replace(',', '.', $_POST['shipping_fee'] ?? '0')));
        set_setting('free_shipping_from', (string)max(0, (float)str_replace(',', '.', $_POST['free_shipping_from'] ?? '0')));
        set_setting('low_stock', (string)max(0, (int)($_POST['low_stock'] ?? 2)));
        $em = trim($_POST['notify_email'] ?? ''); set_setting('notify_email', filter_var($em, FILTER_VALIDATE_EMAIL) ? $em : '');
        set_setting('instagram', filter_var($_POST['instagram'] ?? '', FILTER_VALIDATE_URL) ?: '');
        set_setting('shop_open', isset($_POST['shop_open']) ? '1' : '0');
        flash('Réglages enregistrés.');
    }
    if (isset($_POST['testmail'])) {
        $ok = notify_mail('Essai ATHAR', "Cet e-mail confirme que les nouvelles commandes vous seront bien signalées ici.\n\nS’il est arrivé dans les indésirables, marquez-le « non indésirable ».");
        flash($ok ? 'E-mail d’essai envoyé à ' . setting('notify_email') . '. Regardez aussi dans les indésirables.' : 'L’hébergement n’a pas pu envoyer l’e-mail. Vérifiez l’adresse, ou activez l’envoi d’e-mails chez l’hébergeur.');
    }
    if (isset($_POST['pwd'])) {
        $u = one('SELECT * FROM admins WHERE id = ?', [$me['id']]);
        if (!password_verify($_POST['old'] ?? '', $u['pass_hash'])) flash('Mot de passe actuel incorrect.');
        elseif (mb_strlen($_POST['new'] ?? '') < 8) flash('Le nouveau mot de passe doit faire au moins 8 caractères.');
        else { q('UPDATE admins SET pass_hash = ? WHERE id = ?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $me['id']]); flash('Mot de passe modifié.'); }
    }
    if (isset($_POST['adduser'])) {
        $em = trim($_POST['email'] ?? '');
        if (!filter_var($em, FILTER_VALIDATE_EMAIL) || mb_strlen($_POST['upass'] ?? '') < 8) flash('E-mail invalide ou mot de passe trop court (8 caractères).');
        elseif (one('SELECT id FROM admins WHERE email = ?', [$em])) flash('Ce compte existe déjà.');
        else { q('INSERT INTO admins (email, name, pass_hash) VALUES (?,?,?)', [$em, trim($_POST['uname'] ?? ''), password_hash($_POST['upass'], PASSWORD_DEFAULT)]); flash('Compte ajouté.'); }
    }
    if (isset($_POST['deluser']) && (int)$_POST['deluser'] !== (int)$me['id']) { q('DELETE FROM admins WHERE id = ?', [(int)$_POST['deluser']]); flash('Compte supprimé.'); }
    redirect('settings.php');
}
$users = all('SELECT id, email, name, last_login FROM admins ORDER BY id');
layout_top('Réglages', 'settings');
?>
<div class="g2">
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="shop" value="1"><h2>Boutique</h2><div class="form-grid">
  <div><label class="f">WhatsApp de la boutique</label><input name="whatsapp" value="<?= e(shop_whatsapp()) ?>" placeholder="21698123456" inputmode="tel"></div>
  <div><label class="f">E-mail des notifications de commandes</label><input name="notify_email" value="<?= e(setting('notify_email')) ?>"></div>
  <div><label class="f">Frais de livraison (DT)</label><input name="shipping_fee" value="<?= e(setting('shipping_fee')) ?>" inputmode="decimal"></div>
  <div><label class="f">Livraison offerte dès (DT, 0 = jamais)</label><input name="free_shipping_from" value="<?= e(setting('free_shipping_from')) ?>" inputmode="decimal"></div>
  <div><label class="f">Alerte stock bas (pièces)</label><input type="number" min="0" name="low_stock" value="<?= e(setting('low_stock')) ?>"></div>
  <div><label class="f">Lien Instagram</label><input name="instagram" value="<?= e(setting('instagram')) ?>"></div>
  <div class="full"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="shop_open" <?= setting('shop_open', '1') === '1' ? 'checked' : '' ?> style="width:20px;height:20px"> Commandes en ligne ouvertes (décochez pour les vacances ou un inventaire)</label></div>
</div><div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px"><button class="btn">Enregistrer</button><button class="btn ghost" name="testmail" value="1">Enregistrer et m’envoyer un e-mail d’essai</button></div></form>
<div>
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="pwd" value="1"><h2>Mon mot de passe</h2><div style="display:grid;gap:10px">
    <input type="password" name="old" placeholder="Mot de passe actuel" required autocomplete="current-password"><input type="password" name="new" placeholder="Nouveau mot de passe (8 caractères min.)" required minlength="8" autocomplete="new-password"><button class="btn">Changer</button></div></form>
  <div class="card mt"><h2>Accès au tableau de bord</h2>
    <?php foreach ($users as $u): ?><div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f0e8dc"><span><b><?= e($u['name'] ?: $u['email']) ?></b><div class="sub" style="font-size:12.5px;color:var(--muted)"><?= e($u['email']) ?> · dernière connexion <?= fdate($u['last_login']) ?></div></span>
    <?php if ((int)$u['id'] !== (int)$me['id']): ?><form method="post" data-confirm="Supprimer cet accès ?"><?= csrf_field() ?><button class="btn sm danger" name="deluser" value="<?= $u['id'] ?>">Retirer</button></form><?php endif; ?></div><?php endforeach; ?>
    <form method="post" style="display:grid;gap:8px;margin-top:14px"><?= csrf_field() ?><input type="hidden" name="adduser" value="1"><input name="uname" placeholder="Nom (ex. vendeuse showroom)"><input name="email" type="email" placeholder="E-mail" required><input name="upass" type="password" placeholder="Mot de passe (8 caractères min.)" required minlength="8"><button class="btn ghost">Ajouter un accès</button></form></div>
</div></div>
<?php layout_bottom();
