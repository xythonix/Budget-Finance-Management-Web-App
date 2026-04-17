<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? (json_decode(file_get_contents('php://input'),true)['action'] ?? '');
$input = json_decode(file_get_contents('php://input'),true) ?? [];

if ($action === 'subcats') {
    $catId = (int)($_GET['cat_id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM expense_subcategories WHERE category_id=? AND (user_id=? OR user_id IS NULL)");
    $stmt->execute([$catId,$userId]);
    echo json_encode(['subcats'=>$stmt->fetchAll()]);
} elseif ($action === 'create') {
    if (empty($input['name'])) { echo json_encode(['success'=>false,'message'=>'Name required.']); exit; }
    $stmt = $db->prepare("INSERT INTO expense_categories (user_id,name,color,icon) VALUES (?,?,?,?)");
    $stmt->execute([$userId,trim($input['name']),$input['color']??'#6b7280',$input['icon']??'more-horizontal']);
    echo json_encode(['success'=>true,'id'=>$db->lastInsertId(),'message'=>'Category created.']);
} elseif ($action === 'create_sub') {
    if (empty($input['name'])||empty($input['category_id'])) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); exit; }
    $stmt = $db->prepare("INSERT INTO expense_subcategories (category_id,user_id,name) VALUES (?,?,?)");
    $stmt->execute([$input['category_id'],$userId,trim($input['name'])]);
    echo json_encode(['success'=>true,'id'=>$db->lastInsertId()]);
}
