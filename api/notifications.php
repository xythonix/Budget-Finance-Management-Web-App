<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? '';

if ($action === 'mark_all_read') {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$userId]);
    echo json_encode(['success'=>true]);
} elseif ($action === 'mark_read') {
    $id = (int)($input['id'] ?? 0);
    $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$id, $userId]);
    echo json_encode(['success'=>true]);
} elseif ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$userId]);
    echo json_encode(['success'=>true,'notifications'=>$stmt->fetchAll()]);
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid action']);
}
