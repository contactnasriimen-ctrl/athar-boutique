<?php
/* ATHAR · أثر — installation (à utiliser une seule fois) */
declare(strict_types=1);
require __DIR__ . '/inc/schema.php';
require __DIR__ . '/inc/catalogue.php';
mb_internal_encoding('UTF-8');
$cfgFile = __DIR__ . '/config.php';
$err = ''; $done = false;
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if (is_file($cfgFile)) { $done = 'already'; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver = ($_POST['driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    $db = ['driver' => $driver, 'host' => trim($_POST['host'] ?? 'localhost'), 'port' => (int)($_POST['port'] ?? 3306),
           'name' => trim($_POST['name'] ?? ''), 'user' => trim($_POST['user'] ?? ''), 'pass' => (string)($_POST['pass'] ?? ''),
           'sqlite' => __DIR__ . '/data/athar.sqlite'];
    $email = trim($_POST['email'] ?? ''); $pass = (string)($_POST['apass'] ?? ''); $aname = trim($_POST['aname'] ?? 'Admin');
    $wa = preg_replace('/\D+/', '', $_POST['whatsapp'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Adresse e-mail administrateur invalide.';
    elseif (mb_strlen($pass) < 8) $err = 'Le mot de passe doit faire au moins 8 caractères.';
    else {
        try {
            $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
            if ($driver === 'sqlite') { @mkdir(__DIR__ . '/data', 0750, true); $pdo = new PDO('sqlite:' . $db['sqlite'], null, null, $opt); }
            else $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']), $db['user'], $db['pass'], $opt);
            create_schema($pdo, $driver); seed_data($pdo); seed_catalogue($pdo);
            $pdo->prepare('DELETE FROM admins WHERE email = ?')->execute([$email]);
            $pdo->prepare('INSERT INTO admins (email, name, pass_hash) VALUES (?,?,?)')->execute([$email, $aname, password_hash($pass, PASSWORD_DEFAULT)]);
            if ($wa) $pdo->prepare('UPDATE settings SET v = ? WHERE k = ?')->execute([$wa, 'whatsapp']);
            $pdo->prepare('UPDATE settings SET v = ? WHERE k = ?')->execute([$email, 'notify_email']);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'athar-tn.com') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
            $cfg = "<?php\n// Généré par install.php le " . date('Y-m-d H:i') . " — ne pas partager ce fichier.\nreturn " . var_export(['db' => $db, 'site_url' => $url], true) . ";\n";
            if (file_put_contents($cfgFile, $cfg) === false) throw new RuntimeException('Impossible d’écrire config.php : vérifiez les droits d’écriture du dossier.');
            @chmod($cfgFile, 0640);
            $done = 'ok';
        } catch (Throwable $ex) { $err = 'Connexion ou création impossible : ' . $ex->getMessage(); }
    }
}
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Installation — ATHAR</title>
<meta name="robots" content="noindex"><link rel="icon" href="favicon.svg">
<style>
body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#FAF5EC;color:#3B2A21}
.box{max-width:560px;margin:6vh auto;background:#fff;border:1px solid #E6D9C4;padding:34px}
h1{font:400 34px Georgia,serif;margin:0 0 4px}small{color:#7a6658}
label{display:block;font-size:13px;margin:16px 0 5px;color:#6b584c}input,select{width:100%;padding:11px;border:1px solid #E6D9C4;font:inherit;box-sizing:border-box}
.row{display:grid;grid-template-columns:2fr 1fr;gap:10px}fieldset{border:0;border-top:1px dashed #B7814A;margin:24px 0 0;padding:14px 0 0}legend{font-weight:600;color:#6E4632;padding-right:8px}
button,.b{display:inline-block;margin-top:26px;background:#6E4632;color:#FAF5EC;border:0;padding:14px 22px;font:600 14px system-ui;letter-spacing:.06em;cursor:pointer;text-decoration:none}
.err{background:#f6e3dc;border-left:3px solid #a33;padding:10px 14px;margin-top:14px}.ok{background:#e7efe3;border-left:3px solid #3E7D4F;padding:12px 14px;margin-top:14px}
.my{display:block}.sq .my{display:none}
</style></head><body><div class="box">
<h1>ATHAR · أثر</h1><small>Installation de la boutique et du tableau de bord</small>
<?php if ($done === 'ok'): ?>
  <div class="ok">Installation terminée. Pour la sécurité, <b>supprimez le fichier install.php</b> de votre hébergement.</div>
  <a class="b" href="admin/">Ouvrir le tableau de bord</a> &nbsp; <a href="./">Voir la boutique</a>
<?php elseif ($done === 'already'): ?>
  <div class="ok">La boutique est déjà installée. Supprimez install.php de votre hébergement.</div><a class="b" href="admin/">Tableau de bord</a>
<?php else: ?>
  <?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>
  <form method="post" id="f">
    <fieldset><legend>Base de données</legend>
      <label>Type</label><select name="driver" id="drv"><option value="mysql">MySQL / MariaDB (recommandé)</option><option value="sqlite">SQLite (fichier, sans serveur)</option></select>
      <div class="my"><div class="row"><div><label>Serveur (chez OVH : se termine par .mysql.db)</label><input name="host" value="<?= h($_POST['host'] ?? 'localhost') ?>"></div><div><label>Port</label><input name="port" value="<?= h($_POST['port'] ?? '3306') ?>"></div></div>
      <label>Nom de la base</label><input name="name" value="<?= h($_POST['name'] ?? '') ?>">
      <div class="row"><div><label>Utilisateur</label><input name="user" value="<?= h($_POST['user'] ?? '') ?>"></div><div><label>Mot de passe</label><input name="pass" type="password"></div></div></div>
    </fieldset>
    <fieldset><legend>Compte administrateur</legend>
      <label>Nom</label><input name="aname" value="<?= h($_POST['aname'] ?? '') ?>" required>
      <label>E-mail (identifiant + notifications de commandes)</label><input name="email" type="email" value="<?= h($_POST['email'] ?? '') ?>" required>
      <label>Mot de passe (8 caractères minimum)</label><input name="apass" type="password" minlength="8" required>
    </fieldset>
    <fieldset><legend>Boutique</legend>
      <label>Numéro WhatsApp de la boutique (ex. 21698123456)</label><input name="whatsapp" value="<?= h($_POST['whatsapp'] ?? '') ?>">
    </fieldset>
    <button>Installer</button>
  </form>
  <script>const d=document.getElementById('drv'),f=document.getElementById('f');d.onchange=()=>f.classList.toggle('sq',d.value==='sqlite');</script>
<?php endif; ?>
</div></body></html>
