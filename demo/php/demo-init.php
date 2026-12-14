<?php
/* Base de DÉMONSTRATION : pièces, prix, clientes et commandes inventés. Ne pas envoyer sur l'hébergement.
   Les numéros 60 000 0xx ne sont pas attribués en Tunisie : aucun message ne peut partir chez quelqu'un. */
$root = is_dir('/www/inc') ? '/www' : ($argv[1] ?? __DIR__);
$sqlite = $root . '/data/athar.sqlite';
@mkdir($root . '/data', 0777, true); @mkdir($root . '/uploads/products', 0777, true);
file_put_contents($root . '/config.php', "<?php\nreturn " . var_export(['db' => ['driver' => 'sqlite', 'sqlite' => $sqlite], 'site_url' => 'https://athar-tn.com'], true) . ";\n");
require $root . '/inc/bootstrap.php';
require $root . '/inc/schema.php';
create_schema(db(), 'sqlite'); seed_data(db());
q('INSERT INTO admins (email, name, pass_hash) VALUES (?,?,?)', ['demo@athar.test', 'Démo', password_hash('demo-athar', PASSWORD_BCRYPT, ['cost' => 5])]);

$ex = 'Pièce d’exemple : croquis d’atelier, à remplacer par vos photos.'; $exa = 'قطعة للعرض فقط: رسم من الورشة يُعوَّض بصوركم.';
$pieces = [
    ['cape-brodee', 'cer', 'Cape Zitouna', 'كاب الزيتونة', 420, ['creme', 'cafe'], 'Cape ouverte, galon caramel et motifs brodés de part et d’autre.', 'كاب مفتوح بسفيفة كراميل وزخارف مطرّزة على الجانبين.', 'Crêpe doublé. Nettoyage à sec.', 'كريب مبطّن. تنظيف جاف.', [0, 2, 3, 1, 0], 3],
    ['veste-velours', 'sig', 'Veste Médina', 'سترة المدينة', 345, ['cafe', 'datte'], 'Veste cintrée en velours, revers surpiqués à la main, deux boutons dorés.', 'سترة مخصّرة من القطيفة، ياقة بدرز يدوي وزرّان ذهبيان.', 'Velours de coton, doublure satin. Nettoyage à sec.', 'قطيفة قطنية وبطانة ساتان. تنظيف جاف.', [2, 4, 5, 3, 1], 5],
    ['robe-ceinturee', 'ess', 'Robe Yasmine', 'فستان ياسمين', 245, ['datte', 'caramel'], 'Robe midi à encolure en V, jupe évasée et ceinture à nouer.', 'فستان متوسط الطول بياقة V وتنورة واسعة وحزام يُربط.', 'Viscose fluide. Lavage à 30°.', 'فيسكوز ناعم. غسل على 30 درجة.', [3, 5, 4, 4, 2], 8],
    ['abaya-soir', 'cer', 'Abaya Layali', 'عباية ليالي', 390, ['cafe'], 'Abaya ample, double galon doré sur toute la longueur.', 'عباية واسعة بسفيفة ذهبية مزدوجة على كامل الطول.', 'Crêpe lourd. Nettoyage à sec.', 'كريب ثقيل. تنظيف جاف.', [1, 3, 2, 2, 2], 12],
    ['chemise-popeline', 'ess', 'Chemise Marsa', 'قميص المرسى', 135, ['blanc', 'creme'], 'Chemise droite, col surpiqué et boutons caramel.', 'قميص مستقيم بياقة مدروزة وأزرار كراميل.', 'Popeline de coton. Lavage à 40°.', 'بوبلين قطني. غسل على 40 درجة.', [4, 6, 6, 5, 3], 40],
    ['pantalon-large', 'ess', 'Pantalon Sahel', 'سروال الساحل', 165, ['caramel', 'cafe'], 'Taille haute, jambe large, surpiqûres contrastées.', 'خصر عالٍ وساق واسعة بدرز ظاهر.', 'Gabardine de coton. Lavage à 30°.', 'غبردين قطني. غسل على 30 درجة.', [2, 4, 3, 0, 1], 45],
    ['pochette-signee', 'acc', 'Pochette Datte', 'حقيبة التمر', 120, ['halwa', 'datte'], 'Rabat surpiqué, fermoir et chaîne dorés.', 'غطاء مدروز وقفل وسلسلة ذهبيان.', 'Cuir grainé.', 'جلد محبّب.', [0, 7, 0, 0, 0], 20],
    ['foulard-soie', 'acc', 'Foulard Halwa', 'فولار حلوى', 75, ['creme', 'halwa'], 'Carré roulotté, monogramme brodé au centre.', 'مربّع بحافة ملفوفة وشعار مطرّز في الوسط.', 'Twill de soie. Lavage à la main.', 'تويل حرير. غسل يدوي.', [0, 12, 0, 0, 0], 50],
];
foreach ($pieces as $i => [$slug, $line, $fr, $ar, $price, $cols, $dfr, $dar, $mfr, $mar, $st, $age]) {
    q('INSERT INTO products (slug, line, name_fr, name_ar, desc_fr, desc_ar, mat_fr, mat_ar, price, colors, images, active, sort, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,?,?)',
        [$slug, $line, $fr, $ar, "$dfr $ex", "$dar $exa", $mfr, $mar, $price, json_encode($cols), json_encode(["assets/demo/$slug.jpg", "assets/demo/$slug-detail.jpg"]), $i, date('Y-m-d H:i:s', time() - $age * 86400)]);
    $pid = (int)db()->lastInsertId();
    foreach (SIZES as $k => $s) if ($line !== 'acc' || $st[$k]) q('INSERT INTO stock (product_id, size, qty) VALUES (?,?,?)', [$pid, $s, $st[$k]]);
}
$who = [['Salma B.', 'Tunis', 'La Marsa'], ['Leïla K.', 'Tunis', 'Les Berges du Lac'], ['Nour H.', 'Sfax', 'Sfax'], ['Amel T.', 'Sousse', 'Sousse'], ['Rim D.', 'Nabeul', 'Hammamet'], ['Ines M.', 'Ariana', 'Ennasr'], ['Yosra G.', 'Monastir', 'Monastir'], ['Hela S.', 'Bizerte', 'Bizerte']];
foreach ($who as $i => [$n, $g, $c]) q('INSERT INTO customers (phone, name, city, gouvernorat, address, created_at) VALUES (?,?,?,?,?,?)', ['600000' . sprintf('%02d', $i + 1), $n, $c, $g, 'Adresse d’exemple', date('Y-m-d H:i:s', time() - (28 - $i) * 86400)]);
$orders = [[27, 2, 'livree', [[5, '38', 1]]], [24, 3, 'livree', [[2, '40', 1], [8, '38', 1]]], [20, 4, 'livree', [[3, '38', 1]]], [17, 5, 'annulee', [[6, '40', 1]]], [13, 6, 'livree', [[3, '42', 1], [5, '42', 1]]], [10, 7, 'livree', [[4, '40', 1]]], [7, 8, 'livree', [[1, '38', 1]]],
    [5, 1, 'expediee', [[2, '38', 1]]], [3, 4, 'preparation', [[3, '40', 1], [7, '38', 1]]], [1.2, 2, 'confirmee', [[1, '40', 1]]], [0.15, 3, 'nouvelle', [[4, '38', 1], [8, '38', 1]]]];
$flow = ['nouvelle', 'confirmee', 'preparation', 'expediee', 'livree'];
foreach ($orders as [$ago, $cid, $st, $items]) {
    $at = time() - (int)($ago * 86400); $d = date('Y-m-d H:i:s', $at); $cu = one('SELECT * FROM customers WHERE id = ?', [$cid]); $sub = 0; $rows = [];
    foreach ($items as [$pid, $s, $qty]) { $p = one('SELECT * FROM products WHERE id = ?', [$pid]); $rows[] = [$pid, $p['name_fr'], $s, json_decode($p['colors'], true)[0], $qty, (float)$p['price']]; $sub += $qty * (float)$p['price']; }
    $sh = $sub >= 400 ? 0 : 8;
    q('INSERT INTO orders (customer_id, status, name, phone, gouvernorat, city, address, subtotal, shipping, total, payment, lang, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$cid, $st, $cu['name'], $cu['phone'], $cu['gouvernorat'], $cu['city'], $cu['address'], $sub, $sh, $sub + $sh, 'cod', 'fr', $d, $d]);
    $oid = (int)db()->lastInsertId(); q('UPDATE orders SET ref = ? WHERE id = ?', ['ATH-' . date('ymd', $at) . '-' . sprintf('%04d', $oid), $oid]);
    foreach ($rows as $r) q('INSERT INTO order_items (order_id, product_id, name, size, color, qty, unit_price) VALUES (?,?,?,?,?,?,?)', [$oid, ...$r]);
    $steps = $st === 'annulee' ? ['nouvelle', 'annulee'] : array_slice($flow, 0, array_search($st, $flow, true) + 1);
    foreach ($steps as $k => $s) q('INSERT INTO order_log (order_id, at, status, by_admin) VALUES (?,?,?,?)', [$oid, date('Y-m-d H:i:s', min(time(), $at + $k * 43200)), $s, $k ? 'demo@athar.test' : 'site']);
}
foreach ([[1, '11:00', 'Ines M.', '60000006', 2, '38', 'demande'], [2, '15:00', 'Leïla K.', '60000002', 4, '42', 'confirme'], [5, '10:00', 'Hela S.', '60000008', 1, '40', 'demande']] as [$in, $h, $n, $ph, $pid, $s, $st])
    q('INSERT INTO appointments (name, phone, date, time, product_id, size, note, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)', [$n, $ph, date('Y-m-d', time() + $in * 86400), $h, $pid, $s, '', $st, now()]);
foreach (['60000005', 'cliente@exemple.test'] as $c) q('INSERT INTO subscribers (contact, kind, lang, created_at) VALUES (?,?,?,?)', [$c, strpos($c, '@') ? 'email' : 'phone', 'fr', now()]);
set_setting('notify_email', '');
echo 'ok';
