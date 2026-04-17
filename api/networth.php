<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

try {
    if ($action === 'create_asset') {
        if (empty($input['name'])) throw new Exception('Asset name required.');
        $stmt = $db->prepare("INSERT INTO assets (user_id,name,type,value,date,notes) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$userId, trim($input['name']), $input['type']??'other', (float)($input['value']??0), $input['date']??date('Y-m-d'), trim($input['notes']??'')]);
        json_response(true,'Asset added.',['id'=>$db->lastInsertId()]);

    } elseif ($action === 'create_liability') {
        if (empty($input['name'])) throw new Exception('Name required.');
        $stmt = $db->prepare("INSERT INTO liabilities (user_id,name,type,amount,interest_rate,monthly_payment,lender,due_date,notes) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId, trim($input['name']), $input['type']??'other', (float)($input['amount']??0), (float)($input['interest_rate']??0), (float)($input['monthly_payment']??0), trim($input['lender']??''), !empty($input['due_date'])?$input['due_date']:null, trim($input['notes']??'')]);
        json_response(true,'Liability added.',['id'=>$db->lastInsertId()]);

    } elseif ($action === 'delete_asset') {
        $db->prepare("DELETE FROM assets WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');

    } elseif ($action === 'delete_liability') {
        $db->prepare("DELETE FROM liabilities WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');

    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
