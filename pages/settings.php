<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$pageTitle = 'Settings';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitize($_POST['name'] ?? '');
        $currency_symbol = sanitize($_POST['currency_symbol'] ?? 'Rs');
        $currency_code = sanitize($_POST['currency_code'] ?? 'Rs ');
        $timezone = sanitize($_POST['timezone'] ?? 'UTC');
        $profile_type = $_POST['profile_type'] ?? 'personal';
        
        // Handle avatar upload
        $profileImage = $user['profile_image'];
        if (!empty($_FILES['avatar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
                $dest = UPLOAD_PATH . 'avatars/' . $filename;
                if (!is_dir(UPLOAD_PATH . 'avatars/')) mkdir(UPLOAD_PATH . 'avatars/', 0755, true);
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                    $profileImage = 'avatars/' . $filename;
                }
            }
        }
        
        $stmt = $db->prepare("UPDATE users SET name=?, currency_symbol=?, currency_code=?, timezone=?, profile_type=?, profile_image=? WHERE id=?");
        $stmt->execute([$name, $currency_symbol, $currency_code, $timezone, $profile_type, $profileImage, $user['id']]);
        $source = $_POST['source'] ?? 'profile';
        header('Location: ' . APP_URL . '/pages/settings.php?saved=' . ($source === 'currency' ? 'currency' : 'profile') . ($source === 'currency' ? '#currency' : ''));
        exit;
        
    } else if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (!verifyPassword($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([hashPassword($new), $user['id']]);
            header('Location: ' . APP_URL . '/pages/settings.php?saved=password#security');
            exit;
        }
    }


     else if ($action === 'deactivate_account') {
        $confirm_text = trim($_POST['confirm_text'] ?? '');
        if ($confirm_text === 'DELETE') {
            $userId = $user['id'];

            // Delete from all user-related tables
            $tables = [
                'transfers',
                'expenses',
                'income',
                'bills',
                'budgets',
                'savings_goals',
                'investments',
                'assets',
                'liabilities',
                'accounts',
                'expense_subcategories',
                'expense_categories',
                'income_categories',
                'notifications',
                'login_history',
                'user_sessions',
            ];
            foreach ($tables as $table) {
                try {
                    $db->prepare("DELETE FROM `{$table}` WHERE user_id=?")->execute([$userId]);
                } catch (Exception $ignore) {}
            }

            // Finally delete the user itself
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$userId]);

            // Destroy session
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']);
            }
            session_destroy();

            header('Location: ' . APP_URL . '/login.php');
            exit;

        } else {
            $error = 'Account deactivation cancelled — confirmation text did not match.';
        }
    }

}


$currencies = [
    ['$','USD','US Dollar'],['€','EUR','Euro'],['£','GBP','British Pound'],['¥','JPY','Japanese Yen'],
    ['₹','INR','Indian Rupee'],['₩','KRW','Korean Won'],['A$','AUD','Australian Dollar'],
    ['C$','CAD','Canadian Dollar'],['Fr','CHF','Swiss Franc'],['₺','TRY','Turkish Lira'],
    ['R','ZAR','South African Rand'],['₦','NGN','Nigerian Naira'],['د.إ','AED','UAE Dirham'],
    ['ر.س','SAR','Saudi Riyal'],['₨','PKR','Pakistani Rupee'],['৳','BDT','Bangladeshi Taka'],
];

$timezones = DateTimeZone::listIdentifiers();

// Login history
$stmt = $db->prepare("SELECT * FROM login_history WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user['id']]);
$loginHistory = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<?php if($error): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: <?= json_encode($error) ?>,
        confirmButtonText: 'OK',
        customClass: {
            popup: 'swal-ff-popup', title: 'swal-ff-title',
            htmlContainer: 'swal-ff-html', confirmButton: 'swal-ff-confirm',
        },
        buttonsStyling: false,
    });
});
</script>
<?php endif; ?>
<script>
(function() {
    const messages = {
        profile:  'Profile updated successfully!',
        password: 'Password changed successfully!',
        currency: 'Currency settings saved!',
    };
    const params = new URLSearchParams(window.location.search);
    const saved  = params.get('saved');
    if (saved && messages[saved]) {
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Saved!',
                text: messages[saved],
                timer: 2800,
                timerProgressBar: true,
                showConfirmButton: false,
                customClass: {
                    popup: 'swal-ff-popup', title: 'swal-ff-title',
                    htmlContainer: 'swal-ff-html',
                },
            });
            // Clean the URL so refreshing doesn't re-trigger the popup
            history.replaceState(null, '', window.location.pathname + window.location.hash);
        });
    }
})();
</script>

<div>
<!-- <div style="display:grid;grid-template-columns:240px 1fr;gap:24px;"> -->
    <!-- Sidebar -->
    <!-- <div>
        <div class="card" style="padding:8px;">
            <?php foreach([
                ['profile','Profile & Preferences','user'],
                ['security','Security','shield'],
                ['currency','Currency & Region','globe'],
                ['history','Login History','clock'],
            ] as [$tab,$label,$icon]): ?>
            <button onclick="switchTab('<?= $tab ?>')" id="tab-btn-<?= $tab ?>" class="nav-item" style="width:100%;justify-content:start;margin:0;border-radius:8px;<?= $tab==='profile'?'background:rgba(5,150,105,.1);color:var(--emerald);':'' ?>">
                <i data-feather="<?= $icon ?>" style="width:15px;height:15px;"></i>
                <?= $label ?>
            </button>
            <?php endforeach; ?>
        </div>
    </div> -->

    <!-- Content -->
    <div>
        <!-- Profile Tab -->
        <div id="tab-profile" class="tab-panel">
        <div class="card">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0 0 20px;">Profile & Preferences</h3>
            <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_profile">
            <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding:20px;background:var(--bg);border-radius:12px;">
                <!-- Avatar preview wrapper -->
                <div id="avatar-preview-wrap" style="position:relative;flex-shrink:0;">
                    <?php if (!empty($user['profile_image'])): ?>
                    <img id="avatar-preview" src="<?= UPLOAD_URL . htmlspecialchars($user['profile_image']) ?>" style="width:80px;height:80px;border-radius:16px;object-fit:cover;display:block;">
                    <?php else: ?>
                    <div id="avatar-initials" style="width:80px;height:80px;border-radius:16px;background:linear-gradient(135deg,#059669,#0d9488);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;color:#fff;font-family:'Clash Display',sans-serif;">
                        <?= strtoupper(substr($user['name']??'U',0,1)) ?>
                    </div>
                    <img id="avatar-preview" src="" style="width:80px;height:80px;border-radius:16px;object-fit:cover;display:none;">
                    <?php endif; ?>
                    <!-- Overlay ring shown after pick -->
                    <div id="avatar-ring" style="display:none;position:absolute;inset:0;border-radius:16px;border:2.5px solid #059669;pointer-events:none;"></div>
                </div>
                <div>
                    <div style="font-weight:700;font-size:16px;"><?= htmlspecialchars($user['name']??'') ?></div>
                    <div style="font-size:13px;color:var(--ink-soft);margin-bottom:8px;"><?= htmlspecialchars($user['email']??'') ?></div>
                    <label class="btn btn-outline" style="cursor:pointer;font-size:13px;" id="avatar-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span id="avatar-btn-text">Change Photo</span>
                        <input type="file" name="avatar" id="avatar-input" accept="image/*" style="display:none;" onchange="previewAvatar(this)">
                    </label>
                    <div id="avatar-filename" style="font-size:11px;color:var(--ink-soft);margin-top:6px;display:none;"></div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-input" value="<?= htmlspecialchars($user['name']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Profile Type</label>
                    <select name="profile_type" class="form-input">
                        <?php foreach(['personal','family','business'] as $t): ?>
                        <option value="<?= $t ?>" <?= ($user['profile_type']??'personal')===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Currency</label>
                    <select name="currency_code" class="form-input" onchange="profileUpdateSymbol(this)">
                        <?php foreach($currencies as [$sym,$code,$name]): ?>
                        <option value="<?= $code ?>" data-symbol="<?= $sym ?>" <?= ($user['currency_code']??'USD')===$code?'selected':'' ?>><?= $sym ?> — <?= $name ?> (<?= $code ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Currency Symbol</label>
                    <input type="text" readonly name="currency_symbol" id="profileCurrencySymbol" class="form-input" value="<?= htmlspecialchars($user['currency_symbol']??'$') ?>" style="max-width:90px;" maxlength="5">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Timezone</label>
                    <select name="timezone" class="form-input">
                        <?php foreach($timezones as $tz): ?>
                        <option value="<?= $tz ?>" <?= ($user['timezone']??'UTC')===$tz?'selected':'' ?>><?= $tz ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Profile</button>
            </form>

            <!-- Danger Zone -->
            <div style="margin-top:32px;padding:20px;border:1.5px solid #fecdd3;border-radius:14px;background:#fff5f6;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#e11d48" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span style="font-family:'Clash Display',sans-serif;font-size:15px;font-weight:700;color:#e11d48;">Danger Zone</span>
                </div>
                <p style="font-size:13px;color:#64748b;margin:0 0 14px;">Deactivating your account is <strong>permanent</strong>. All your data, transactions, budgets, and goals will be permanently removed and cannot be recovered.</p>
                <button type="button" class="btn btn-danger" onclick="swalDeactivateAccount()" style="font-size:13px;padding:8px 16px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                    Deactivate My Account
                </button>
            </div>
        </div>
        </div>

        <!-- Security Tab -->
        <div id="tab-security" class="tab-panel" style="display:none;">
        <div class="card">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0 0 20px;">Change Password</h3>
            <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-input" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
            </form>
        </div>
        </div>

        <!-- Currency Tab -->
        <div id="tab-currency" class="tab-panel" style="display:none;">
        <div class="card">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0 0 8px;">Currency & Region</h3>
            <p style="font-size:14px;color:var(--ink-soft);margin-bottom:20px;">⚠️ Changing the currency symbol updates it <strong>everywhere</strong> in the app — all transactions, budgets, goals, and reports.</p>
            <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="source" value="currency">
            <input type="hidden" name="name" value="<?= htmlspecialchars($user['name']??'') ?>">
            <input type="hidden" name="profile_type" value="<?= htmlspecialchars($user['profile_type']??'personal') ?>">
            <input type="hidden" name="timezone" value="<?= htmlspecialchars($user['timezone']??'UTC') ?>">
            <div class="form-group">
                <label class="form-label">Currency</label>
                <select name="currency_code" class="form-input" id="currencySelect" onchange="updateSymbol(this)">
                    <?php foreach($currencies as [$sym,$code,$name]): ?>
                    <option value="<?= $code ?>" data-symbol="<?= $sym ?>" <?= ($user['currency_code']??'USD')===$code?'selected':'' ?>><?= $sym ?> — <?= $name ?> (<?= $code ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Currency Symbol (auto-set, editable)</label>
                <input type="text" name="currency_symbol" id="currencySymbol" class="form-input" value="<?= htmlspecialchars($user['currency_symbol']??'$') ?>" style="max-width:80px;">
            </div>
            <div style="padding:16px;background:var(--emerald-light);border-radius:12px;margin-bottom:20px;">
                <div style="font-size:13px;font-weight:600;color:var(--emerald);">Preview</div>
                <div style="font-family:'Clash Display',sans-serif;font-size:28px;font-weight:700;color:var(--ink);margin-top:4px;">
                    <span id="previewSymbol"><?= htmlspecialchars($user['currency_symbol']??'$') ?></span>1,234.56
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Currency Settings</button>
            </form>
        </div>
        </div>

        <!-- Login History Tab -->
        <div id="tab-history" class="tab-panel" style="display:none;">
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:20px 24px;border-bottom:1px solid var(--border);">
                <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0;">Login History</h3>
            </div>
            <table class="table-styled">
                <thead>
                    <tr><th>Date & Time</th><th>IP Address</th><th>Device</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach($loginHistory as $log): ?>
                    <tr>
                        <td><?= date('M j, Y g:i a', strtotime($log['created_at'])) ?></td>
                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                        <td style="font-size:12px;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(substr($log['device_info']??'',0,80)) ?></td>
                        <td><span class="badge badge-<?= $log['status']==='success'?'green':'red' ?>"><?= ucfirst($log['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>

<script>
// Avatar live preview
function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file  = input.files[0];
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview    = document.getElementById('avatar-preview');
        const initials   = document.getElementById('avatar-initials');
        const ring       = document.getElementById('avatar-ring');
        const btnText    = document.getElementById('avatar-btn-text');
        const filenameEl = document.getElementById('avatar-filename');

        // Show the image, hide initials div (if present)
        preview.src = e.target.result;
        preview.style.display = 'block';
        if (initials) initials.style.display = 'none';

        // Green ring to signal selection
        ring.style.display = 'block';

        // Update button label
        btnText.textContent = 'Change Photo ✓';

        // Show filename below button
        filenameEl.textContent = file.name;
        filenameEl.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

// Sync currency symbol from Profile tab dropdown
function profileUpdateSymbol(sel) {
    const sym = sel.selectedOptions[0].getAttribute('data-symbol') || '$';
    document.getElementById('profileCurrencySymbol').value = sym;
}

// Deactivate account — two-step SweetAlert confirmation
function swalDeactivateAccount() {
    Swal.fire({
        icon: 'warning',
        title: 'Deactivate Account?',
        html: `<p style="font-size:14px;color:#64748b;margin-bottom:16px;">This action is <strong>permanent and irreversible</strong>. All your data will be deleted.</p>
               <p style="font-size:13px;color:#64748b;margin-bottom:8px;">Type <strong>DELETE</strong> below to confirm:</p>
               <input id="swal-confirm-input" class="swal2-input" placeholder="Type DELETE" style="font-family:'Instrument Sans',sans-serif;font-size:14px;letter-spacing:1px;text-transform:uppercase;">`,
        confirmButtonText: 'Permanently Delete Account',
        cancelButtonText: 'Cancel ',
        showCancelButton: true,
        reverseButtons: true,
        focusConfirm: false,
        customClass: {
            popup:         'swal-ff-popup',
            title:         'swal-ff-title',
            htmlContainer: 'swal-ff-html',
            confirmButton: 'swal-ff-confirm',
            cancelButton:  'swal-ff-cancel',
        },
        buttonsStyling: false,
        preConfirm: () => {
            const val = document.getElementById('swal-confirm-input').value.trim().toUpperCase();
            if (val !== 'DELETE') {
                Swal.showValidationMessage('Please type DELETE (all caps) to confirm.');
                return false;
            }
            return val;
        },
    }).then(({ isConfirmed, value }) => {
        if (isConfirmed && value === 'DELETE') {
            const f = document.createElement('form');
            f.method = 'POST';
            f.action = '';
            f.innerHTML = `<input type="hidden" name="action" value="deactivate_account">
                           <input type="hidden" name="confirm_text" value="DELETE">`;
            document.body.appendChild(f);
            f.submit();
        }
    });
}

function switchTab(tab) {
    document.querySelectorAll('.tab-panel').forEach(p => p.style.display = 'none');
    document.getElementById('tab-' + tab).style.display = 'block';
    document.querySelectorAll('[id^=tab-btn-]').forEach(b => {
        b.style.background = '';
        b.style.color = '';
    });
    const btn = document.getElementById('tab-btn-' + tab);
    btn.style.background = 'rgba(5,150,105,.1)';
    btn.style.color = 'var(--emerald)';
}

function updateSymbol(sel) {
    const opt = sel.selectedOptions[0];
    const sym = opt.getAttribute('data-symbol') || '$';
    document.getElementById('currencySymbol').value = sym;
    document.getElementById('previewSymbol').textContent = sym;
}

document.getElementById('currencySymbol').addEventListener('input', function() {
    document.getElementById('previewSymbol').textContent = this.value;
});

// Check URL hash for tab
const hash = window.location.hash.replace('#','') || 'profile';
if (document.getElementById('tab-' + hash)) switchTab(hash);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>