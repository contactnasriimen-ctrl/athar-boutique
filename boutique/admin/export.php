<?php
require __DIR__ . '/../inc/admin.php';
require_admin();
$t = $_GET['t'] ?? 'orders'; $d = date('Y-m-d');
$st = fn($s) => ORDER_STATUS[$s][0] ?? $s;
switch ($t) {
    case 'orders':
        $w = ['1=1']; $p = [];
        if (isset(ORDER_STATUS[$_GET['status'] ?? ''])) { $w[] = 'status = ?'; $p[] = $_GET['status']; }
        if (!empty($_GET['from'])) { $w[] = 'created_at >= ?'; $p[] = $_GET['from'] . ' 00:00:00'; }
        if (!empty($_GET['to'])) { $w[] = 'created_at <= ?'; $p[] = $_GET['to'] . ' 23:59:59'; }
        $rows = array_map(fn($o) => [$o['ref'], fdate($o['created_at']), $st($o['status']), $o['name'], $o['phone'], $o['email'], $o['gouvernorat'], $o['city'], $o['address'], $o['note'],
            number_format((float)$o['subtotal'], 3, ',', ''), number_format((float)$o['shipping'], 3, ',', ''), number_format((float)$o['total'], 3, ',', ''), 'À la livraison', $o['admin_note']],
            all('SELECT * FROM orders WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC', $p));
        csv_download("athar-commandes-$d.csv", ['Référence', 'Date', 'Statut', 'Cliente', 'Téléphone', 'E-mail', 'Gouvernorat', 'Ville', 'Adresse', 'Remarque', 'Sous-total', 'Livraison', 'Total', 'Paiement', 'Note interne'], $rows);
    case 'items':
        $rows = array_map(fn($r) => [$r['ref'], fdate($r['created_at'], false), $st($r['status']), $r['name'], $r['size'], PALETTE[$r['color']][1] ?? $r['color'], $r['qty'], number_format((float)$r['unit_price'], 3, ',', ''), number_format($r['qty'] * $r['unit_price'], 3, ',', '')],
            all('SELECT o.ref, o.created_at, o.status, i.* FROM order_items i JOIN orders o ON o.id = i.order_id ORDER BY o.id DESC'));
        csv_download("athar-ventes-detail-$d.csv", ['Commande', 'Date', 'Statut', 'Pièce', 'Taille', 'Couleur', 'Quantité', 'Prix unitaire', 'Total'], $rows);
    case 'customers':
        $rows = array_map(fn($c) => [$c['name'], $c['phone'], $c['email'], $c['gouvernorat'], $c['city'], $c['address'], $c['n'], number_format((float)$c['spent'], 3, ',', ''), fdate($c['last_order'], false), fdate($c['created_at'], false)],
            all("SELECT c.*, COUNT(o.id) n, COALESCE(SUM(CASE WHEN o.status <> 'annulee' THEN o.total ELSE 0 END),0) spent, MAX(o.created_at) last_order FROM customers c LEFT JOIN orders o ON o.customer_id = c.id GROUP BY c.id, c.phone, c.name, c.email, c.city, c.gouvernorat, c.address, c.created_at, c.note ORDER BY c.name"));
        csv_download("athar-clientes-$d.csv", ['Nom', 'Téléphone', 'E-mail', 'Gouvernorat', 'Ville', 'Adresse', 'Commandes', 'Total dépensé', 'Dernière commande', 'Cliente depuis'], $rows);
    case 'stock':
        $rows = []; foreach (products(false) as $p) { $r = [$p['name_fr'], LINES[$p['line']][0] ?? '', number_format($p['price'], 3, ',', ''), $p['active'] ? 'Oui' : 'Non']; foreach (SIZES as $s) $r[] = $p['stock'][$s] ?? 0; $r[] = array_sum($p['stock']); $rows[] = $r; }
        csv_download("athar-stock-$d.csv", array_merge(['Pièce', 'Ligne', 'Prix', 'En ligne'], array_map(fn($s) => "T$s", SIZES), ['Total']), $rows);
    case 'rdv':
        $rows = array_map(fn($a) => [fdate($a['date'], false), $a['time'], $a['name'], $a['phone'], $a['name_fr'], $a['size'], RDV_STATUS[$a['status']][0] ?? $a['status'], $a['note']],
            all('SELECT a.*, p.name_fr FROM appointments a LEFT JOIN products p ON p.id = a.product_id ORDER BY a.date DESC'));
        csv_download("athar-essayages-$d.csv", ['Date', 'Heure', 'Cliente', 'Téléphone', 'Pièce', 'Taille', 'Statut', 'Note'], $rows);
    case 'subs':
        $rows = array_map(fn($s) => [$s['contact'], $s['kind'] === 'email' ? 'E-mail' : 'Téléphone', $s['lang'] === 'ar' ? 'Arabe' : 'Français', fdate($s['created_at'])], all('SELECT * FROM subscribers ORDER BY id DESC'));
        csv_download("athar-abonnees-$d.csv", ['Contact', 'Type', 'Langue', 'Inscrite le'], $rows);
}
http_response_code(404); echo 'Export inconnu';
