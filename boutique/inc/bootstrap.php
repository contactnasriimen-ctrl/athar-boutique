<?php
/* ATHAR · أثر — socle commun (base de données, session, utilitaires) */
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Tunis');

define('ROOT', dirname(__DIR__));
define('CONFIG_FILE', ROOT . '/config.php');

if (!is_file(CONFIG_FILE)) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        $base = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false) ? '../' : '';
        header('Location: ' . $base . 'install.php');
        exit;
    }
}

function config(): array {
    static $c = null;
    if ($c === null) $c = is_file(CONFIG_FILE) ? require CONFIG_FILE : [];
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $d = config()['db'] ?? [];
    $pdo = make_pdo($d);
    return $pdo;
}

function make_pdo(array $d): PDO {
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    if (($d['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $d['sqlite'], null, null, $opt);
        $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $d['host'] ?? 'localhost', (int)($d['port'] ?? 3306), $d['name'] ?? '');
        $pdo = new PDO($dsn, $d['user'] ?? '', $d['pass'] ?? '', $opt);
        $pdo->exec("SET time_zone = '+01:00'");
    }
    return $pdo;
}

function is_sqlite(): bool { return (config()['db']['driver'] ?? 'mysql') === 'sqlite'; }

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function now(): string { return date('Y-m-d H:i:s'); }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v): string { return number_format((float)$v, 3, ',', ' ') . ' DT'; }
function money0($v): string { $v = (float)$v; return (fmod($v, 1.0) == 0.0 ? number_format($v, 0, ',', ' ') : number_format($v, 3, ',', ' ')) . ' DT'; }

/* réglages (table settings) */
function setting(string $k, $default = null) {
    static $cache = null;
    if ($cache === null) { $cache = []; foreach (all('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v']; }
    return $cache[$k] ?? $default;
}
function set_setting(string $k, string $v): void {
    if (one('SELECT k FROM settings WHERE k = ?', [$k])) q('UPDATE settings SET v = ? WHERE k = ?', [$v, $k]);
    else q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
}

/* session sécurisée */
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('athar_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf(): string { start_session(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function check_csrf(): void {
    start_session();
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) { http_response_code(400); exit('Session expirée, rechargez la page.'); }
}

/* constantes métier */
const SIZES = ['36', '38', '40', '42', '44'];
const LINES = ['ess' => ['Les Essentiels', 'الأساسيات'], 'sig' => ['Signature', 'التوقيع'], 'cer' => ['Cérémonie', 'الأفراح'], 'acc' => ['Accessoires', 'الإكسسوارات']];
const ORDER_STATUS = [
    'nouvelle' => ['Nouvelle', '#B7814A'], 'confirmee' => ['Confirmée', '#2F5D8A'], 'preparation' => ['En préparation', '#6E4632'],
    'expediee' => ['Expédiée', '#7A5BA6'], 'livree' => ['Livrée', '#3E7D4F'], 'annulee' => ['Annulée', '#9A9087'],
];
/* étape suivante d'une commande : [statut, libellé du bouton] */
const NEXT_STATUS = ['nouvelle' => ['confirmee', 'Confirmer'], 'confirmee' => ['preparation', 'Mettre en préparation'], 'preparation' => ['expediee', 'Marquer expédiée'], 'expediee' => ['livree', 'Marquer livrée']];
const RDV_STATUS = ['demande' => ['Demande', '#B7814A'], 'confirme' => ['Confirmé', '#2F5D8A'], 'honore' => ['Honoré', '#3E7D4F'], 'annule' => ['Annulé', '#9A9087']];
const PALETTE = [
    'datte' => ['#6E4632', 'Marron datte', 'بني تمري'], 'creme' => ['#EEE3D0', 'Crème', 'كريمي'], 'cafe' => ['#3B2A21', 'Brun café', 'بني قهوة'],
    'caramel' => ['#B7814A', 'Caramel', 'كراميل'], 'camel' => ['#8E6444', 'Camel', 'جملي'], 'blanc' => ['#FAF5EC', 'Blanc crème', 'أبيض كريمي'],
    'argent' => ['#C3C0BC', 'Argent', 'فضّي'], 'bordeaux' => ['#6E0F35', 'Bordeaux', 'خمري'], 'safran' => ['#D98324', 'Safran', 'زعفراني'], 'noir' => ['#17140F', 'Noir', 'أسود'],
    'emeraude' => ['#0E4B3A', 'Émeraude', 'زمرّدي'], 'bleu' => ['#2C4C86', 'Bleu nuit', 'أزرق ليلي'],
    'or' => ['#C8A24A', 'Or doux', 'ذهبي'], 'halwa' => ['#D8C3A5', 'Beige halwa', 'بيج'],
];
const GOUVERNORATS = ['Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan', 'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
    'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid', 'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili'];

function normalize_phone(string $p): string {
    $d = preg_replace('/\D+/', '', $p);
    if (strlen($d) === 11 && str_starts_with($d, '216')) $d = substr($d, 3);
    if (strlen($d) === 13 && str_starts_with($d, '00216')) $d = substr($d, 5);
    return $d;
}
function wa_link(string $phone, string $text = ''): string {
    $d = preg_replace('/\D+/', '', $phone);
    if (strlen($d) === 8) $d = '216' . $d;
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/* numéro WhatsApp de la boutique, vide tant que l'exemple livré n'a pas été remplacé */
function shop_whatsapp(): string { $d = preg_replace('/\D+/', '', (string)setting('whatsapp', '')); if (strlen($d) === 8) $d = '216' . $d; return strlen($d) < 10 || $d === '21600000000' ? '' : $d; }

/* produits */
function product_row_to_array(array $p, bool $withStock = true): array {
    $p['colors'] = json_decode($p['colors'] ?: '[]', true) ?: [];
    $p['images'] = json_decode($p['images'] ?: '[]', true) ?: [];
    $p['price'] = (float)$p['price'];
    if ($withStock) {
        $p['stock'] = [];
        foreach (all('SELECT size, qty FROM stock WHERE product_id = ?', [$p['id']]) as $s) $p['stock'][$s['size']] = (int)$s['qty'];
    }
    return $p;
}
function products(bool $activeOnly = true): array {
    $rows = all('SELECT * FROM products' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort, id');
    return array_map('product_row_to_array', $rows);
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

/* limite simple : n actions par fenêtre, par IP (table rate) */
function rate_limited(string $action, int $max, int $seconds): bool {
    $since = date('Y-m-d H:i:s', time() - $seconds);
    q('DELETE FROM rate WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int)val('SELECT COUNT(*) FROM rate WHERE ip = ? AND action = ? AND at >= ?', [client_ip(), $action, $since]);
    if ($n >= $max) return true;
    q('INSERT INTO rate (ip, action, at) VALUES (?, ?, ?)', [client_ip(), $action, now()]);
    return false;
}

function notify_mail(string $subject, string $body): bool {
    $to = setting('notify_email', '');
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $host = parse_url(config()['site_url'] ?? 'https://athar-tn.com', PHP_URL_HOST) ?: 'athar-tn.com';
    $headers = "From: ATHAR <no-reply@{$host}>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}
