<?php
// Brings an existing database up to date with database/schema.sql. Safe to run more than once; it never deletes data.
//   php bin/update-db.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/spec_templates.php';
require_once __DIR__ . '/../app/core/category_sync.php';
$pdo = db();
if (!$pdo) { fwrite(STDERR, "Cannot connect to the database. Check that MySQL is running, and DB_USER and DB_PASS in .env.\n"); exit(1); }
try {
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_login_attempts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, email VARCHAR(190) NOT NULL,
        attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (ip, attempted_at), INDEX (email, attempted_at))');
    echo "Admin login table: ready\n";
    if (spec_value_max($pdo) < 3000) { $pdo->exec('ALTER TABLE product_specifications MODIFY spec_value VARCHAR(3000) NOT NULL'); echo "Specification length: raised to 3000 characters\n"; }
    else echo "Specification length: already up to date\n";
    $added = $pdo->exec((string)file_get_contents(__DIR__ . '/../database/brands.sql'));
    echo "Brands: $added added, " . $pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn() . " in total\n";
    $added = sync_categories($pdo);
    echo "Categories: $added added, " . $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() . " in total\n";
} catch (PDOException $e) { fwrite(STDERR, 'Update failed: ' . $e->getMessage() . "\n"); exit(1); }
echo "Done.\n";
