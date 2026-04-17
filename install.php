<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>FinanceFlow — Installer</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Instrument Sans',sans-serif;background:#f8fafc;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
h1,h2{font-family:'Clash Display',sans-serif;}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:36px;width:100%;max-width:580px;box-shadow:0 8px 40px rgba(0,0,0,.06);}
.step{display:flex;align-items:start;gap:16px;padding:14px 0;border-bottom:1px solid #f1f5f9;}
.step:last-child{border:none;}
.dot{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;margin-top:2px;}
.dot-ok{background:#d1fae5;color:#059669;}
.dot-err{background:#ffe4e6;color:#e11d48;}
.dot-wait{background:#e2e8f0;color:#64748b;}
.step-msg{font-size:14px;color:#334155;}
.step-sub{font-size:12px;color:#94a3b8;margin-top:3px;}
.form-input{width:100%;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;outline:none;font-family:'Instrument Sans',sans-serif;transition:border-color .2s;}
.form-input:focus{border-color:#059669;}
.form-label{display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:5px;}
.btn{display:inline-flex;align-items:center;gap:6px;padding:11px 22px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;border:none;font-family:'Instrument Sans',sans-serif;transition:all .2s;}
.btn-primary{background:#059669;color:#fff;}.btn-primary:hover{background:#047857;}
.btn-outline{background:transparent;border:1.5px solid #e2e8f0;color:#334155;}.btn-outline:hover{border-color:#059669;color:#059669;}
.alert-ok{background:#d1fae5;border:1px solid #a7f3d0;color:#059669;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:16px;}
.alert-err{background:#ffe4e6;border:1px solid #fecdd3;color:#e11d48;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:16px;}
</style>
</head>
<body>
<?php
$step = (int)($_POST['step'] ?? 0);
$messages = [];
$success = true;

// Step 1 — DB check & table creation
if ($step === 1) {
    $dbHost = trim($_POST['db_host'] ?? 'localhost');
    $dbUser = trim($_POST['db_user'] ?? 'root');
    $dbPass = $_POST['db_pass'] ?? '';
    $dbName = trim($_POST['db_name'] ?? 'financeapp');
    $appUrl = rtrim(trim($_POST['app_url'] ?? 'http://localhost/financeapp'), '/');

    try {
        $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $messages[] = ['ok','Database connection successful'];
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbName`");
        $messages[] = ['ok',"Database `$dbName` ready"];

        // Run schema
        $sql = file_get_contents(__DIR__ . '/config/schema.sql');
        // Replace USE statement since we already selected DB
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach($statements as $s) {
            if(empty($s)) continue;
            if(stripos($s,'CREATE DATABASE')===0 || stripos($s,'USE ')===0) continue;
            try { $pdo->exec($s); } catch(Exception $e2) { /* ignore duplicate */ }
        }
        $messages[] = ['ok','Database tables & defaults created'];

        // Update config file
        $configPath = __DIR__ . '/config/database.php';
        $config = file_get_contents($configPath);
        $config = preg_replace("/define\('DB_HOST',\s*'[^']*'\)/", "define('DB_HOST', '$dbHost')", $config);
        $config = preg_replace("/define\('DB_USER',\s*'[^']*'\)/", "define('DB_USER', '$dbUser')", $config);
        $config = preg_replace("/define\('DB_PASS',\s*'[^']*'\)/", "define('DB_PASS', '$dbPass')", $config);
        $config = preg_replace("/define\('DB_NAME',\s*'[^']*'\)/", "define('DB_NAME', '$dbName')", $config);
        $config = preg_replace("/define\('APP_URL',\s*'[^']*'\)/", "define('APP_URL', '$appUrl')", $config);
        file_put_contents($configPath, $config);
        $messages[] = ['ok','Configuration file updated'];

        // Create uploads directory
        $dirs = [__DIR__.'/uploads', __DIR__.'/uploads/receipts', __DIR__.'/uploads/avatars'];
        foreach($dirs as $d) { if(!is_dir($d)) mkdir($d,0755,true); }
        $messages[] = ['ok','Upload directories created'];

        // Create demo admin user
        $demoEmail = 'demo@financeflow.app';
        $checkUser = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $checkUser->execute([$demoEmail]);
        if(!$checkUser->fetch()) {
            $pdo->prepare("INSERT INTO users (name,email,password,email_verified,currency_symbol,currency_code) VALUES (?,?,?,1,'$','USD')")
               ->execute(['Demo User', $demoEmail, password_hash('Demo@1234', PASSWORD_BCRYPT)]);
            $uid = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO accounts (user_id,name,type,balance,initial_balance,color,icon) VALUES (?,?,?,?,?,?,?)")->execute([$uid,'Cash Wallet','cash',5200,5200,'#059669','wallet']);
            $pdo->prepare("INSERT INTO accounts (user_id,name,type,balance,initial_balance,color,icon) VALUES (?,?,?,?,?,?,?)")->execute([$uid,'Bank Account','bank',18500,18500,'#3b82f6','credit-card']);
            $messages[] = ['ok','Demo account created (demo@financeflow.app / Demo@1234)'];
        } else {
            $messages[] = ['ok','Demo account already exists'];
        }

        $success = true;
    } catch(Exception $e) {
        $messages[] = ['err', 'Error: ' . $e->getMessage()];
        $success = false;
    }
}
?>

<div class="card">
    <!-- Logo -->
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;">
        <div style="width:44px;height:44px;background:linear-gradient(135deg,#059669,#0d9488);border-radius:12px;display:flex;align-items:center;justify-content:center;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        <div>
            <h1 style="font-size:22px;font-weight:700;color:#0f172a;">FinanceFlow</h1>
            <div style="font-size:13px;color:#64748b;">Installation Wizard</div>
        </div>
    </div>

    <?php if ($step === 0): ?>
    <h2 style="font-size:18px;font-weight:700;margin-bottom:6px;">Welcome! Let's set up your app.</h2>
    <p style="font-size:14px;color:#64748b;margin-bottom:24px;">Enter your database credentials to get started. This only takes a minute.</p>

    <!-- Pre-flight checks -->
    <div style="margin-bottom:24px;background:#f8fafc;border-radius:12px;padding:16px;">
        <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:10px;">System Requirements</div>
        <?php
        $checks = [
            ['PHP >= 7.4', version_compare(PHP_VERSION,'7.4','>=')],
            ['PDO MySQL', extension_loaded('pdo_mysql')],
            ['File Permissions (config/)', is_writable(__DIR__.'/config')],
            ['Uploads Directory Writable', is_writable(__DIR__) || is_writable(__DIR__.'/uploads')],
        ];
        foreach($checks as [$label,$ok]):
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;font-size:14px;">
            <span><?= $label ?></span>
            <span style="font-weight:700;color:<?= $ok?'#059669':'#e11d48' ?>;"><?= $ok?'✓ OK':'✗ FAIL' ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <form method="POST">
    <input type="hidden" name="step" value="1">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
        <div><label class="form-label">DB Host</label><input type="text" name="db_host" class="form-input" value="localhost"></div>
        <div><label class="form-label">DB Name</label><input type="text" name="db_name" class="form-input" value="financeapp"></div>
        <div><label class="form-label">DB Username</label><input type="text" name="db_user" class="form-input" value="root"></div>
        <div><label class="form-label">DB Password</label><input type="password" name="db_pass" class="form-input" placeholder="Leave blank if none"></div>
    </div>
    <div style="margin-bottom:20px;"><label class="form-label">App URL (no trailing slash)</label><input type="text" name="app_url" class="form-input" value="http://localhost/financeapp"></div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
        Run Installation
    </button>
    </form>

    <?php elseif ($step === 1): ?>
    <h2 style="font-size:18px;font-weight:700;margin-bottom:20px;"><?= $success?'Installation Complete! 🎉':'Installation Failed' ?></h2>

    <?php foreach($messages as [$type,$msg]): ?>
    <div class="step">
        <div class="dot dot-<?= $type==='ok'?'ok':'err' ?>"><?= $type==='ok'?'✓':'✗' ?></div>
        <div class="step-msg"><?= htmlspecialchars($msg) ?></div>
    </div>
    <?php endforeach; ?>

    <?php if($success): ?>
    <div style="margin-top:24px;padding:20px;background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-radius:14px;border:1px solid #a7f3d0;">
        <div style="font-size:15px;font-weight:700;color:#059669;margin-bottom:10px;">🚀 Ready to go!</div>
        <div style="font-size:13px;color:#064e3b;margin-bottom:4px;"><strong>Demo Login:</strong> demo@financeflow.app</div>
        <div style="font-size:13px;color:#064e3b;margin-bottom:16px;"><strong>Password:</strong> Demo@1234</div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="login.php" class="btn btn-primary">Go to Login</a>
            <a href="register.php" class="btn btn-outline">Create Account</a>
        </div>
    </div>
    <div style="margin-top:16px;padding:12px 16px;background:#fff3cd;border:1px solid #ffc107;border-radius:10px;font-size:13px;color:#856404;">
        ⚠️ <strong>Security:</strong> Delete or rename <code>install.php</code> after installation.
    </div>
    <?php else: ?>
    <div style="margin-top:20px;"><form method="POST"><input type="hidden" name="step" value="0"><button type="submit" class="btn btn-outline" style="width:100%;justify-content:center;">← Try Again</button></form></div>
    <?php endif; ?>

    <?php endif; ?>
</div>
</body></html>
