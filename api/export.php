<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$db = getDB();
$userId = $_SESSION['user_id'];
$type = $_GET['type'] ?? 'expenses';
$month = $_GET['month'] ?? date('Y-m');

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '_' . $month . '.csv"');

$out = fopen('php://output', 'w');

if ($type === 'expenses') {
    fputcsv($out, ['Date','Description','Category','Subcategory','Amount','Payment Method','Merchant','Location','Tags','Notes']);
    $stmt = $db->prepare("
        SELECT e.date, e.description, ec.name as cat, es.name as subcat, e.amount,
               e.payment_method, e.merchant, e.location, e.tags, e.notes
        FROM expenses e
        LEFT JOIN expense_categories ec ON e.category_id=ec.id
        LEFT JOIN expense_subcategories es ON e.subcategory_id=es.id
        WHERE e.user_id=? AND DATE_FORMAT(e.date,'%Y-%m')=?
        ORDER BY e.date DESC
    ");
    $stmt->execute([$userId, $month]);
    foreach ($stmt->fetchAll() as $row) fputcsv($out, $row);

} elseif ($type === 'income') {
    fputcsv($out, ['Date','Source','Category','Amount','Payment Method','Notes']);
    $stmt = $db->prepare("
        SELECT i.date, i.source, ic.name as cat, i.amount, i.payment_method, i.description
        FROM income i
        LEFT JOIN income_categories ic ON i.category_id=ic.id
        WHERE i.user_id=? AND DATE_FORMAT(i.date,'%Y-%m')=?
        ORDER BY i.date DESC
    ");
    $stmt->execute([$userId, $month]);
    foreach ($stmt->fetchAll() as $row) fputcsv($out, $row);

} elseif ($type === 'all') {
    fputcsv($out, ['Type','Date','Description/Source','Category','Amount','Account','Notes']);
    $stmt = $db->prepare("
        SELECT 'Expense' as type, e.date, e.description, ec.name as cat, e.amount, a.name as account, e.notes
        FROM expenses e LEFT JOIN expense_categories ec ON e.category_id=ec.id LEFT JOIN accounts a ON e.account_id=a.id
        WHERE e.user_id=?
        UNION ALL
        SELECT 'Income', i.date, i.source, ic.name, i.amount, a.name, i.description
        FROM income i LEFT JOIN income_categories ic ON i.category_id=ic.id LEFT JOIN accounts a ON i.account_id=a.id
        WHERE i.user_id=?
        ORDER BY date DESC
    ");
    $stmt->execute([$userId, $userId]);
    foreach ($stmt->fetchAll() as $row) fputcsv($out, $row);
}

fclose($out);
exit;
