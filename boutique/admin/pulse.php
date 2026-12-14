<?php
/* Interrogé toutes les 20 s par le tableau de bord ouvert : y a-t-il une nouvelle commande ? */
require __DIR__ . '/../inc/admin.php';
if (!admin() || ($_SESSION['admin_exp'] ?? 0) < time()) json_out(['ok' => false], 401);
session_write_close();
$o = one('SELECT id, ref, name, city, total FROM orders ORDER BY id DESC LIMIT 1');
json_out(['ok' => true, 'last' => (int)($o['id'] ?? 0), 'ref' => $o['ref'] ?? '', 'name' => $o['name'] ?? '', 'city' => $o['city'] ?? '', 'total' => $o ? money0($o['total']) : '',
    'new' => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'nouvelle'"), 'rdv' => (int)val("SELECT COUNT(*) FROM appointments WHERE status = 'demande'")]);
