<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password'])) {
            if (!$user['email_verified']) {
                $error = 'Please verify your email before logging in.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                logLoginHistory($user['id'], 'success');
                header('Location: ' . APP_URL . '/dashboard.php');
                exit;
            }
        } else {
            if ($user) logLoginHistory($user['id'], 'failed');
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — FinanceFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --emerald:#059669; --ink:#0f172a; --border:#e2e8f0; }
        * { box-sizing:border-box; }
        body { font-family:'Instrument Sans',sans-serif; background:#f8fafc; margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; }
        h1,h2,h3 { font-family:'Clash Display',sans-serif; }
        .auth-card { background:#fff; border:1px solid var(--border); border-radius:24px; padding:40px; width:100%; max-width:420px; box-shadow:0 8px 40px rgba(0,0,0,.06); }
        .form-input { width:100%; padding:11px 14px; border:1.5px solid var(--border); border-radius:10px; font-size:14px; font-family:'Instrument Sans',sans-serif; outline:none; transition:border-color .2s; }
        .form-input:focus { border-color:var(--emerald); box-shadow:0 0 0 3px rgba(5,150,105,.1); }
        .btn-primary { width:100%; padding:12px; background:var(--emerald); color:#fff; border:none; border-radius:10px; font-size:15px; font-weight:600; cursor:pointer; font-family:'Instrument Sans',sans-serif; transition:all .2s; }
        .btn-primary:hover { background:#047857; transform:translateY(-1px); box-shadow:0 4px 12px rgba(5,150,105,.35); }
        .divider { text-align:center; position:relative; margin:20px 0; color:#94a3b8; font-size:13px; }
        .divider::before,.divider::after { content:''; position:absolute; top:50%; width:40%; height:1px; background:var(--border); }
        .divider::before { left:0; } .divider::after { right:0; }
        .social-btn { display:flex; align-items:center; justify-content:center; gap:8px; padding:11px; border:1.5px solid var(--border); border-radius:10px; font-size:14px; font-weight:600; cursor:pointer; background:#fff; color:#334155; transition:all .2s; text-decoration:none; }
        .social-btn:hover { border-color:#334155; background:#f8fafc; }
        .error-box { background:#ffe4e6; border:1px solid #fecdd3; color:#e11d48; padding:10px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
        /* Decorative bg */
        .auth-bg { position:fixed; inset:0; overflow:hidden; z-index:-1; }
        .blob { position:absolute; border-radius:50%; filter:blur(80px); opacity:.15; }
        .blob1 { width:400px;height:400px; background:#059669; top:-100px; right:-100px; }
        .blob2 { width:300px;height:300px; background:#0d9488; bottom:-50px; left:-50px; }
    </style>
</head>
<body>
<div class="auth-bg">
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
</div>
<div style="width:100%;padding:20px;">
<div class="auth-card" style="margin:auto;">
    <div style="text-align:center;margin-bottom:28px;">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#059669,#0d9488);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        <h1 style="font-size:26px;font-weight:700;color:#0f172a;margin:0;">Welcome back</h1>
        <p style="color:#64748b;font-size:14px;margin-top:6px;">Sign in to your FinanceFlow account</p>
    </div>
    
    <?php if ($error): ?>
    <div class="error-box"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Email address</label>
            <input type="email" name="email" class="form-input" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div style="margin-bottom:8px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Password</label>
            <input type="password" name="password" class="form-input" placeholder="••••••••" required>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#64748b;cursor:pointer;">
                <input type="checkbox" name="remember" style="accent-color:#059669;"> Remember me
            </label>
            <a href="forgot-password.php" style="font-size:13px;color:#059669;font-weight:600;">Forgot password?</a>
        </div>
        <button type="submit" class="btn-primary">Sign In</button>
    </form>
    
    <!-- <div class="divider">or continue with</div>
    
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px;">
        <a href="<?= APP_URL ?>/auth/google.php" class="social-btn">
            <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
            Google
        </a>
        <a href="<?= APP_URL ?>/auth/github.php" class="social-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#24292e"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
            GitHub
        </a>
    </div> -->
    
    <p style="text-align:center;font-size:14px;color:#64748b;margin-top:10px;">
        Don't have an account? <a href="register.php" style="color:#059669;font-weight:600;">Create account</a>
    </p>
</div>
</div>
</body>
</html>
