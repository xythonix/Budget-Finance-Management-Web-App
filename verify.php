<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$db    = getDB();
$token = trim($_GET['token'] ?? '');
$state = 'invalid'; // invalid | expired | already | success

if ($token) {
    $stmt = $db->prepare("SELECT id, email_verified, created_at FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['email_verified']) {
            $state = 'already';
        } elseif (strtotime($user['created_at']) < strtotime('-24 hours')) {
            $state = 'expired';
        } else {
            $db->prepare("UPDATE users SET email_verified=1, verification_token=NULL WHERE id=?")
               ->execute([$user['id']]);
            $state = 'success';
        }
    }
}

$messages = [
    'success'  => ['', 'Email Verified!',            'Your account is now active. You can sign in.', true],
    'already'  => ['', 'Already Verified',            'Your email was already verified. Go ahead and sign in.', true],
    'expired'  => ['', 'Link Expired',                'This verification link has expired (24h limit). Please register again.', false],
    'invalid'  => ['', 'Invalid Link',                'This verification link is invalid or has already been used.', false],
];
[$icon, $title, $body, $showLogin] = $messages[$state];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification — FinanceFlow</title>
    <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@700&family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{font-family:'Instrument Sans',sans-serif;background:#f8fafc;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:24px;padding:48px 40px;width:100%;max-width:440px;text-align:center;box-shadow:0 8px 40px rgba(0,0,0,.06);}
        h1{font-family:'Clash Display',sans-serif;font-size:24px;color:#0f172a;margin:12px 0 8px;}
        p{color:#64748b;font-size:15px;line-height:1.6;margin:0 0 24px;}
        .icon{font-size:52px;margin-bottom:4px;}
        .btn{display:inline-block;padding:12px 32px;background:#059669;color:#fff;text-decoration:none;border-radius:10px;font-weight:600;font-size:15px;transition:background .2s;}
        .btn:hover{background:#047857;}
        .blob{position:fixed;border-radius:50%;filter:blur(80px);opacity:.10;pointer-events:none;}
    </style>
</head>
<body>
<div class="blob" style="width:400px;height:400px;background:#059669;top:-100px;right:-100px;"></div>
<div class="blob" style="width:300px;height:300px;background:#0d9488;bottom:-50px;left:-50px;"></div>
<div class="card">
    <div class="icon"><?= $icon ?></div>
    <h1><?= $title ?></h1>
    <p><?= htmlspecialchars($body) ?></p>
    <?php if ($showLogin): ?>
        <a href="<?= APP_URL ?>/login.php" class="btn">Sign In →</a>
    <?php else: ?>
        <a href="<?= APP_URL ?>/register.php" class="btn" style="background:#64748b;">Back to Register</a>
    <?php endif; ?>
</div>
</body>
</html>
