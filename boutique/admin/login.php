<?php
require __DIR__ . '/../inc/admin.php';
$err = '';
if (post()) {
    check_csrf();
    if (rate_limited('login', 8, 900)) $err = 'Trop de tentatives. Réessayez dans 15 minutes.';
    else {
        $u = one('SELECT * FROM admins WHERE email = ?', [trim($_POST['email'] ?? '')]);
        if ($u && password_verify((string)($_POST['pass'] ?? ''), $u['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => $u['id'], 'email' => $u['email'], 'name' => $u['name']];
            $_SESSION['admin_exp'] = time() + 8 * 3600;
            q('UPDATE admins SET last_login = ? WHERE id = ?', [now(), $u['id']]);
            if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) q('UPDATE admins SET pass_hash = ? WHERE id = ?', [password_hash($_POST['pass'], PASSWORD_DEFAULT), $u['id']]);
            redirect('index.php');
        }
        usleep(400000); $err = 'E-mail ou mot de passe incorrect.';
    }
}
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Connexion — ATHAR</title>
<meta name="robots" content="noindex"><link rel="icon" href="../favicon.svg"><link rel="stylesheet" href="assets/admin.css"></head>
<body style="background:var(--cafe)"><form class="login" method="post">
<div style="color:var(--datte)"><?= mono_svg(70) ?></div>
<div style="font-family:'Aref Ruqaa';font-size:46px;color:var(--datte);line-height:1.1">أثر</div>
<div style="font-size:12px;letter-spacing:.3em;color:var(--muted);margin-bottom:14px">TABLEAU DE BORD</div>
<?= csrf_field() ?>
<input name="email" type="email" placeholder="E-mail" required autofocus autocomplete="username">
<input name="pass" type="password" placeholder="Mot de passe" required autocomplete="current-password">
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<button class="btn">Se connecter</button>
</form></body></html>
