<?php
require_once __DIR__ . '/../includes/header.php';   
requireAdmin();

$id = $_GET['id'] ?? 0;
$package_id = $_GET['package_id'] ?? 0;

$stmt = $pdo->prepare("DELETE FROM itinerary_days WHERE id = ?");
$stmt->execute([$id]);

redirect(SITE_URL . "/admin/itinerary_form.php?package_id=$package_id");