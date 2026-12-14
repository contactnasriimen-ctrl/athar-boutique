<?php
/* Création des tables (MySQL ou SQLite) et données de départ */

function create_schema(PDO $pdo, string $driver): void {
    $my = $driver !== 'sqlite';
    $pk = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $my ? 'INT UNSIGNED' : 'INTEGER';
    $txt = $my ? 'TEXT' : 'TEXT';
    $end = $my ? ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ')';
    $sql = [
        "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v $txt $end",
        "CREATE TABLE IF NOT EXISTS admins (id $pk, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(120), pass_hash VARCHAR(255) NOT NULL, last_login DATETIME NULL $end",
        "CREATE TABLE IF NOT EXISTS products (id $pk, slug VARCHAR(120) NOT NULL UNIQUE, line VARCHAR(8) NOT NULL DEFAULT 'ess',
            name_fr VARCHAR(160) NOT NULL, name_ar VARCHAR(160) NOT NULL DEFAULT '', desc_fr $txt, desc_ar $txt, mat_fr $txt, mat_ar $txt,
            price DECIMAL(10,3) NOT NULL DEFAULT 0, colors $txt, images $txt, active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL $end",
        "CREATE TABLE IF NOT EXISTS stock (product_id $fk NOT NULL, size VARCHAR(8) NOT NULL, qty INT NOT NULL DEFAULT 0, PRIMARY KEY (product_id, size) $end",
        "CREATE TABLE IF NOT EXISTS customers (id $pk, phone VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, email VARCHAR(190) NULL,
            city VARCHAR(120) NULL, gouvernorat VARCHAR(60) NULL, address $txt, created_at DATETIME NOT NULL, note $txt $end",
        "CREATE TABLE IF NOT EXISTS orders (id $pk, ref VARCHAR(24) NULL UNIQUE, customer_id $fk NULL, status VARCHAR(16) NOT NULL DEFAULT 'nouvelle',
            name VARCHAR(160) NOT NULL, phone VARCHAR(20) NOT NULL, email VARCHAR(190) NULL, gouvernorat VARCHAR(60) NULL, city VARCHAR(120) NULL, address $txt,
            note $txt, admin_note $txt, subtotal DECIMAL(10,3) NOT NULL DEFAULT 0, shipping DECIMAL(10,3) NOT NULL DEFAULT 0, total DECIMAL(10,3) NOT NULL DEFAULT 0,
            payment VARCHAR(16) NOT NULL DEFAULT 'cod', lang VARCHAR(2) NOT NULL DEFAULT 'fr', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL $end",
        "CREATE TABLE IF NOT EXISTS order_items (id $pk, order_id $fk NOT NULL, product_id $fk NULL, name VARCHAR(160) NOT NULL, size VARCHAR(8) NOT NULL,
            color VARCHAR(40) NULL, qty INT NOT NULL, unit_price DECIMAL(10,3) NOT NULL $end",
        "CREATE TABLE IF NOT EXISTS order_log (id $pk, order_id $fk NOT NULL, at DATETIME NOT NULL, status VARCHAR(16) NOT NULL, by_admin VARCHAR(190) NULL $end",
        "CREATE TABLE IF NOT EXISTS appointments (id $pk, name VARCHAR(160) NOT NULL, phone VARCHAR(20) NOT NULL, date DATE NOT NULL, time VARCHAR(5) NULL,
            product_id $fk NULL, size VARCHAR(8) NULL, note $txt, status VARCHAR(16) NOT NULL DEFAULT 'demande', created_at DATETIME NOT NULL $end",
        "CREATE TABLE IF NOT EXISTS rate (ip VARCHAR(45) NOT NULL, action VARCHAR(16) NOT NULL, at DATETIME NOT NULL $end",
        "CREATE TABLE IF NOT EXISTS subscribers (id $pk, contact VARCHAR(190) NOT NULL UNIQUE, kind VARCHAR(8) NOT NULL, lang VARCHAR(2) NOT NULL DEFAULT 'fr', created_at DATETIME NOT NULL $end",
    ];
    foreach ($sql as $s) $pdo->exec($s);
    $idx = ['CREATE INDEX idx_orders_status ON orders (status)', 'CREATE INDEX idx_orders_created ON orders (created_at)', 'CREATE INDEX idx_items_order ON order_items (order_id)',
            'CREATE INDEX idx_appt_date ON appointments (date)', 'CREATE INDEX idx_rate ON rate (ip, action, at)'];
    foreach ($idx as $s) { try { $pdo->exec($s); } catch (Throwable $e) { /* index déjà présent */ } }
}

function seed_data(PDO $pdo): void {
    // Catalogue livré vide : les pièces s'ajoutent depuis le tableau de bord (Produits & stock).
    $defaults = ['whatsapp' => '21600000000', 'shipping_fee' => '8', 'free_shipping_from' => '400', 'low_stock' => '2', 'notify_email' => '',
                 'instagram' => 'https://www.instagram.com/athar.tunis/', 'shop_open' => '1'];
    $si = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach ($defaults as $k => $v) { try { $si->execute([$k, $v]); } catch (Throwable $e) {} }
}
