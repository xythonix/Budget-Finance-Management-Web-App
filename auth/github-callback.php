<?php
require_once __DIR__ . '/../includes/auth.php';
$code = $_GET['code'] ?? '';
if (!$code) { header('Location: '.APP_URL.'/login.php?error=oauth_failed'); exit; }

try {
    $opts = ['http'=>['method'=>'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",'content'=>http_build_query(['client_id'=>GITHUB_CLIENT_ID,'client_secret'=>GITHUB_CLIENT_SECRET,'code'=>$code])]];
    $tokenData = json_decode(file_get_contents('https://github.com/login/oauth/access_token',false,stream_context_create($opts)),true);
    $token = $tokenData['access_token'] ?? null;
    if (!$token) throw new Exception('Failed to get GitHub token.');

    $ctx = ['http'=>['header'=>"Authorization: token $token\r\nUser-Agent: FinanceFlow\r\n"]];
    $ghUser = json_decode(file_get_contents('https://api.github.com/user',false,stream_context_create($ctx)),true);
    $emails = json_decode(file_get_contents('https://api.github.com/user/emails',false,stream_context_create($ctx)),true);
    $email = $ghUser['email'] ?? '';
    if (!$email && is_array($emails)) {
        foreach($emails as $e) { if ($e['primary'] && $e['verified']) { $email=$e['email']; break; } }
    }
    if (!$email) throw new Exception('No email from GitHub.');

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE github_id=? OR email=?");
    $stmt->execute([$ghUser['id'],$email]);
    $user = $stmt->fetch();
    if ($user) {
        if (!$user['github_id']) $db->prepare("UPDATE users SET github_id=? WHERE id=?")->execute([$ghUser['id'],$user['id']]);
        $_SESSION['user_id'] = $user['id'];
    } else {
        $name = $ghUser['name'] ?: $ghUser['login'];
        $db->prepare("INSERT INTO users (name,email,github_id,email_verified) VALUES (?,?,?,1)")->execute([$name,$email,$ghUser['id']]);
        $uid = $db->lastInsertId();
        $db->prepare("INSERT INTO accounts (user_id,name,type,balance,color,icon) VALUES (?,?,?,?,?,?)")->execute([$uid,'Cash Wallet','cash',0,'#059669','wallet']);
        $_SESSION['user_id'] = $uid;
    }
    logLoginHistory($_SESSION['user_id']);
    header('Location: '.APP_URL.'/dashboard.php');
} catch(Exception $e) { header('Location: '.APP_URL.'/login.php?error='.urlencode($e->getMessage())); }
exit;
