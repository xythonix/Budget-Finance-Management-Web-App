<?php
// calendar.php API
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$date = $_GET['date'] ?? date('Y-m-d');

$expStmt = $db->prepare("SELECT e.*, ec.name as cat_name FROM expenses e LEFT JOIN expense_categories ec ON e.category_id=ec.id WHERE e.user_id=? AND e.date=?");
$expStmt->execute([$userId,$date]);
$expenses = $expStmt->fetchAll();

$incStmt = $db->prepare("SELECT i.*, ic.name as cat_name FROM income i LEFT JOIN income_categories ic ON i.category_id=ic.id WHERE i.user_id=? AND i.date=?");
$incStmt->execute([$userId,$date]);
$incomes = $incStmt->fetchAll();

$billStmt = $db->prepare("SELECT * FROM bills WHERE user_id=? AND due_date=?");
$billStmt->execute([$userId,$date]);
$bills = $billStmt->fetchAll();

$totals = [
    'income' => array_sum(array_column($incomes,'amount')),
    'expenses' => array_sum(array_column($expenses,'amount')),
];

echo json_encode(['expenses'=>$expenses,'income'=>$incomes,'bills'=>$bills,'totals'=>$totals]);
