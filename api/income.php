<?php
// income.php API
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

try {
    if ($action === 'create') {
        $amount = (float)($input['amount'] ?? 0);
        if ($amount <= 0) throw new Exception('Amount must be > 0.');
        $stmt = $db->prepare("INSERT INTO income (user_id,account_id,category_id,amount,source,description,date,payment_method,is_recurring,recurring_type,recurring_end_date,tags) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $userId,
            !empty($input['account_id'])?$input['account_id']:null,
            !empty($input['category_id'])?$input['category_id']:null,
            $amount, trim($input['source']??''),
            trim($input['description']??''),
            $input['date']??date('Y-m-d'),
            $input['payment_method']??null,
            isset($input['is_recurring'])?1:0,
            $input['recurring_type']??null,
            !empty($input['recurring_end_date'])?$input['recurring_end_date']:null,
            $input['tags']??''
        ]);
        // Add to account balance
        if (!empty($input['account_id'])) {
            $db->prepare("UPDATE accounts SET balance=balance+? WHERE id=? AND user_id=?")->execute([$amount,$input['account_id'],$userId]);
        }
        json_response(true, 'Income added.', ['id'=>$db->lastInsertId()]);
    } elseif ($action === 'update') {
        $id=(int)($input['id']??0);
        $old=$db->prepare("SELECT amount,account_id FROM income WHERE id=? AND user_id=?");
        $old->execute([$id,$userId]);
        $oldData=$old->fetch();
        $amount=(float)($input['amount']??0);
        $db->prepare("UPDATE income SET account_id=?,category_id=?,amount=?,source=?,description=?,date=?,payment_method=? WHERE id=? AND user_id=?")->execute([
            !empty($input['account_id'])?$input['account_id']:null,
            !empty($input['category_id'])?$input['category_id']:null,
            $amount,trim($input['source']??''),trim($input['description']??''),
            $input['date']??date('Y-m-d'),$input['payment_method']??null,$id,$userId
        ]);
        if ($oldData['account_id']) $db->prepare("UPDATE accounts SET balance=balance-? WHERE id=? AND user_id=?")->execute([$oldData['amount'],$oldData['account_id'],$userId]);
        if (!empty($input['account_id'])) $db->prepare("UPDATE accounts SET balance=balance+? WHERE id=? AND user_id=?")->execute([$amount,$input['account_id'],$userId]);
        json_response(true,'Income updated.');
    } elseif ($action === 'delete') {
        $id=(int)($input['id']??0);
        $old=$db->prepare("SELECT amount,account_id FROM income WHERE id=? AND user_id=?");
        $old->execute([$id,$userId]);
        $oldData=$old->fetch();
        $db->prepare("DELETE FROM income WHERE id=? AND user_id=?")->execute([$id,$userId]);
        if ($oldData&&$oldData['account_id']) $db->prepare("UPDATE accounts SET balance=balance-? WHERE id=? AND user_id=?")->execute([$oldData['amount'],$oldData['account_id'],$userId]);
        json_response(true,'Deleted.');
    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
