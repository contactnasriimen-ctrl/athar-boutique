<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$p = $id ? one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$p) { http_response_code(404); exit('Pièce introuvable'); }
$p = $p ? product_row_to_array($p) : ['id' => 0, 'slug' => '', 'line' => 'ess', 'name_fr' => '', 'name_ar' => '', 'desc_fr' => '', 'desc_ar' => '', 'mat_fr' => '', 'mat_ar' => '', 'price' => 0, 'colors' => [], 'images' => [], 'active' => 1, 'sort' => 99, 'stock' => []];
$err = '';

function slugify(string $s): string { $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s; $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s)); return trim($s, '-') ?: 'piece'; }

if (post()) {
    check_csrf();
    if (isset($_POST['delete']) && $id) {
        if ((int)val('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id]) > 0) { q('UPDATE products SET active = 0 WHERE id = ?', [$id]); flash('Pièce retirée de la boutique (elle reste dans l’historique des commandes).'); }
        else { q('DELETE FROM stock WHERE product_id = ?', [$id]); q('DELETE FROM products WHERE id = ?', [$id]); flash('Pièce supprimée.'); }
        redirect('products.php');
    }
    $d = [
        'name_fr' => mb_substr(trim($_POST['name_fr'] ?? ''), 0, 160), 'name_ar' => mb_substr(trim($_POST['name_ar'] ?? ''), 0, 160),
        'line' => isset(LINES[$_POST['line'] ?? '']) ? $_POST['line'] : 'ess', 'price' => max(0, (float)str_replace(',', '.', $_POST['price'] ?? '0')),
        'desc_fr' => trim($_POST['desc_fr'] ?? ''), 'desc_ar' => trim($_POST['desc_ar'] ?? ''), 'mat_fr' => trim($_POST['mat_fr'] ?? ''), 'mat_ar' => trim($_POST['mat_ar'] ?? ''),
        'colors' => json_encode(array_values(array_intersect(array_keys(PALETTE), (array)($_POST['colors'] ?? [])))),
        'active' => isset($_POST['active']) ? 1 : 0, 'sort' => (int)($_POST['sort'] ?? 0),
    ];
    $noPrice = $d['active'] && $d['price'] <= 0; if ($noPrice) $d['active'] = 0; // jamais en vente à 0 DT
    // images : ordre gardé, suppression, téléversement
    $imgs = array_values(array_filter((array)($_POST['keep'] ?? []), fn($x) => in_array($x, $p['images'], true)));
    $main = $_POST['main'] ?? ''; if ($main && in_array($main, $imgs, true)) { $imgs = array_values(array_diff($imgs, [$main])); array_unshift($imgs, $main); }
    if (!empty($_FILES['up']['name'][0])) {
        $fi = new finfo(FILEINFO_MIME_TYPE);
        foreach ($_FILES['up']['tmp_name'] as $i => $tmp) {
            if ($_FILES['up']['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) continue;
            if ($_FILES['up']['size'][$i] > 8 * 1024 * 1024) { $err = 'Image trop lourde (8 Mo maximum).'; continue; }
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$fi->file($tmp)] ?? null;
            if (!$ext || !@getimagesize($tmp)) { $err = 'Format accepté : JPEG, PNG ou WebP.'; continue; }
            $name = 'uploads/products/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($tmp, ROOT . '/' . $name)) { @chmod(ROOT . '/' . $name, 0644); $imgs[] = $name; }
        }
    }
    foreach (array_diff($p['images'], $imgs) as $gone) if (str_starts_with($gone, 'uploads/products/')) @unlink(ROOT . '/' . $gone);
    $d['images'] = json_encode($imgs);
    if (mb_strlen($d['name_fr']) < 2) $err = 'Le nom en français est obligatoire.';
    if (!$err) {
        if ($id) {
            q('UPDATE products SET name_fr=?, name_ar=?, line=?, price=?, desc_fr=?, desc_ar=?, mat_fr=?, mat_ar=?, colors=?, active=?, sort=?, images=? WHERE id=?',
              [$d['name_fr'], $d['name_ar'], $d['line'], $d['price'], $d['desc_fr'], $d['desc_ar'], $d['mat_fr'], $d['mat_ar'], $d['colors'], $d['active'], $d['sort'], $d['images'], $id]);
        } else {
            $slug = slugify($d['name_fr']); $base = $slug; $k = 2; while (one('SELECT id FROM products WHERE slug = ?', [$slug])) $slug = $base . '-' . $k++;
            q('INSERT INTO products (slug, name_fr, name_ar, line, price, desc_fr, desc_ar, mat_fr, mat_ar, colors, active, sort, images, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
              [$slug, $d['name_fr'], $d['name_ar'], $d['line'], $d['price'], $d['desc_fr'], $d['desc_ar'], $d['mat_fr'], $d['mat_ar'], $d['colors'], $d['active'], $d['sort'], $d['images'], now()]);
            $id = (int)db()->lastInsertId();
        }
        foreach (SIZES as $s) {
            $qv = max(0, (int)($_POST['stock'][$s] ?? 0));
            if (one('SELECT qty FROM stock WHERE product_id = ? AND size = ?', [$id, $s])) q('UPDATE stock SET qty = ? WHERE product_id = ? AND size = ?', [$qv, $id, $s]);
            else q('INSERT INTO stock (product_id, size, qty) VALUES (?,?,?)', [$id, $s, $qv]);
        }
        flash($noPrice ? 'Pièce enregistrée, mais masquée : indiquez un prix pour la montrer sur la boutique.' : 'Pièce enregistrée.'); redirect('product.php?id=' . $id);
    }
    $p = array_merge($p, $d, ['colors' => json_decode($d['colors'], true), 'images' => $imgs]);
}
layout_top($id ? $p['name_fr'] : 'Nouvelle pièce', 'products');
?>
<?php if ($err): ?><div class="flash" style="background:#f8e6e0;border-color:var(--bad)"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="g2">
<div class="card"><h2>Fiche</h2><div class="form-grid">
  <div><label class="f">Nom (français)</label><input name="name_fr" value="<?= e($p['name_fr']) ?>" required></div>
  <div><label class="f">الاسم (arabe)</label><input class="ar" name="name_ar" value="<?= e($p['name_ar']) ?>"></div>
  <div><label class="f">Ligne</label><select name="line"><?php foreach (LINES as $k => [$l]): ?><option value="<?= $k ?>" <?= $p['line'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div><label class="f">Prix (DT)</label><input name="price" value="<?= e(rtrim(rtrim(number_format((float)$p['price'], 3, '.', ''), '0'), '.')) ?>" inputmode="decimal"></div>
  <div class="full"><label class="f">Description (français)</label><textarea name="desc_fr" rows="3"><?= e($p['desc_fr']) ?></textarea></div>
  <div class="full"><label class="f">الوصف (arabe)</label><textarea class="ar" name="desc_ar" rows="3"><?= e($p['desc_ar']) ?></textarea></div>
  <div><label class="f">Matières & entretien (FR)</label><textarea name="mat_fr" rows="2"><?= e($p['mat_fr']) ?></textarea></div>
  <div><label class="f">الخامات (AR)</label><textarea class="ar" name="mat_ar" rows="2"><?= e($p['mat_ar']) ?></textarea></div>
  <div class="full"><label class="f">Couleurs proposées</label><div class="swatches"><?php foreach (PALETTE as $k => [$hex, $l]): ?><label><input type="checkbox" name="colors[]" value="<?= $k ?>" <?= in_array($k, $p['colors'], true) ? 'checked' : '' ?>><i style="background:<?= $hex ?>"></i><?= e($l) ?></label><?php endforeach; ?></div></div>
</div></div>
<div>
  <div class="card"><h2>Stock par taille</h2><div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px">
    <?php foreach (SIZES as $s): ?><label style="text-align:center;font-size:13px">T<?= $s ?><input class="stockin" data-low="<?= (int)setting('low_stock', '2') ?>" style="width:100%" type="number" min="0" name="stock[<?= $s ?>]" value="<?= (int)($p['stock'][$s] ?? 0) ?>"></label><?php endforeach; ?></div></div>
  <div class="card mt"><h2>Photos</h2><div class="imgs">
    <?php foreach ($p['images'] as $i => $im): ?><figure><img src="../<?= e($im) ?>" alt=""><label><input type="checkbox" name="keep[]" value="<?= e($im) ?>" checked> garder</label><label><input type="radio" name="main" value="<?= e($im) ?>" <?= $i === 0 ? 'checked' : '' ?>> principale</label></figure><?php endforeach; ?>
    </div><label class="f" style="margin-top:14px">Ajouter des photos (JPEG, PNG, WebP — format portrait conseillé)</label><input type="file" name="up[]" multiple accept="image/jpeg,image/png,image/webp"></div>
  <div class="card mt"><h2>Publication</h2><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="active" <?= $p['active'] ? 'checked' : '' ?> style="width:20px;height:20px"> Visible sur la boutique</label>
    <label class="f" style="margin-top:12px">Ordre d’affichage</label><input type="number" name="sort" value="<?= (int)$p['sort'] ?>" style="width:100px">
    <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap"><button class="btn">Enregistrer</button><a class="btn ghost" href="products.php">Retour</a>
    <?php if ($id): ?><a class="btn ghost" href="../#p=<?= e($p['slug']) ?>" target="_blank">Voir sur le site ↗</a><?php endif; ?></div></div>
</div></div></form>
<?php if ($id): ?><form method="post" data-confirm="Supprimer cette pièce ?" style="margin-top:18px"><?= csrf_field() ?><button class="btn danger sm" name="delete" value="1">Supprimer la pièce</button></form><?php endif; ?>
<?php layout_bottom();
