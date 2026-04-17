<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');

$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'create') {
        $amount = (float)($input['amount'] ?? 0);
        if ($amount <= 0) throw new Exception('Amount must be greater than 0.');
        
        $stmt = $db->prepare("INSERT INTO expenses (user_id, account_id, category_id, subcategory_id, amount, description, date, payment_method, merchant, location, tags, notes, is_recurring, recurring_type, recurring_end_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $userId,
            !empty($input['account_id']) ? $input['account_id'] : null,
            !empty($input['category_id']) ? $input['category_id'] : null,
            !empty($input['subcategory_id']) ? $input['subcategory_id'] : null,
            $amount,
            trim($input['description'] ?? ''),
            $input['date'] ?? date('Y-m-d'),
            $input['payment_method'] ?? null,
            trim($input['merchant'] ?? ''),
            trim($input['location'] ?? ''),
            trim($input['tags'] ?? ''),
            trim($input['notes'] ?? ''),
            isset($input['is_recurring']) ? 1 : 0,
            $input['recurring_type'] ?? null,
            !empty($input['recurring_end_date']) ? $input['recurring_end_date'] : null,
        ]);
        $expId = $db->lastInsertId();
        
        // Deduct from account balance
        if (!empty($input['account_id'])) {
            $db->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ? AND user_id = ?")->execute([$amount, $input['account_id'], $userId]);
        }
        
        json_response(true, 'Expense added successfully.', ['id' => $expId]);
        
    } elseif ($action === 'update') {
        $id = (int)($input['id'] ?? 0);
        if (!$id) throw new Exception('Invalid ID.');
        
        // Get old amount and account to reverse balance
        $old = $db->prepare("SELECT amount, account_id FROM expenses WHERE id=? AND user_id=?");
        $old->execute([$id, $userId]);
        $oldData = $old->fetch();
        if (!$oldData) throw new Exception('Expense not found.');
        
        $amount = (float)($input['amount'] ?? 0);
        $stmt = $db->prepare("UPDATE expenses SET account_id=?, category_id=?, subcategory_id=?, amount=?, description=?, date=?, payment_method=?, merchant=?, location=?, tags=?, notes=? WHERE id=? AND user_id=?");
        $stmt->execute([
            !empty($input['account_id']) ? $input['account_id'] : null,
            !empty($input['category_id']) ? $input['category_id'] : null,
            !empty($input['subcategory_id']) ? $input['subcategory_id'] : null,
            $amount,
            trim($input['description'] ?? ''),
            $input['date'] ?? date('Y-m-d'),
            $input['payment_method'] ?? null,
            trim($input['merchant'] ?? ''),
            trim($input['location'] ?? ''),
            trim($input['tags'] ?? ''),
            trim($input['notes'] ?? ''),
            $id, $userId
        ]);
        
        // Update account balance: restore old, deduct new
        if ($oldData['account_id']) {
            $db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?")->execute([$oldData['amount'], $oldData['account_id'], $userId]);
        }
        if (!empty($input['account_id'])) {
            $db->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ? AND user_id = ?")->execute([$amount, $input['account_id'], $userId]);
        }
        
        json_response(true, 'Expense updated.');
        
    } elseif ($action === 'delete') {
        $id = (int)($input['id'] ?? 0);
        $old = $db->prepare("SELECT amount, account_id FROM expenses WHERE id=? AND user_id=?");
        $old->execute([$id, $userId]);
        $oldData = $old->fetch();
        
        $db->prepare("DELETE FROM expenses WHERE id=? AND user_id=?")->execute([$id, $userId]);
        
        // Restore account balance
        if ($oldData && $oldData['account_id']) {
            $db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?")->execute([$oldData['amount'], $oldData['account_id'], $userId]);
        }
        
        json_response(true, 'Expense deleted.');
        
    } else {
        throw new Exception('Invalid action.');
    }
} catch (Exception $e) {
    json_response(false, $e->getMessage());
}
