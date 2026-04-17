<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

// ── Shared mailer helper (same setup as register.php) ─────────────────────
function sendResetEmail(string $toEmail, string $toName, string $resetLink): bool {
    $src = null;
    foreach (['PHPMailer-master', 'PHPMailer', 'phpmailer-master', 'phpmailer'] as $folder) {
        $try = __DIR__ . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR;
        if (file_exists($try . 'PHPMailer.php')) { $src = $try; break; }
    }
    if (!$src) { error_log('PHPMailer not found.'); return false; }

    require_once $src . 'PHPMailer.php';
    require_once $src . 'SMTP.php';
    require_once $src . 'Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host        = 'smtp.gmail.com';
        $mail->SMTPAuth    = true;
        $mail->Username    = 'xythonfreelancer@gmail.com';
        $mail->Password    = 'bnovssmqlbkchzrf';
        $mail->SMTPSecure  = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port        = 587;
        $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];

        $mail->setFrom('xythonfreelancer@gmail.com', 'FinanceFlow');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'Reset your FinanceFlow password';
        $mail->Body = '
<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:40px 20px;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:20px;border:1px solid #e2e8f0;overflow:hidden;">
  <tr><td style="background:linear-gradient(135deg,#059669,#0d9488);padding:32px;text-align:center;">
    <h1 style="margin:0;color:#fff;font-size:26px;font-weight:700;letter-spacing:-0.5px;">Finance Flow</h1>
    <p style="margin:6px 0 0;color:rgba(255,255,255,.8);font-size:14px;">Your smart finance companion</p>
  </td></tr>
  <tr><td style="padding:36px 40px;">
    <h2 style="margin:0 0 8px;color:#0f172a;font-size:20px;">Hi ' . htmlspecialchars($toName) . '! 🔑</h2>
    <p style="color:#64748b;font-size:15px;line-height:1.6;margin:0 0 8px;">We received a request to reset your FinanceFlow password. Click the button below to choose a new one.</p>
    <p style="color:#94a3b8;font-size:13px;margin:0 0 28px;">This link expires in <strong>1 hour</strong>.</p>
    <div style="text-align:center;margin:0 0 28px;">
      <a href="' . $resetLink . '" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;text-decoration:none;padding:14px 40px;border-radius:12px;font-size:16px;font-weight:700;">🔒 Reset My Password</a>
    </div>
    <p style="color:#94a3b8;font-size:13px;margin:0 0 6px;">Or copy this link into your browser:</p>
    <p style="color:#059669;font-size:12px;word-break:break-all;background:#f0fdf4;padding:10px 14px;border-radius:8px;margin:0;">' . $resetLink . '</p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:28px 0;">
    <p style="color:#94a3b8;font-size:12px;margin:0;text-align:center;">If you did not request a password reset, no action is needed — your account is safe.</p>
  </td></tr>
  <tr><td style="background:#f8fafc;padding:16px;text-align:center;">
    <p style="color:#94a3b8;font-size:12px;margin:0;">© ' . date('Y') . ' FinanceFlow · founder Hamza</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>';
        $mail->AltBody = "Hi $toName,\n\nReset your FinanceFlow password:\n$resetLink\n\nThis link expires in 1 hour.\n\nIf you did not request this, ignore this email.";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        file_put_contents(__DIR__ . '/mailer_error.txt',
            date('Y-m-d H:i:s') . "\nReset email error\nSMTP: " . $mail->ErrorInfo . "\nException: " . $e->getMessage()
        );
        return false;
    }
}
// ─────────────────────────────────────────────────────────────────────────

$success      = '';
$error        = '';
$successEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token     = generateToken();
            // $expires   = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $expires = date('Y-m-d H:i:s', time() + (5 * 3600)); // +1 hr expiry +3 hr offset to account for potential email delivery delays and time sync issues
            $resetLink = APP_URL . '/reset-password.php?token=' . urlencode($token);

            $db->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE id=?")
               ->execute([$token, $expires, $user['id']]);

            if (sendResetEmail($email, $user['name'], $resetLink)) {
                $success      = 'email_sent';
                $successEmail = htmlspecialchars($email);
            } else {
                $smtpErr = file_exists(__DIR__ . '/mailer_error.txt')
                    ? nl2br(htmlspecialchars(file_get_contents(__DIR__ . '/mailer_error.txt')))
                    : '';
                $error = 'Could not send reset email. <a href="' . htmlspecialchars($resetLink) . '" style="color:#e11d48;font-weight:700;">Click here to reset directly (dev only)</a>'
                       . ($smtpErr ? '<br><small style="color:#94a3b8;font-size:11px;">' . $smtpErr . '</small>' : '');
            }
        } else {
            // Always show success — prevents email enumeration attacks
            $success      = 'email_sent';
            $successEmail = htmlspecialchars($email);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — FinanceFlow</title>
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
        <h1 style="font-size:24px;font-weight:700;color:#0f172a;margin:0;">Forgot Password?</h1>
        <p style="color:#64748b;font-size:14px;margin-top:6px;">Enter your email and we'll send a reset link</p>
    </div>

    <?php if ($error): ?>
    <div class="error-box"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success === 'email_sent'): ?>
    <!-- ── Email sent screen ── -->
    <div style="text-align:center;padding:8px 0;">
        <!-- <div style="font-size:56px;margin-bottom:12px;">📩</div> -->
        <h2 style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#0f172a;margin:0 0 10px;">Check your inbox!</h2>
        <p style="color:#64748b;font-size:14px;line-height:1.6;margin:0 0 20px;">
            If an account exists for<br>
            <strong style="color:#0f172a;"><?= $successEmail ?></strong><br>
            a password reset link has been sent.
        </p>
        <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:12px;padding:14px 16px;text-align:left;margin-bottom:20px;">
            <p style="margin:0;font-size:13px;color:#059669;font-weight:600;">📋 Next steps:</p>
            <ol style="margin:8px 0 0 16px;padding:0;font-size:13px;color:#64748b;line-height:1.8;">
                <li>Open the email from <strong>FinanceFlow</strong></li>
                <li>Click <strong>"Reset My Password"</strong></li>
                <li>Choose a new password and sign in</li>
            </ol>
        </div>
        <p style="font-size:12px;color:#94a3b8;margin:0 0 20px;">Didn't get it? Check your spam folder.<br>Link expires in 1 hour.</p>
        <a href="<?= APP_URL ?>/forgot-password.php" style="font-size:14px;color:var(--emerald);font-weight:600;text-decoration:none;">↩ Try a different email</a>
    </div>

    <?php else: ?>
    <!-- ── Form ── -->
    <form method="POST">
        <div style="margin-bottom:20px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Email Address</label>
            <input type="email" name="email" class="form-input" placeholder="you@example.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <button type="submit" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            Send Reset Link
        </button>
    </form>
    <?php endif; ?>

    <p style="text-align:center;font-size:14px;color:#64748b;margin-top:24px;">
        <a href="<?= APP_URL ?>/login.php" style="color:#059669;font-weight:600;">← Back to Login</a>
    </p>
</div>
</body>
</html>