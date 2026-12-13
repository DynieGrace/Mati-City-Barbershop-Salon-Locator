<?php
declare(strict_types=1);

/**
 * Database setup utility.
 *
 *   php bin/setup.php           Create the database if missing (keeps data)
 *   php bin/setup.php --fresh   Delete and rebuild with demo data
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$fresh = in_array('--fresh', $argv, true);
$dbPath = config('db_path');

if ($fresh && is_file($dbPath)) {
    @unlink($dbPath);
    foreach (glob($dbPath . '-*') ?: [] as $sidecar) {
        @unlink($sidecar);
    }
    echo "Removed existing database.\n";
}

$pdo = db();
$counts = [
    'users'      => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'owners'     => (int) $pdo->query('SELECT COUNT(*) FROM shop_owners')->fetchColumn(),
    'shops'      => (int) $pdo->query('SELECT COUNT(*) FROM shops')->fetchColumn(),
    'services'   => (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn(),
    'reviews'    => (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
];

$uploads = config('upload_dir');
if (!is_dir($uploads)) {
    @mkdir($uploads, 0775, true);
}

echo "\nMati City Barbershop & Salon Locator database is ready.\n";
echo "-----------------------------------------\n";
foreach ($counts as $label => $count) {
    echo str_pad(ucfirst($label), 12) . $count . "\n";
}
echo "-----------------------------------------\n";
echo "Database: " . $dbPath . "\n\n";
echo "Demo accounts\n";
echo "  Admin     admin@matilocator.test     / Admin@123\n";
echo "  Owner     owner@matilocator.test     / Owner@123\n";
echo "  Owner     liza@matilocator.test      / Owner@123\n";
echo "  Customer  customer@matilocator.test  / Customer@123\n";
echo "  Pending   pending@matilocator.test   / Owner@123\n\n";
echo "Run the app:  php -S 127.0.0.1:8000 -t public public/router.php\n";
