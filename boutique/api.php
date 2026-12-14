<?php
/* ATHAR · أثر — API publique : commandes et rendez-vous */
require __DIR__ . '/inc/bootstrap.php';
start_session();

$a = $_GET['a'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'method'], 405);
$in = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$tok = $_SERVER['HTTP_X_CSRF'] ?? '';
if (!$tok || !hash_equals($_SESSION['csrf'] ?? '', $tok)) json_out(['ok' => false, 'error' => 'session'], 400);
if (!empty($in['hp'])) json_out(['ok' => true, 'ref' => 'ATH-OK']); // pot de miel anti-robot
$lang = ($in['lang'] ?? 'fr') === 'ar' ? 'ar' : 'fr';
$T = fn($fr, $ar) => $lang === 'ar' ? $ar : $fr;

function clean(?string $s, int $max): string { return mb_substr(trim(strip_tags((string)$s)), 0, $max); }

if ($a === 'order') {
    if (setting('shop_open', '1') !== '1') json_out(['ok' => false, 'error' => $T('Les commandes en ligne sont momentanément fermées.', 'الطلبات عبر الإنترنت متوقفة مؤقتاً.')], 403);
    if (rate_limited('order', 6, 900)) json_out(['ok' => false, 'error' => $T('Trop de tentatives, réessayez dans quelques minutes.', 'محاولات كثيرة، حاولي بعد دقائق.')], 429);
    $c = $in['customer'] ?? [];
    $name = clean($c['name'] ?? '', 160); $phone = normalize_phone((string)($c['phone'] ?? ''));
    $email = clean($c['email'] ?? '', 190); $gov = clean($c['gouvernorat'] ?? '', 60); $city = clean($c['city'] ?? '', 120);
    $addr = clean($c['address'] ?? '', 500); $note = clean($c['note'] ?? '', 500);
    $errors = [];
    if (mb_strlen($name) < 3) $errors[] = $T('Nom', 'الاسم');
    if (!preg_match('/^[2-9]\d{7}$/', $phone)) $errors[] = $T('Téléphone (8 chiffres)', 'الهاتف (8 أرقام)');
    if (!in_array($gov, GOUVERNORATS, true)) $errors[] = $T('Gouvernorat', 'الولاية');
    if (mb_strlen($city) < 2) $errors[] = $T('Ville', 'المدينة');
    if (mb_strlen($addr) < 5) $errors[] = $T('Adresse', 'العنوان');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail';
    $items = array_slice(is_array($in['items'] ?? null) ? $in['items'] : [], 0, 30);
    if (!$items) $errors[] = $T('Panier vide', 'السلة فارغة');
    if ($errors) json_out(['ok' => false, 'error' => $T('À vérifier : ', 'يرجى التحقق من: ') . implode(', ', $errors)], 422);

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $lines = []; $subtotal = 0.0;
        foreach ($items as $it) {
            $pid = (int)($it['id'] ?? 0); $size = (string)($it['size'] ?? ''); $qty = max(1, min(10, (int)($it['qty'] ?? 1)));
            $color = clean($it['color'] ?? '', 40);
            $p = one('SELECT * FROM products WHERE id = ? AND active = 1', [$pid]);
            if (!$p || !in_array($size, SIZES, true)) throw new RuntimeException($T('Une pièce n’est plus disponible.', 'إحدى القطع لم تعد متوفرة.'));
            $upd = q('UPDATE stock SET qty = qty - ? WHERE product_id = ? AND size = ? AND qty >= ?', [$qty, $pid, $size, $qty]);
            if ($upd->rowCount() !== 1) throw new RuntimeException($T("Stock insuffisant : {$p['name_fr']} taille $size.", "المخزون غير كافٍ: {$p['name_ar']} مقاس $size."));
            $lines[] = [$pid, $p['name_fr'], $size, $color, $qty, (float)$p['price']];
            $subtotal += $qty * (float)$p['price'];
        }
        $free = (float)setting('free_shipping_from', '0');
        $shipping = ($free > 0 && $subtotal >= $free) ? 0.0 : (float)setting('shipping_fee', '0');
        $total = $subtotal + $shipping;
        // fiche cliente (par téléphone)
        $cust = one('SELECT id FROM customers WHERE phone = ?', [$phone]);
        if ($cust) { $cid = (int)$cust['id']; q('UPDATE customers SET name = ?, email = COALESCE(NULLIF(?, \'\'), email), city = ?, gouvernorat = ?, address = ? WHERE id = ?', [$name, $email, $city, $gov, $addr, $cid]); }
        else { q('INSERT INTO customers (phone, name, email, city, gouvernorat, address, created_at) VALUES (?,?,?,?,?,?,?)', [$phone, $name, $email ?: null, $city, $gov, $addr, now()]); $cid = (int)$pdo->lastInsertId(); }
        q('INSERT INTO orders (customer_id, status, name, phone, email, gouvernorat, city, address, note, subtotal, shipping, total, payment, lang, created_at, updated_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$cid, 'nouvelle', $name, $phone, $email ?: null, $gov, $city, $addr, $note, $subtotal, $shipping, $total, 'cod', $lang, now(), now()]);
        $oid = (int)$pdo->lastInsertId();
        $ref = 'ATH-' . date('ymd') . '-' . str_pad((string)$oid, 4, '0', STR_PAD_LEFT);
        q('UPDATE orders SET ref = ? WHERE id = ?', [$ref, $oid]);
        foreach ($lines as $l) q('INSERT INTO order_items (order_id, product_id, name, size, color, qty, unit_price) VALUES (?,?,?,?,?,?,?)', [$oid, ...$l]);
        q('INSERT INTO order_log (order_id, at, status, by_admin) VALUES (?,?,?,?)', [$oid, now(), 'nouvelle', 'site']);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $msg = $ex instanceof RuntimeException ? $ex->getMessage() : $T('Erreur technique, réessayez.', 'خطأ تقني، حاولي مجدداً.');
        json_out(['ok' => false, 'error' => $msg], 409);
    }
    $body = "Nouvelle commande $ref\n\n$name — $phone\n$addr, $city ($gov)\n\n";
    foreach ($lines as $l) $body .= "• {$l[4]} × {$l[1]} (T{$l[2]}" . ($l[3] ? ", {$l[3]}" : '') . ") — " . money($l[4] * $l[5]) . "\n";
    $body .= "\nTotal : " . money($total) . " (paiement à la livraison)\n";
    notify_mail("Nouvelle commande $ref — " . money($total), $body);
    json_out(['ok' => true, 'ref' => $ref, 'total' => $total, 'shipping' => $shipping,
        'wa' => shop_whatsapp() === '' ? '' : wa_link(shop_whatsapp(), $T("Bonjour ATHAR, je viens de passer la commande $ref.", "مرحباً أثر، قمت للتو بالطلب $ref."))]);
}

if ($a === 'rdv') {
    if (rate_limited('rdv', 5, 900)) json_out(['ok' => false, 'error' => $T('Trop de tentatives, réessayez plus tard.', 'محاولات كثيرة، حاولي لاحقاً.')], 429);
    $name = clean($in['name'] ?? '', 160); $phone = normalize_phone((string)($in['phone'] ?? ''));
    $date = (string)($in['date'] ?? ''); $time = preg_match('/^\d{2}:\d{2}$/', (string)($in['time'] ?? '')) ? $in['time'] : null;
    $pid = (int)($in['product_id'] ?? 0) ?: null; $size = in_array((string)($in['size'] ?? ''), SIZES, true) ? (string)$in['size'] : null;
    $note = clean($in['note'] ?? '', 500);
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (mb_strlen($name) < 2 || !preg_match('/^[2-9]\d{7}$/', $phone) || !$d || $d->format('Y-m-d') < date('Y-m-d'))
        json_out(['ok' => false, 'error' => $T('Vérifiez le prénom, le téléphone (8 chiffres) et la date.', 'تحقّقي من الاسم والهاتف (8 أرقام) والتاريخ.')], 422);
    if ($pid && !one('SELECT id FROM products WHERE id = ?', [$pid])) $pid = null;
    q('INSERT INTO appointments (name, phone, date, time, product_id, size, note, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)', [$name, $phone, $date, $time, $pid, $size, $note, 'demande', now()]);
    notify_mail("Demande d’essayage — $name le $date", "$name ($phone) souhaite un essayage le $date" . ($time ? " à $time" : '') . ".\n$note");
    json_out(['ok' => true, 'wa' => shop_whatsapp() === '' ? '' : wa_link(shop_whatsapp(), $T("Bonjour ATHAR, je viens de demander un essayage le $date.", "مرحباً أثر، طلبت موعد قياس يوم $date."))]);
}

if ($a === 'sub') {
    if (rate_limited('sub', 5, 900)) json_out(['ok' => false, 'error' => $T('Trop de tentatives, réessayez plus tard.', 'محاولات كثيرة، حاولي لاحقاً.')], 429);
    $c = trim((string)($in['contact'] ?? ''));
    if (filter_var($c, FILTER_VALIDATE_EMAIL)) { $kind = 'email'; $c = mb_strtolower($c); }
    elseif (preg_match('/^[2-9]\d{7}$/', $p = normalize_phone($c))) { $kind = 'phone'; $c = $p; }
    else json_out(['ok' => false, 'error' => $T('Entrez un e-mail ou un numéro à 8 chiffres.', 'أدخلي بريداً إلكترونياً أو رقماً من 8 أرقام.')], 422);
    if (!one('SELECT id FROM subscribers WHERE contact = ?', [$c])) q('INSERT INTO subscribers (contact, kind, lang, created_at) VALUES (?,?,?,?)', [$c, $kind, $lang, now()]);
    json_out(['ok' => true]);
}

/* suivi : la référence ET le téléphone doivent correspondre */
if ($a === 'track') {
    if (rate_limited('track', 20, 900)) json_out(['ok' => false, 'error' => $T('Trop de tentatives, réessayez plus tard.', 'محاولات كثيرة، حاولي لاحقاً.')], 429);
    $o = one('SELECT * FROM orders WHERE ref = ? AND phone = ?', [strtoupper(clean((string)($in['ref'] ?? ''), 24)), normalize_phone((string)($in['phone'] ?? ''))]);
    if (!$o) json_out(['ok' => false, 'error' => $T('Aucune commande ne correspond à cette référence et à ce numéro. Vérifiez les deux.', 'لا يوجد طلب مطابق لهذا الرقم المرجعي وهذا الهاتف. تحقّقي منهما.')], 404);
    json_out(['ok' => true, 'order' => ['ref' => $o['ref'], 'status' => $o['status'], 'total' => (float)$o['total'],
        'items' => array_map(fn($i) => ['fr' => $i['name'], 'ar' => $i['name_ar'] ?: $i['name'], 'qty' => (int)$i['qty']], all('SELECT i.name, i.qty, p.name_ar FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE i.order_id = ?', [$o['id']])),
        'log' => array_map(fn($l) => ['status' => $l['status'], 'at' => date('d/m/Y H:i', strtotime($l['at']))], all('SELECT status, at FROM order_log WHERE order_id = ? ORDER BY id', [$o['id']]))]]);
}

json_out(['ok' => false, 'error' => 'unknown'], 404);
