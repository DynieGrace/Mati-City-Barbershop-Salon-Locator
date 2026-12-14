<?php
$pdo = new PDO('sqlite:D:\Barbershop Locator\database\database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$totalShops = $pdo->query("SELECT COUNT(*) FROM shops")->fetchColumn();
$approvedShops = $pdo->query("SELECT COUNT(*) FROM shops WHERE status='approved'")->fetchColumn();
$activeOwnersShops = $pdo->query("SELECT COUNT(*) FROM shops WHERE owner_id IN (SELECT id FROM users WHERE role='owner' AND status='active')")->fetchColumn();

echo "Total shops: $totalShops\n";
echo "Approved shops: $approvedShops\n";
echo "Shops with active owner: $activeOwnersShops\n";

// Count by status
$statuses = $pdo->query("SELECT status, COUNT(*) as cnt FROM shops GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
echo "\nShops by status:\n";
foreach ($statuses as $row) {
    echo "  {$row['status']}: {$row['cnt']}\n";
}

// Count public (approved + active owner)
$publicQuery = "SELECT COUNT(*) FROM shops WHERE status='approved' AND owner_id IN (SELECT id FROM users WHERE role='owner' AND status='active')";
$publicCount = $pdo->query($publicQuery)->fetchColumn();
echo "\nPublic shops (approved + active owner): $publicCount\n";