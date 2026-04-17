<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$token      = trim($_GET['token'] ?? '');
$error      = '';
$success    = false;
$validToken = false;
$user       = null;

if ($token) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) {
        $validToken = true;
    } else {
        $error = 'This reset link is invalid or has expired. Please request a new one.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db = getDB();
        $db->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?")
           ->execute([hashPassword($password), $user['id']]);
        $success    = true;
        $validToken = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — FinanceFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --emerald:#059669; --ink:#0f172a; --border:#e2e8f0; }
        * { box-sizing:border-box; }
        body { font-family:'Instrument Sans',sans-serif; background:#f8fafc; margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        h1,h2 { font-family:'Clash Display',sans-serif; }
        .auth-card { background:#fff; border:1px solid var(--border); border-radius:24px; padding:40px; width:100%; max-width:420px; box-shadow:0 8px 40px rgba(0,0,0,.06); }
        .form-input { width:100%; padding:11px 14px; border:1.5px solid var(--border); border-radius:10px; font-size:14px; font-family:'Instrument Sans',sans-serif; outline:none; transition:border-color .2s; }
        .form-input:focus { border-color:var(--emerald); box-shadow:0 0 0 3px rgba(5,150,105,.1); }
        .btn-primary { width:100%; padding:12px; background:var(--emerald); color:#fff; border:none; border-radius:10px; font-size:15px; font-weight:600; cursor:pointer; font-family:'Instrument Sans',sans-serif; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:8px; }
        .btn-primary:hover { background:#047857; transform:translateY(-1px); }
        .error-box { background:#ffe4e6; border:1px solid #fecdd3; color:#e11d48; padding:10px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
        .blob { position:fixed; border-radius:50%; filter:blur(80px); opacity:.12; pointer-events:none; }
        .strength-bar { height:4px; border-radius:2px; transition:width .3s, background .3s; }
    </style>
</head>
<body>
<div class="blob" style="width:400px;height:400px;background:#059669;top:-100px;right:-100px;"></div>
<div class="blob" style="width:300px;height:300px;background:#0d9488;bottom:-50px;left:-50px;"></div>

<div class="auth-card">
    <!-- Logo + heading -->
    <div style="text-align:center;margin-bottom:28px;">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#059669,#0d9488);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <h1 style="font-size:24px;font-weight:700;color:#0f172a;margin:0;">Set New Password</h1>
        <p style="color:#64748b;font-size:14px;margin-top:6px;">Choose a strong password for your account</p>
    </div>

    <?php if ($error): ?>
    <div class="error-box"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <!-- ── Success screen ── -->
    <div style="text-align:center;padding:8px 0;">
        <!-- <div style="font-size:56px;margin-bottom:12px;">🎉</div> -->
        <h2 style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#0f172a;margin:0 0 10px;">Password Updated!</h2>
        <p style="color:#64748b;font-size:14px;line-height:1.6;margin:0 0 24px;">
            Your password has been changed successfully.<br>You can now sign in with your new password.
        </p>
        <a href="<?= APP_URL ?>/login.php"
           style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;text-decoration:none;padding:13px 32px;border-radius:10px;font-size:15px;font-weight:600;">
            Sign In →
        </a>
    </div>

    <?php elseif ($validToken): ?>
    <!-- ── Reset form ── -->
    <form method="POST" id="resetForm">
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">New Password</label>
            <div style="position:relative;">
                <input type="password" name="password" id="passwordInput" class="form-input"
                       placeholder="Minimum 8 characters" required autofocus
                       oninput="checkStrength(this.value)">
                <button type="button" onclick="toggleVis('passwordInput', this)"
                        style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;padding:0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <!-- Strength indicator -->
            <div style="margin-top:8px;">
                <div style="background:#e2e8f0;border-radius:2px;height:4px;">
                    <div id="strengthBar" class="strength-bar" style="width:0%;background:#e11d48;"></div>
                </div>
                <div id="strengthLabel" style="font-size:11px;color:#94a3b8;margin-top:4px;"></div>
            </div>
        </div>

        <div style="margin-bottom:24px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Confirm Password</label>
            <div style="position:relative;">
                <input type="password" name="confirm" id="confirmInput" class="form-input"
                       placeholder="Repeat your new password" required oninput="checkMatch()">
                <button type="button" onclick="toggleVis('confirmInput', this)"
                        style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;padding:0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div id="matchLabel" style="font-size:11px;margin-top:4px;"></div>
        </div>

        <button type="submit" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
            Set New Password
        </button>
    </form>

    <?php else: ?>
    <!-- ── Invalid / expired token ── -->
    <div style="text-align:center;padding:8px 0;">
        <div style="font-size:52px;margin-bottom:12px;">⏰</div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;color:#0f172a;margin:0 0 10px;">Link Expired or Invalid</h2>
        <p style="color:#64748b;font-size:14px;line-height:1.6;margin:0 0 24px;">
            This password reset link has expired (1 hour limit) or has already been used.<br>
            Please request a fresh one.
        </p>
        <a href="<?= APP_URL ?>/forgot-password.php"
           style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;text-decoration:none;padding:13px 28px;border-radius:10px;font-size:15px;font-weight:600;">
            Request New Link →
        </a>
    </div>
    <?php endif; ?>

    <p style="text-align:center;font-size:14px;color:#64748b;margin-top:24px;">
        <a href="<?= APP_URL ?>/login.php" style="color:#059669;font-weight:600;">← Back to Login</a>
    </p>
</div>

<script>
function toggleVis(inputId, btn) {
    const inp = document.getElementById(inputId);
    const isPass = inp.type === 'password';
    inp.type = isPass ? 'text' : 'password';
    btn.style.color = isPass ? '#059669' : '#94a3b8';
}

function checkStrength(val) {
    const bar   = document.getElementById('strengthBar');
    const label = document.getElementById('strengthLabel');
    let score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        [0,   '0%',   '#e2e8f0', ''],
        [1,   '25%',  '#e11d48', 'Weak'],
        [2,   '50%',  '#d97706', 'Fair'],
        [3,   '65%',  '#d97706', 'Good'],
        [4,   '85%',  '#059669', 'Strong'],
        [5,   '100%', '#047857', 'Very strong ✓'],
    ];
    const [, w, c, t] = levels[Math.min(score, 5)];
    bar.style.width      = w;
    bar.style.background = c;
    label.textContent    = t;
    label.style.color    = c;
}

function checkMatch() {
    const p = document.getElementById('passwordInput').value;
    const c = document.getElementById('confirmInput').value;
    const el = document.getElementById('matchLabel');
    if (!c) { el.textContent = ''; return; }
    if (p === c) {
        el.textContent  = '✓ Passwords match';
        el.style.color  = '#059669';
    } else {
        el.textContent  = '✗ Passwords do not match';
        el.style.color  = '#e11d48';
    }
}
</script>
</body>
</html>