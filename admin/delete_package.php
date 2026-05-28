<?php
require_once __DIR__ . '/../includes/header.php';  
requireAdmin();

if (!isset($_GET['id'])) die("No package ID.");

$stmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
$stmt->execute([$_GET['id']]);

redirect(SITE_URL . '/admin/packages.php');