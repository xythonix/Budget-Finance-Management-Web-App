<?php
// Google OAuth Callback
require_once __DIR__ . '/../includes/auth.php';

$code = $_GET['code'] ?? '';
if (!$code) { header('Location: ' . APP_URL . '/login.php?error=oauth_failed'); exit; }

try {
    $redirectUri = APP_URL . '/auth/google-callback.php';
    // Exchange code for token
    $tokenRes = file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'code'          => $code,
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => $redirectUri,
                'grant_type'    => 'authorization_code',
            ])
        ]
    ]));
    $tokenData  = json_decode($tokenRes, true);
    $accessToken = $tokenData['access_token'] ?? null;
    if (!$accessToken) throw new Exception('Failed to get access token.');

    // Get user info
    $userRes  = file_get_contents('https://www.googleapis.com/oauth2/v2/userinfo', false,
        stream_context_create(['http'=>['header'=>"Authorization: Bearer $accessToken"]]));
    $gUser = json_decode($userRes, true);

    $db = getDB();
    // Find or create user
    $stmt = $db->prepare("SELECT * FROM users WHERE google_id=? OR email=?");
    $stmt->execute([$gUser['id'], $gUser['email']]);
    $user = $stmt->fetch();

    if ($user) {
        if (!$user['google_id']) $db->prepare("UPDATE users SET google_id=? WHERE id=?")->execute([$gUser['id'],$user['id']]);
        $_SESSION['user_id'] = $user['id'];
    } else {
        $db->prepare("INSERT INTO users (name,email,google_id,email_verified) VALUES (?,?,?,1)")->execute([$gUser['name'],$gUser['email'],$gUser['id']]);
        $uid = $db->lastInsertId();
        $db->prepare("INSERT INTO accounts (user_id,name,type,balance,color,icon) VALUES (?,?,?,?,?,?)")->execute([$uid,'Cash Wallet','cash',0,'#059669','wallet']);
        $_SESSION['user_id'] = $uid;
    }
    logLoginHistory($_SESSION['user_id']);
    header('Location: ' . APP_URL . '/dashboard.php');
} catch(Exception $e) {
    header('Location: ' . APP_URL . '/login.php?error=' . urlencode($e->getMessage()));
}
exit;
