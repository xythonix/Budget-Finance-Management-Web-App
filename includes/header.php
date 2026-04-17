<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?><?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Instrument+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <style>
        :root {
            --emerald: #059669;
            --emerald-light: #d1fae5;
            --emerald-mid: #a7f3d0;
            --rose: #e11d48;
            --rose-light: #ffe4e6;
            --amber: #d97706;
            --amber-light: #fef3c7;
            --violet: #7c3aed;
            --violet-light: #ede9fe;
            --sky: #0284c7;
            --sky-light: #e0f2fe;
            --ink: #0f172a;
            --ink-mid: #334155;
            --ink-soft: #64748b;
            --mist: #94a3b8;
            --border: #e2e8f0;
            --bg: #f8fafc;
            --card: #ffffff;
            --sidebar-w: 260px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Instrument Sans', sans-serif;
            background: var(--bg);
            color: var(--ink);
            margin: 0;
        }
        h1, h2, h3, .font-display {
            font-family: 'Clash Display', sans-serif;
        }
        .sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            background: var(--ink);
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 50;
            transition: transform .3s ease;
            overflow: hidden;
        }
        .sidebar-logo {
            padding: 24px 24px 16px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-logo span {
            font-family: 'Clash Display', sans-serif;
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.5px;
        }
        .sidebar-logo .dot {
            color: #34d399;
        }
        .nav-section {
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: rgba(255,255,255,.3);
            margin-top: 8px;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            margin: 2px 8px;
            border-radius: 10px;
            color: rgba(255,255,255,.65);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all .2s;
        }
        .nav-item:hover {
            background: rgba(255,255,255,.08);
            color: #fff;
        }
        .nav-item.active {
            background: linear-gradient(135deg, #059669, #047857);
            color: #fff;
            box-shadow: 0 4px 12px rgba(5,150,105,.4);
        }
        .nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
        .sidebar-footer {
            flex-shrink: 0;
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,.08);
        }
        .main-content {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
        }
        .topbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 0 28px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .page-content { padding: 28px; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            transition: box-shadow .2s;
        }
        .card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.06); }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px 24px;
            position: relative;
            overflow: hidden;
        }
        .stat-card .accent-line {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: 16px 16px 0 0;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-green { background: var(--emerald-light); color: var(--emerald); }
        .badge-red { background: var(--rose-light); color: var(--rose); }
        .badge-amber { background: var(--amber-light); color: var(--amber); }
        .badge-violet { background: var(--violet-light); color: var(--violet); }
        .badge-sky { background: var(--sky-light); color: var(--sky); }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all .2s;
            font-family: 'Instrument Sans', sans-serif;
        }
        .btn-primary {
            background: var(--emerald);
            color: #fff;
        }
        .btn-primary:hover { background: #047857; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(5,150,105,.35); }
        .btn-outline {
            background: transparent;
            border: 1.5px solid var(--border);
            color: var(--ink-mid);
        }
        .btn-outline:hover { border-color: var(--emerald); color: var(--emerald); }
        .btn-danger { background: var(--rose); color: #fff; }
        .btn-danger:hover { background: #be123c; }
        .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Instrument Sans', sans-serif;
            color: var(--ink);
            background: #fff;
            transition: border-color .2s;
            outline: none;
        }
        .form-input:focus { border-color: var(--emerald); box-shadow: 0 0 0 3px rgba(5,150,105,.1); }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink-mid);
            margin-bottom: 6px;
        }
        .form-group { margin-bottom: 16px; }
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15,23,42,.5);
            backdrop-filter: blur(4px);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: #fff;
            border-radius: 20px;
            padding: 28px;
            width: 95%;
            max-width: 560px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: modalIn .25s ease;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: translateY(20px) scale(.97); }
            to { opacity: 1; transform: none; }
        }
        .modal-title {
            font-family: 'Clash Display', sans-serif;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--ink);
        }
        .progress-bar {
            height: 8px;
            background: var(--border);
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width .5s ease;
        }
        .table-styled { width: 100%; border-collapse: collapse; }
        .table-styled thead th {
            text-align: left;
            padding: 12px 16px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: var(--ink-soft);
            background: var(--bg);
            border-bottom: 1px solid var(--border);
        }
        .table-styled tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }
        .table-styled tbody tr:hover { background: var(--bg); }
        .table-styled tbody tr:last-child td { border-bottom: none; }
        .income-dot { color: var(--emerald); }
        .expense-dot { color: var(--rose); }
        .notification-dot {
            width: 8px; height: 8px;
            background: var(--rose);
            border-radius: 50%;
            position: absolute;
            top: 8px; right: 8px;
        }
        .sidebar-mobile-toggle {
            display: none;
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: none; }
            .main-content { margin-left: 0; }
            .sidebar-mobile-toggle { display: flex; }
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--mist); }
        /* Pulse animation */
        @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .5; } }
        .animate-pulse { animation: pulse 2s infinite; }
        /* Health score ring */
        .health-ring { 
            width: 80px; height: 80px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Clash Display', sans-serif;
            font-size: 22px; font-weight: 700;
            position: relative;
        }
    </style>
</head>
<body>
<?php
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$stats = getDashboardStats($user['id'] ?? 0);
$notifications = getUnreadNotifications($user['id'] ?? 0);
$currency = $user['currency_symbol'] ?? '$';
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:36px;height:36px;background:linear-gradient(135deg,#059669,#0d9488);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
            </div>
            <span>Finance<span class="dot">Flow</span></span>
        </div>
        <p class="text-muted my-0 ml-12 text-start" style="color:#fff;font-size:15px;">by Xythonix</p>
    </div>
    <div style="padding:8px;overflow-y:auto;flex:1;min-height:0;">
        <div class="nav-section">Main</div>
        <a href="<?= APP_URL ?>/dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <i data-feather="grid"></i> Dashboard
        </a>
        <a href="<?= APP_URL ?>/pages/accounts.php" class="nav-item <?= $currentPage === 'accounts' ? 'active' : '' ?>">
            <i data-feather="credit-card"></i> Accounts
        </a>
        <div class="nav-section">Transactions</div>
        <a href="<?= APP_URL ?>/pages/income.php" class="nav-item <?= $currentPage === 'income' ? 'active' : '' ?>">
            <i data-feather="trending-up"></i> Income
        </a>
        <a href="<?= APP_URL ?>/pages/expenses.php" class="nav-item <?= $currentPage === 'expenses' ? 'active' : '' ?>">
            <i data-feather="trending-down"></i> Expenses
        </a>
        <a href="<?= APP_URL ?>/pages/transfers.php" class="nav-item <?= $currentPage === 'transfers' ? 'active' : '' ?>">
            <i data-feather="repeat"></i> Transfers
        </a>
        <a href="<?= APP_URL ?>/pages/calendar.php" class="nav-item <?= $currentPage === 'calendar' ? 'active' : '' ?>">
            <i data-feather="calendar"></i> Calendar
        </a>
        <div class="nav-section">Planning</div>
        <a href="<?= APP_URL ?>/pages/budgets.php" class="nav-item <?= $currentPage === 'budgets' ? 'active' : '' ?>">
            <i data-feather="pie-chart"></i> Budgets
        </a>
        <a href="<?= APP_URL ?>/pages/savings.php" class="nav-item <?= $currentPage === 'savings' ? 'active' : '' ?>">
            <i data-feather="target"></i> Savings Goals
        </a>
        <a href="<?= APP_URL ?>/pages/bills.php" class="nav-item <?= $currentPage === 'bills' ? 'active' : '' ?>">
            <i data-feather="file-text"></i> Bills & Subscriptions
        </a>
        <div class="nav-section">Wealth</div>
        <a href="<?= APP_URL ?>/pages/networth.php" class="nav-item <?= $currentPage === 'networth' ? 'active' : '' ?>">
            <i data-feather="bar-chart-2"></i> Net Worth
        </a>
        <a href="<?= APP_URL ?>/pages/investments.php" class="nav-item <?= $currentPage === 'investments' ? 'active' : '' ?>">
            <i data-feather="activity"></i> Investments
        </a>
        <a href="<?= APP_URL ?>/pages/debts.php" class="nav-item <?= $currentPage === 'debts' ? 'active' : '' ?>">
            <i data-feather="alert-circle"></i> Debt Tracker
        </a>
        <div class="nav-section">Insights</div>
        <a href="<?= APP_URL ?>/pages/reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
            <i data-feather="bar-chart"></i> Reports
        </a>
        <a href="<?= APP_URL ?>/pages/search.php" class="nav-item <?= $currentPage === 'search' ? 'active' : '' ?>">
            <i data-feather="search"></i> Search
        </a>
    </div>
    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/pages/settings.php" class="nav-item <?= $currentPage === 'settings' ? 'active' : '' ?>" style="margin:0;">
            <i data-feather="settings"></i> Settings
        </a>
        <a href="<?= APP_URL ?>/logout.php" class="nav-item" style="margin:5px 0px;color:rgba(255,100,100,.7);" onclick="return swalConfirmLogout(event, this.href)">
            <i data-feather="log-out"></i> Logout
        </a>
    </div>
</aside>

<!-- Main Content -->
<div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:16px;">
            <button class="sidebar-mobile-toggle btn btn-outline" onclick="document.getElementById('sidebar').classList.toggle('open')">
                <i data-feather="menu"></i>
            </button>
            <div>
                <div style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;color:var(--ink);">
                    <?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard' ?>
                </div>
                <div style="font-size:12px;color:var(--ink-soft);"><?= date('l, F j, Y') ?></div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <!-- Notifications -->
            <div style="position:relative;">
                <button id="notif-btn" style="width:40px;height:40px;border-radius:10px;border:1.5px solid var(--border);background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--ink-mid);">
                    <i data-feather="bell" style="width:18px;height:18px;"></i>
                    <?php if (count($notifications) > 0): ?>
                    <span class="notification-dot"></span>
                    <?php endif; ?>
                </button>
                <div id="notif-dropdown" style="display:none;position:absolute;right:0;top:48px;width:320px;background:#fff;border:1px solid var(--border);border-radius:16px;box-shadow:0 8px 30px rgba(0,0,0,.12);z-index:200;overflow:hidden;">
                    <div style="padding:16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-weight:700;font-family:'Clash Display',sans-serif;">Notifications</span>
                        <a href="#" onclick="markAllRead()" style="font-size:12px;color:var(--emerald);">Mark all read</a>
                    </div>
                    <div style="max-height:320px;overflow-y:auto;">
                        <?php foreach ($notifications as $notif): ?>
                        <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;gap:12px;align-items:start;">
                            <div style="width:8px;height:8px;background:var(--emerald);border-radius:50%;margin-top:6px;flex-shrink:0;"></div>
                            <div>
                                <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($notif['title']) ?></div>
                                <div style="font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($notif['message']) ?></div>
                                <div style="font-size:11px;color:var(--mist);margin-top:4px;"><?= date('M j, g:i a', strtotime($notif['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($notifications)): ?>
                        <div style="padding:24px;text-align:center;color:var(--ink-soft);font-size:14px;">
                            <i data-feather="check-circle" style="margin-bottom:8px;display:block;margin:auto;width:32px;height:32px;color:var(--emerald);"></i>
                            All caught up!
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- User avatar -->
            <a href="<?= APP_URL ?>/pages/settings.php" style="display:flex;align-items:center;gap:10px;text-decoration:none;padding:6px 12px;border-radius:10px;border:1.5px solid var(--border);background:#fff;">
                <?php if (!empty($user['profile_image']) && file_exists(UPLOAD_PATH . $user['profile_image'])): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($user['profile_image']) ?>" style="width:28px;height:28px;border-radius:8px;object-fit:cover;">
                <?php else: ?>
                <div style="width:28px;height:28px;border-radius:8px;background:linear-gradient(135deg,var(--emerald),#0d9488);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
                <?php endif; ?>
                <span style="font-size:14px;font-weight:600;color:var(--ink);"><?= htmlspecialchars(explode(' ', $user['name'] ?? 'User')[0]) ?></span>
            </a>
        </div>
    </header>
    <div class="page-content">

<script>
// ── SweetAlert2 helpers ────────────────────────────────────────────────────

// Shared base config styled to match FinanceFlow
const _swalBase = {
    customClass: {
        popup:         'swal-ff-popup',
        title:         'swal-ff-title',
        htmlContainer: 'swal-ff-html',
        confirmButton: 'swal-ff-confirm',
        cancelButton:  'swal-ff-cancel',
        icon:          'swal-ff-icon',
    },
    buttonsStyling: false,
};

// 1. Logout confirmation (replaces: confirm('Log out?'))
function swalConfirmLogout(e, href) {
    e.preventDefault();
    Swal.fire({
        ..._swalBase,
        icon:               'question',
        title:              'Log out?',
        text:               'You will be returned to the login screen.',
        confirmButtonText:  'Yes, log out',
        cancelButtonText:   'Cancel',
        showCancelButton:   true,
        reverseButtons:     true,
    }).then(({ isConfirmed }) => {
        if (isConfirmed) window.location.href = href;
    });
    return false; // prevent native navigation
}

// 2. Generic delete / danger confirm (use anywhere in child pages)
//    Usage: confirmDelete('Delete this transaction?', () => { /* your delete logic */ })
function confirmDelete(message, onConfirm, title = 'Are you sure?') {
    Swal.fire({
        ..._swalBase,
        icon:               'warning',
        title:              title,
        text:               message,
        confirmButtonText:  'Yes, delete',
        cancelButtonText:   'Cancel',
        showCancelButton:   true,
        reverseButtons:     true,
    }).then(({ isConfirmed }) => {
        if (isConfirmed) onConfirm();
    });
}

// 3. Success toast  (replaces: alert('Saved!') style feedback)
//    Usage: swalToast('Transaction saved!')  or  swalToast('Deleted', 'error')
function swalToast(message, icon = 'success') {
    Swal.mixin({
        toast:            true,
        position:         'top-end',
        showConfirmButton: false,
        timer:            3000,
        timerProgressBar: true,
        customClass: {
            popup: 'swal-ff-toast',
        },
    }).fire({ icon, title: message });
}

// 4. Info / alert  (replaces: alert('Some message'))
//    Usage: swalAlert('Budget limit reached!', 'warning')
function swalAlert(message, icon = 'info', title = '') {
    Swal.fire({
        ..._swalBase,
        icon,
        title:       title || (icon === 'error' ? 'Error' : icon === 'warning' ? 'Warning' : 'Notice'),
        text:        message,
        confirmButtonText: 'OK',
    });
}
</script>

<style>
/* ── SweetAlert2 FinanceFlow skin ──────────────────────────────────────── */
.swal-ff-popup {
    border-radius: 20px !important;
    font-family: 'Instrument Sans', sans-serif !important;
    padding: 28px !important;
}
.swal-ff-title {
    font-family: 'Clash Display', sans-serif !important;
    font-size: 20px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
}
.swal-ff-html {
    font-size: 14px !important;
    color: #64748b !important;
}
.swal-ff-confirm {
    background: #059669 !important;
    color: #fff !important;
    border: none !important;
    border-radius: 10px !important;
    padding: 9px 20px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    font-family: 'Instrument Sans', sans-serif !important;
    cursor: pointer;
    transition: background .2s, transform .2s;
}
.swal-ff-confirm:hover  { background: #047857 !important; transform: translateY(-1px); }
/* Danger confirm button (warning / error dialogs) */
.swal2-icon-warning ~ .swal2-actions .swal-ff-confirm,
.swal2-icon-error   ~ .swal2-actions .swal-ff-confirm {
    background: #e11d48 !important;
}
.swal2-icon-warning ~ .swal2-actions .swal-ff-confirm:hover,
.swal2-icon-error   ~ .swal2-actions .swal-ff-confirm:hover {
    background: #be123c !important;
}
.swal-ff-cancel {
    background: transparent !important;
    color: #64748b !important;
    border: 1.5px solid #e2e8f0 !important;
    border-radius: 10px !important;
    padding: 9px 20px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    font-family: 'Instrument Sans', sans-serif !important;
    cursor: pointer;
    transition: border-color .2s, color .2s;
}
.swal-ff-cancel:hover { border-color: #059669 !important; color: #059669 !important; }
.swal-ff-toast { border-radius: 12px !important; font-family: 'Instrument Sans', sans-serif !important; }
</style>