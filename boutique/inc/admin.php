<?php
/* ATHAR · أثر — outils du tableau de bord (connexion, mise en page) */
require __DIR__ . '/bootstrap.php';
start_session();
header('X-Robots-Tag: noindex, nofollow');

function admin(): ?array { return $_SESSION['admin'] ?? null; }
function require_admin(): array {
    $a = admin();
    if (!$a || ($_SESSION['admin_exp'] ?? 0) < time()) { session_regenerate_id(true); unset($_SESSION['admin']); header('Location: login.php'); exit; }
    $_SESSION['admin_exp'] = time() + 8 * 3600;
    return $a;
}
function post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function flash(?string $msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
/* après un changement de statut : message + bouton WhatsApp prêt à envoyer à la cliente */
function flash_status(int $oid): void {
    $o = one('SELECT * FROM orders WHERE id = ?', [$oid]); if (!$o) return;
    flash($o['ref'] . ' : ' . (ORDER_STATUS[$o['status']][0] ?? $o['status']) . '.');
    if (in_array($o['status'], ['confirmee', 'expediee', 'livree'], true)) $_SESSION['flash_wa'] = [$o['name'], wa_link($o['phone'], status_message($o))];
}
function badge(string $st, array $map): string { [$l, $c] = $map[$st] ?? [$st, '#999']; return '<span class="badge" style="--c:' . $c . '">' . e($l) . '</span>'; }
function fdate(?string $d, bool $time = true): string { if (!$d) return '—'; $t = strtotime($d); return date($time ? 'd/m/Y H:i' : 'd/m/Y', $t); }
function qs(array $over = []): string { return '?' . http_build_query(array_filter(array_merge($_GET, $over), fn($v) => $v !== null && $v !== '')); }

function mono_svg(int $s = 34): string {
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="none" stroke="currentColor" stroke-width="2.4" stroke-dasharray="5.4 3.8" stroke-linecap="round"/><circle cx="50" cy="50" r="38" fill="none" stroke="#B7814A" stroke-width="1.2"/><text x="50" y="77" text-anchor="middle" font-family="Aref Ruqaa" font-weight="700" font-size="84" fill="currentColor">ا</text><text x="58" y="37" text-anchor="middle" font-family="Aref Ruqaa" font-weight="700" font-size="36" fill="#B7814A">ء</text></svg>';
}

function layout_top(string $title, string $active = ''): void {
    $a = admin();
    $todo = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'nouvelle'");
    $rdv = (int)val("SELECT COUNT(*) FROM appointments WHERE status = 'demande'");
    $nav = [
        ['index.php', 'dash', 'Tableau de bord', '<path d="M3 13h8V3H3v10Zm10 8h8V11h-8v10ZM3 21h8v-6H3v6Zm10-18v6h8V3h-8Z"/>'],
        ['orders.php', 'orders', 'Commandes', '<path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/>', $todo],
        ['products.php', 'products', 'Produits & stock', '<path d="M4 7l8-4 8 4v10l-8 4-8-4V7Z"/><path d="M4 7l8 4 8-4M12 11v10"/>'],
        ['appointments.php', 'rdv', 'Essayages', '<rect x="3" y="5" width="18" height="16" rx="1.5"/><path d="M3 10h18M8 3v4M16 3v4"/>', $rdv],
        ['customers.php', 'customers', 'Clientes', '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.5-6 8-6s7 2 8 6"/>'],
        ['subscribers.php', 'subs', 'Abonnées', '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>'],
        ['stats.php', 'stats', 'Statistiques', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
        ['settings.php', 'settings', 'Réglages', '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z"/>'],
    ];
    ?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> — ATHAR admin</title><meta name="robots" content="noindex"><link rel="icon" href="../favicon.svg">
<link rel="stylesheet" href="assets/admin.css?v=2"></head><body data-last="<?= (int)val('SELECT COALESCE(MAX(id),0) FROM orders') ?>">
<aside class="side" id="side">
  <a class="brand" href="index.php"><?= mono_svg(38) ?><span><b>أثر</b><small>ATHAR · admin</small></span></a>
  <nav><?php foreach ($nav as $n): ?>
    <a href="<?= $n[0] ?>" class="<?= $active === $n[1] ? 'on' : '' ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><?= $n[3] ?></svg><?= e($n[2]) ?><?php if (!empty($n[4])): ?><i><?= (int)$n[4] ?></i><?php endif; ?></a>
  <?php endforeach; ?></nav>
  <div class="me"><span><?= e($a['name'] ?? '') ?><small><?= e($a['email'] ?? '') ?></small></span><a href="../" target="_blank">Voir la boutique ↗</a><a href="logout.php">Se déconnecter</a></div>
</aside>
<main class="main">
  <header class="top"><button class="menu" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu">☰</button><h1><?= e($title) ?></h1><button class="bell" id="bell" type="button" aria-pressed="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15L6 16Z"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0"/></svg><span>Activer l’alerte sonore</span></button><div class="top-r" id="topR"></div></header>
  <?php if ($f = flash()): ?><div class="flash"><span><?= e($f) ?></span><?php if (!empty($_SESSION['flash_wa'])): [$wn, $wu] = $_SESSION['flash_wa']; unset($_SESSION['flash_wa']); ?><a class="btn sm wa" href="<?= e($wu) ?>" target="_blank" rel="noopener">Prévenir <?= e($wn) ?> sur WhatsApp</a><?php endif; ?></div><?php endif;
}

function layout_bottom(): void { ?>
</main><div class="pop" id="pop" role="status"></div><script src="assets/admin.js?v=2"></script></body></html><?php }

/* restock / destock selon le passage en « annulée » */
function apply_status(int $oid, string $new, string $by): void {
    $o = one('SELECT * FROM orders WHERE id = ?', [$oid]); if (!$o || !isset(ORDER_STATUS[$new]) || $o['status'] === $new) return;
    $items = all('SELECT * FROM order_items WHERE order_id = ?', [$oid]);
    db()->beginTransaction();
    if ($new === 'annulee') foreach ($items as $it) if ($it['product_id']) q('UPDATE stock SET qty = qty + ? WHERE product_id = ? AND size = ?', [$it['qty'], $it['product_id'], $it['size']]);
    if ($o['status'] === 'annulee') foreach ($items as $it) if ($it['product_id']) q('UPDATE stock SET qty = CASE WHEN qty >= ? THEN qty - ? ELSE 0 END WHERE product_id = ? AND size = ?', [$it['qty'], $it['qty'], $it['product_id'], $it['size']]);
    q('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?', [$new, now(), $oid]);
    q('INSERT INTO order_log (order_id, at, status, by_admin) VALUES (?,?,?,?)', [$oid, now(), $new, $by]);
    db()->commit();
}

function status_message(array $o): string {
    $ar = ($o['lang'] ?? 'fr') === 'ar';
    $m = [
        'confirmee' => [$ar ? "مرحباً {$o['name']}، تم تأكيد طلبك {$o['ref']} من أثر. شكراً!" : "Bonjour {$o['name']}, votre commande ATHAR {$o['ref']} est confirmée. Merci !"],
        'expediee' => [$ar ? "مرحباً {$o['name']}، طلبك {$o['ref']} في الطريق إليك. المبلغ عند الاستلام: " . money($o['total']) : "Bonjour {$o['name']}, votre commande {$o['ref']} est en route. À payer à la livraison : " . money($o['total']) . '.'],
        'livree' => [$ar ? "شكراً {$o['name']} على ثقتك في أثر! شاركي إطلالتك مع #أثر" : "Merci {$o['name']} pour votre confiance ! Partagez votre look avec #athar sur Instagram."],
    ];
    return $m[$o['status']][0] ?? ($ar ? "مرحباً {$o['name']}، بخصوص طلبك {$o['ref']} من أثر:" : "Bonjour {$o['name']}, au sujet de votre commande ATHAR {$o['ref']} :");
}

function csv_download(string $name, array $head, array $rows): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $head, ';');
    foreach ($rows as $r) fputcsv($out, array_values($r), ';');
    fclose($out); exit;
}
