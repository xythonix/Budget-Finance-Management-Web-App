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
        if (empty($input['name'])) throw new Exception('Name required.');
        $stmt = $db->prepare("INSERT INTO budgets (user_id,category_id,name,amount,period_type,start_date,end_date,alert_at) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId,!empty($input['category_id'])?$input['category_id']:null,trim($input['name']),(float)($input['amount']??0),$input['period_type']??'monthly',$input['start_date']??date('Y-m-01'),$input['end_date']??date('Y-m-t'),(int)($input['alert_at']??80)]);
        json_response(true,'Budget created.',['id'=>$db->lastInsertId()]);
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM budgets WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');
    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
