<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

try {
    if ($action === 'create') {
        if (empty($input['name'])) throw new Exception('Account name required.');
        $balance = (float)($input['initial_balance'] ?? 0);
        $stmt = $db->prepare("INSERT INTO accounts (user_id,name,type,balance,initial_balance,color,notes) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$userId, trim($input['name']), $input['type']??'cash', $balance, $balance, $input['color']??'#059669', trim($input['notes']??'')]);
        json_response(true, 'Account created.', ['id'=>$db->lastInsertId()]);

    } elseif ($action === 'update') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $db->prepare("UPDATE accounts SET name=?,type=?,color=?,notes=? WHERE id=? AND user_id=?");
        $stmt->execute([trim($input['name']), $input['type']??'cash', $input['color']??'#059669', trim($input['notes']??''), $id, $userId]);
        json_response(true, 'Account updated.');

    } elseif ($action === 'delete') {
        $id = (int)($input['id'] ?? 0);
        $db->prepare("UPDATE accounts SET is_active=0 WHERE id=? AND user_id=?")->execute([$id, $userId]);
        json_response(true, 'Account deleted.');

    } elseif ($action === 'transfer') {
        $from = (int)($input['from_account_id'] ?? 0);
        $to = (int)($input['to_account_id'] ?? 0);
        $amount = (float)($input['amount'] ?? 0);
        if (!$from || !$to || $amount <= 0) throw new Exception('Invalid transfer data.');
        if ($from === $to) throw new Exception('Cannot transfer to the same account.');

        // Check from-account has enough
        $check = $db->prepare("SELECT balance FROM accounts WHERE id=? AND user_id=?");
        $check->execute([$from, $userId]);
        $fromAcc = $check->fetch();
        if (!$fromAcc) throw new Exception('Source account not found.');

        $db->beginTransaction();
        $db->prepare("UPDATE accounts SET balance=balance-? WHERE id=? AND user_id=?")->execute([$amount, $from, $userId]);
        $db->prepare("UPDATE accounts SET balance=balance+? WHERE id=? AND user_id=?")->execute([$amount, $to, $userId]);
        $db->prepare("INSERT INTO transfers (user_id,from_account_id,to_account_id,amount,date,notes) VALUES (?,?,?,?,?,?)")
           ->execute([$userId, $from, $to, $amount, $input['date']??date('Y-m-d'), trim($input['notes']??'')]);
        $db->commit();
        json_response(true, 'Transfer completed.');

    } else {
        throw new Exception('Invalid action.');
    }
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    json_response(false, $e->getMessage());
}
