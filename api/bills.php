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
        if (empty($input['name'])) throw new Exception('Bill name required.');
        $stmt = $db->prepare("INSERT INTO bills (user_id,account_id,name,amount,category,due_date,billing_cycle,payment_method,reminder_days,notes) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId, !empty($input['account_id'])?$input['account_id']:null, trim($input['name']), (float)($input['amount']??0), trim($input['category']??''), $input['due_date']??date('Y-m-d'), $input['billing_cycle']??'monthly', $input['payment_method']??null, (int)($input['reminder_days']??3), trim($input['notes']??'')]);
        json_response(true,'Bill added.',['id'=>$db->lastInsertId()]);

    } elseif ($action === 'update') {
        $id = (int)($input['id']??0);
        $stmt = $db->prepare("UPDATE bills SET name=?,amount=?,category=?,due_date=?,billing_cycle=?,payment_method=?,reminder_days=?,notes=?,account_id=? WHERE id=? AND user_id=?");
        $stmt->execute([trim($input['name']), (float)($input['amount']??0), trim($input['category']??''), $input['due_date']??date('Y-m-d'), $input['billing_cycle']??'monthly', $input['payment_method']??null, (int)($input['reminder_days']??3), trim($input['notes']??''), !empty($input['account_id'])?$input['account_id']:null, $id, $userId]);
        json_response(true,'Bill updated.');

    } elseif ($action === 'mark_paid') {
        $id = (int)($input['id']??0);
        $db->prepare("UPDATE bills SET status='paid' WHERE id=? AND user_id=?")->execute([$id, $userId]);
        // Get bill info and create next cycle
        $bill = $db->prepare("SELECT * FROM bills WHERE id=? AND user_id=?");
        $bill->execute([$id, $userId]);
        $b = $bill->fetch();
        if ($b) {
            $cycleMap = ['weekly'=>'+1 week','monthly'=>'+1 month','quarterly'=>'+3 months','yearly'=>'+1 year'];
            $nextDate = date('Y-m-d', strtotime($b['due_date'] . ' ' . ($cycleMap[$b['billing_cycle']]??'+1 month')));
            $db->prepare("INSERT INTO bills (user_id,account_id,name,amount,category,due_date,billing_cycle,payment_method,reminder_days,notes,status) VALUES (?,?,?,?,?,?,?,?,?,?,'pending')")
               ->execute([$userId,$b['account_id'],$b['name'],$b['amount'],$b['category'],$nextDate,$b['billing_cycle'],$b['payment_method'],$b['reminder_days'],$b['notes']]);
        }
        json_response(true,'Marked as paid. Next cycle created.');

    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM bills WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');

    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
