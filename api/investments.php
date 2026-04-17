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
        $stmt = $db->prepare("INSERT INTO investments (user_id,name,type,symbol,quantity,buy_price,current_price,buy_date,notes) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId,trim($input['name']),$input['type']??'stock',strtoupper(trim($input['symbol']??'')),(float)($input['quantity']??0),(float)($input['buy_price']??0),!empty($input['current_price'])?(float)$input['current_price']:null,!empty($input['buy_date'])?$input['buy_date']:date('Y-m-d'),trim($input['notes']??'')]);
        json_response(true,'Investment added.',['id'=>$db->lastInsertId()]);
    } elseif ($action === 'update_price') {
        $db->prepare("UPDATE investments SET current_price=? WHERE id=? AND user_id=?")->execute([(float)$input['current_price'],(int)$input['id'],$userId]);
        json_response(true,'Price updated.');
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM investments WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');
    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
