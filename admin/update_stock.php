<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION["admin"])) { echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

require 'config.php';

$id    = (int)($_POST['product_id'] ?? 0);
$stock = (int)($_POST['stock'] ?? -1);

if ($id <= 0 || $stock < 0) {
  echo json_encode(['success'=>false,'message'=>'Invalid input']); exit;
}

$stmt = $conn->prepare("UPDATE products SET stock=? WHERE product_id=?");
$stmt->bind_param("ii", $stock, $id);
$stmt->execute();

echo json_encode(['success'=>true]);
