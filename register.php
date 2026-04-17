<?php
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

// ── PHPMailer email verification ──────────────────────────────────────────
function sendVerificationEmail(string $toEmail, string $toName, string $token): bool {

    // Auto-detect PHPMailer folder and write debug file so you can see exactly what PHP finds
    $src     = null;
    $checked = [];
    foreach (['PHPMailer-master', 'PHPMailer', 'phpmailer-master', 'phpmailer'] as $folder) {
        $try       = __DIR__ . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR;
        $checked[] = $try . 'PHPMailer.php';
        if (file_exists($try . 'PHPMailer.php')) { $src = $try; break; }
    }

    // Write a debug file you can open in browser: yoursite/phpmailer_debug.txt
    file_put_contents(__DIR__ . '/phpmailer_debug.txt',
        "PHP __DIR__ : " . __DIR__ . "\n\n" .
        "Checked paths:\n" . implode("\n", $checked) . "\n\n" .
        "Folder found : " . ($src ?: 'NONE') . "\n\n" .
        "Root folder contents:\n" . implode("\n", scandir(__DIR__))
    );

    if (!$src) { return false; }

    require_once $src . 'PHPMailer.php';
    require_once $src . 'SMTP.php';
    require_once $src . 'Exception.php';

    $verifyLink = APP_URL . '/verify.php?token=' . urlencode($token);

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    /* DEBUG SETTINGS */
    // $mail->SMTPDebug = 2;
    // $mail->Debugoutput = 'html';

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'xythonfreelancer@gmail.com';
        $mail->Password   = 'bnovssmqlbkchzrf';   // no spaces
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('xythonfreelancer@gmail.com', 'FinanceFlow');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'Verify your FinanceFlow account';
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
    <h2 style="margin:0 0 8px;color:#0f172a;font-size:20px;">Hi ' . htmlspecialchars($toName) . '! 👋</h2>
    <p style="color:#64748b;font-size:15px;line-height:1.6;margin:0 0 8px;">Thanks for signing up. Click the button below to verify your email address and activate your account.</p>
    <p style="color:#94a3b8;font-size:13px;margin:0 0 28px;">This link expires in <strong>24 hours</strong>.</p>
    <div style="text-align:center;margin:0 0 28px;">
      <a href="' . $verifyLink . '" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;text-decoration:none;padding:14px 40px;border-radius:12px;font-size:16px;font-weight:700;">✓ Verify My Email</a>
    </div>
    <p style="color:#94a3b8;font-size:13px;margin:0 0 6px;">Or copy this link into your browser:</p>
    <p style="color:#059669;font-size:12px;word-break:break-all;background:#f0fdf4;padding:10px 14px;border-radius:8px;margin:0;">' . $verifyLink . '</p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:28px 0;">
    <p style="color:#94a3b8;font-size:12px;margin:0;text-align:center;">If you did not create an account, you can safely ignore this email.</p>
  </td></tr>
  <tr><td style="background:#f8fafc;padding:16px;text-align:center;">
    <p style="color:#94a3b8;font-size:12px;margin:0;">© ' . date('Y') . ' FinanceFlow · founder Hamza</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>';
        $mail->AltBody = "Hi $toName,\n\nVerify your FinanceFlow account by visiting:\n$verifyLink\n\nThis link expires in 24 hours.";
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log('FinanceFlow Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
// ─────────────────────────────────────────────────────────────────────────

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name']             ?? '');
    $email    = trim($_POST['email']                ?? '');
    $password = $_POST['password']                  ?? '';
    $confirm  = $_POST['confirm_password']          ?? '';
    $type     = $_POST['profile_type']              ?? 'personal';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db    = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $token = generateToken();
            // email_verified = 0 until link is clicked
            $stmt = $db->prepare("INSERT INTO users (name, email, password, profile_type, verification_token, email_verified) VALUES (?,?,?,?,?,0)");
            $stmt->execute([$name, $email, hashPassword($password), $type, $token]);
            $userId = $db->lastInsertId();

            // Default accounts
            $db->prepare("INSERT INTO accounts (user_id, name, type, balance, color, icon) VALUES (?,?,?,?,?,?)")
               ->execute([$userId, 'Cash Wallet', 'cash', 0, '#059669', 'wallet']);
            $db->prepare("INSERT INTO accounts (user_id, name, type, balance, color, icon) VALUES (?,?,?,?,?,?)")
               ->execute([$userId, 'Bank Account', 'bank', 0, '#3b82f6', 'credit-card']);

            if (sendVerificationEmail($email, $name, $token)) {
                $success = 'verify_sent'; // triggers the styled success screen below
                $successEmail = htmlspecialchars($email);
            } else {
                // PHPMailer not found or failed — auto-verify as dev fallback
                $db->prepare("UPDATE users SET email_verified=1 WHERE id=?")->execute([$userId]);
                $error = 'Account created but verification email could not be sent. You can <a href="login.php" style="font-weight:700;color:#e11d48;">log in now</a> or check your PHPMailer setup.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — FinanceFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --emerald:#059669; --ink:#0f172a; --border:#e2e8f0; }
        * { box-sizing:border-box; }
        body { font-family:'Instrument Sans',sans-serif; background:#f8fafc; margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        h1,h2 { font-family:'Clash Display',sans-serif; }
        .auth-card { background:#fff; border:1px solid var(--border); border-radius:24px; padding:40px; width:100%; max-width:480px; box-shadow:0 8px 40px rgba(0,0,0,.06); }
        .form-input { width:100%; padding:11px 14px; border:1.5px solid var(--border); border-radius:10px; font-size:14px; font-family:'Instrument Sans',sans-serif; outline:none; transition:border-color .2s; }
        .form-input:focus { border-color:var(--emerald); box-shadow:0 0 0 3px rgba(5,150,105,.1); }
        .btn-primary { width:100%; padding:12px; background:var(--emerald); color:#fff; border:none; border-radius:10px; font-size:15px; font-weight:600; cursor:pointer; font-family:'Instrument Sans',sans-serif; transition:all .2s; }
        .btn-primary:hover { background:#047857; }
        .error-box { background:#ffe4e6; border:1px solid #fecdd3; color:#e11d48; padding:10px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
        .success-box { background:#d1fae5; border:1px solid #a7f3d0; color:#059669; padding:10px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
        .type-card { border:1.5px solid var(--border); border-radius:12px; padding:12px; cursor:pointer; transition:all .2s; text-align:center; }
        .type-card.selected { border-color:var(--emerald); background:#f0fdf4; }
        .type-card input { display:none; }
        .blob { position:fixed; border-radius:50%; filter:blur(80px); opacity:.12; pointer-events:none; }
    </style>
</head>
<body>
<div class="blob" style="width:400px;height:400px;background:#059669;top:-100px;right:-100px;"></div>
<div class="blob" style="width:300px;height:300px;background:#0d9488;bottom:-50px;left:-50px;"></div>
<div class="auth-card">
    <div style="text-align:center;margin-bottom:28px;">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#059669,#0d9488);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        <h1 style="font-size:26px;font-weight:700;color:#0f172a;margin:0;">Create your account</h1>
        <p style="color:#64748b;font-size:14px;margin-top:6px;">Start your financial journey today</p>
    </div>

    <?php if ($error): ?><div class="error-box"><?= $error ?></div><?php endif; ?>

    <?php if (($success ?? '') === 'verify_sent'): ?>
    <!-- ── Check your email screen ── -->
    <div style="text-align:center;padding:8px 0;">
        <!-- <div style="font-size:56px;margin-bottom:12px;">📬</div> -->
        <h2 style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#0f172a;margin:0 0 10px;">Check your inbox!</h2>
        <p style="color:#64748b;font-size:14px;line-height:1.6;margin:0 0 20px;">
            We sent a verification link to<br>
            <strong style="color:#0f172a;"><?= $successEmail ?></strong>
        </p>
        <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:12px;padding:14px 16px;text-align:left;margin-bottom:20px;">
            <p style="margin:0;font-size:13px;color:#059669;font-weight:600;">📋 Next steps:</p>
            <ol style="margin:8px 0 0 16px;padding:0;font-size:13px;color:#64748b;line-height:1.8;">
                <li>Open the email from <strong>FinanceFlow</strong></li>
                <li>Click <strong>"Verify My Email"</strong></li>
                <li>You'll be redirected to sign in</li>
            </ol>
        </div>
        <p style="font-size:12px;color:#94a3b8;margin:0;">Didn't get it? Check your spam folder.<br>Link expires in 24 hours.</p>
    </div>

    <?php else: ?>
    <!-- ── Registration form ── -->
    <form method="POST">
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Profile Type</label>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
                <?php foreach(['personal'=>['','Personal'],'family'=>['','Family'],'business'=>['','Business']] as $val=>[$icon,$label]): ?>
                <label class="type-card <?= ($_POST['profile_type']??'personal')===$val?'selected':'' ?>">
                    <input type="radio" name="profile_type" value="<?= $val ?>" <?= ($_POST['profile_type']??'personal')===$val?'checked':'' ?>>
                    <div style="font-size:22px;"><?= $icon ?></div>
                    <div style="font-size:12px;font-weight:600;color:#334155;margin-top:4px;"><?= $label ?></div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
            <div>
                <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Full Name</label>
                <input type="text" name="name" class="form-input" placeholder="John Doe" value="<?= htmlspecialchars($_POST['name']??'') ?>" required>
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Email</label>
                <input type="email" name="email" class="form-input" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:24px;">
            <div>
                <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Password</label>
                <input type="password" name="password" class="form-input" placeholder="Min. 8 characters" required>
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-input" placeholder="••••••••" required>
            </div>
        </div>
        <button type="submit" class="btn-primary">Create Account</button>
    </form>
    <?php endif; ?>

    <p style="text-align:center;font-size:14px;color:#64748b;margin-top:20px;">
        Already have an account? <a href="login.php" style="color:#059669;font-weight:600;">Sign in</a>
    </p>
</div>
<script>
document.querySelectorAll('.type-card').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('.type-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        card.querySelector('input').checked = true;
    });
});
</script>
</body>
</html>