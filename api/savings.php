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
        if (empty($input['name'])) throw new Exception('Goal name required.');
        $stmt = $db->prepare("INSERT INTO savings_goals (user_id,name,target_amount,saved_amount,deadline,color,notes) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$userId, trim($input['name']), (float)($input['target_amount']??0), (float)($input['saved_amount']??0), !empty($input['deadline'])?$input['deadline']:null, $input['color']??'#8b5cf6', trim($input['notes']??'')]);
        json_response(true,'Goal created.',['id'=>$db->lastInsertId()]);

    } elseif ($action === 'add_funds') {
        $id = (int)($input['id']??0);
        $amount = (float)($input['amount']??0);
        if ($amount <= 0) throw new Exception('Amount must be positive.');
        $stmt = $db->prepare("UPDATE savings_goals SET saved_amount=saved_amount+? WHERE id=? AND user_id=?");
        $stmt->execute([$amount, $id, $userId]);
        // Check if completed
        $goal = $db->prepare("SELECT * FROM savings_goals WHERE id=? AND user_id=?");
        $goal->execute([$id, $userId]);
        $g = $goal->fetch();
        if ($g && $g['saved_amount'] >= $g['target_amount']) {
            $db->prepare("UPDATE savings_goals SET is_completed=1 WHERE id=?")->execute([$id]);
            createNotification($userId, '🎉 Goal Achieved!', "You've reached your goal: {$g['name']}!", 'saving', 'pages/savings.php');
        }
        json_response(true,'Funds added.');

    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM savings_goals WHERE id=? AND user_id=?")->execute([(int)$input['id'],$userId]);
        json_response(true,'Deleted.');

    } else throw new Exception('Invalid action.');
} catch(Exception $e) { json_response(false,$e->getMessage()); }
