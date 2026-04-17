<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

try {
    if ($action === 'reduce_debt') {
        $id = (int)($input['id'] ?? 0);
        $amount = (float)($input['payment_amount'] ?? 0);
        if ($amount <= 0) throw new Exception('Amount must be positive.');
        $stmt = $db->prepare("UPDATE liabilities SET amount=GREATEST(0, amount-?) WHERE id=? AND user_id=?");
        $stmt->execute([$amount, $id, $userId]);
        // Check if paid off
        $check = $db->prepare("SELECT amount, name FROM liabilities WHERE id=? AND user_id=?");
        $check->execute([$id, $userId]);
        $debt = $check->fetch();
        if ($debt && $debt['amount'] == 0) {
            createNotification($userId, '🎉 Debt Paid Off!', "Congratulations! You paid off: {$debt['name']}", 'saving', 'pages/debts.php');
        }
        json_response(true, 'Payment recorded.');
    } else {
        throw new Exception('Invalid action.');
    }
} catch(Exception $e) { json_response(false, $e->getMessage()); }
