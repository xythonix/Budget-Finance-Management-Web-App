<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Accounts';

$stmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1 ORDER BY created_at ASC");
$stmt->execute([$user['id']]);
$accounts = $stmt->fetchAll();
$totalBalance = array_sum(array_column($accounts, 'balance'));

$typeIcons = ['cash'=>'💵','bank'=>'🏦','credit_card'=>'💳','paypal'=>'🅿️','crypto'=>'₿','investment'=>'📈','other'=>'💰'];
$typeColors = ['cash'=>'#059669','bank'=>'#3b82f6','credit_card'=>'#e11d48','paypal'=>'#003087','crypto'=>'#f59e0b','investment'=>'#8b5cf6','other'=>'#64748b'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-size:14px;color:var(--ink-soft);margin:0;">Total Balance</h2>
        <div style="font-family:'Clash Display',sans-serif;font-size:26px;font-weight:900;color:var(--ink);"><?= formatCurrency($totalBalance,$currency." ") ?></div>
    </div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-outline" onclick="document.getElementById('transferModal').classList.add('open')">
            <i data-feather="repeat" style="width:15px;height:15px;"></i> Transfer
        </button>
        <button class="btn btn-primary" onclick="document.getElementById('addAccountModal').classList.add('open')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Account
        </button>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;margin-bottom:28px;">
<?php foreach($accounts as $acc):
    $icon = $typeIcons[$acc['type']] ?? '💰';
    $color = $acc['color'] ?? $typeColors[$acc['type']] ?? '#6b7280';
    // Recent txns for account
    $stmt2 = $db->prepare("(SELECT 'expense' t,amount,date FROM expenses WHERE account_id=? ORDER BY date DESC LIMIT 3) UNION (SELECT 'income',amount,date FROM income WHERE account_id=? ORDER BY date DESC LIMIT 3) ORDER BY date DESC LIMIT 5");
    $stmt2->execute([$acc['id'],$acc['id']]);
    $recentTx = $stmt2->fetchAll();
?>
<div class="card" style="border-top:4px solid <?= htmlspecialchars($color) ?>;max-height:fit-content !important;">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:16px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="width:48px;height:48px;background:<?= htmlspecialchars($color) ?>22;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;"><?= $icon ?></div>
            <div>
                <div style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;"><?= htmlspecialchars($acc['name']) ?></div>
                <div style="font-size:12px;color:var(--ink-soft);"><?= ucwords(str_replace('_',' ',$acc['type'])) ?></div>
            </div>
        </div>
        <div style="display:flex;gap:6px;">
            <button onclick="editAccount(<?= htmlspecialchars(json_encode($acc)) ?>)" style="background:none;border:1px solid var(--border);cursor:pointer;border-radius:8px;padding:5px 8px;color:var(--ink-mid);">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </button>
            <button onclick="deleteAccount(<?= $acc['id'] ?>)" style="background:none;border:1px solid var(--border);cursor:pointer;border-radius:8px;padding:5px 8px;color:var(--rose);">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
            </button>
        </div>
    </div>
    <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:900;color:<?= $acc['balance'] >= 0 ? 'var(--ink)' : 'var(--rose)' ?>;margin-bottom:12px;">
        <?= formatCurrency($acc['balance'], $currency." ") ?>
    </div>
    <?php if (!empty($recentTx)): ?>
    <div style="border-top:1px solid var(--border);padding-top:12px;">
        <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.7px;color:var(--ink-soft);margin-bottom:8px;">Recent</div>
        <?php foreach($recentTx as $tx): ?>
        <div style="display:flex;justify-content:space-between;font-size:13px;padding:3px 0;">
            <span style="color:var(--ink-soft);"><?= date('M j', strtotime($tx['date'])) ?></span>
            <span style="font-weight:600;color:<?= $tx['t']==='income'?'var(--emerald)':'var(--rose)' ?>;">
                <?= $tx['t']==='income'?'+':'-' ?><?= formatCurrency($tx['amount'],$currency." ") ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<?php if(empty($accounts)): ?>
<div class="card" style="text-align:center;padding:60px;grid-column:1/-1;">
    <!-- <div style="font-size:48px;margin-bottom:12px;">🏦</div> -->
    <h3 style="font-family:'Clash Display',sans-serif;">No accounts yet</h3>
    <p style="color:var(--ink-soft);">Add your first account to start tracking finances.</p>
    <button class="btn btn-primary" onclick="document.getElementById('addAccountModal').classList.add('open')">Add Account</button>
</div>
<?php endif; ?>
</div>

<!-- Add Account Modal -->
<div class="modal-overlay" id="addAccountModal">
<div class="modal-box">
    <button onclick="document.getElementById('addAccountModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title" id="accountModalTitle">Add Account</div>
    <form id="accountForm">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="id" value="">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Account Name *</label>
            <input type="text" name="name" class="form-input" placeholder="e.g. My Savings Account" required>
        </div>
        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-input">
                <option value="cash">💵 Cash</option>
                <option value="bank">🏦 Bank Account</option>
                <option value="credit_card">💳 Credit Card</option>
                <option value="paypal">🅿️ PayPal</option>
                <option value="crypto">₿ Crypto Wallet</option>
                <option value="investment">📈 Investment</option>
                <option value="other">💰 Other</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Initial Balance</label>
            <input type="number" name="initial_balance" step="0.01" class="form-input" placeholder="0.00">
        </div>
        <div class="form-group">
            <label class="form-label">Color</label>
            <input type="color" name="color" class="form-input" value="#059669" style="padding:4px;height:42px;">
        </div>
        <div class="form-group">
            <label class="form-label">Notes</label>
            <input type="text" name="notes" class="form-input" placeholder="Optional notes">
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addAccountModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Save Account</button>
    </div>
    </form>
</div>
</div>

<!-- Transfer Modal -->
<div class="modal-overlay" id="transferModal">
<div class="modal-box">
    <button onclick="document.getElementById('transferModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title">Transfer Between Accounts</div>
    <form id="transferForm">
    <div class="form-group">
        <label class="form-label">From Account *</label>
        <select name="from_account_id" class="form-input" required>
            <option value="">Select account</option>
            <?php foreach($accounts as $acc): ?>
            <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?> (<?= formatCurrency($acc['balance'],$currency." ") ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">To Account *</label>
        <select name="to_account_id" class="form-input" required>
            <option value="">Select account</option>
            <?php foreach($accounts as $acc): ?>
            <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Amount *</label>
        <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
    </div>
    <div class="form-group">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-input" value="<?= date('Y-m-d') ?>">
    </div>
    <div class="form-group">
        <label class="form-label">Notes</label>
        <input type="text" name="notes" class="form-input" placeholder="Transfer notes">
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('transferModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Transfer</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('accountForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/accounts.php', data);
    if (res.success) { Toast('success', res.message); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

document.getElementById('transferForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    data.action = 'transfer';
    const res = await ajaxPost('<?= APP_URL ?>/api/accounts.php', data);
    if (res.success) { Toast('success','Transfer done!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

function editAccount(acc) {
    const form = document.getElementById('accountForm');
    form.querySelector('[name=action]').value = 'update';
    form.querySelector('[name=id]').value = acc.id;
    form.querySelector('[name=name]').value = acc.name;
    form.querySelector('[name=type]').value = acc.type;
    form.querySelector('[name=initial_balance]').value = acc.initial_balance || '';
    form.querySelector('[name=color]').value = acc.color || '#059669';
    form.querySelector('[name=notes]').value = acc.notes || '';
    document.getElementById('accountModalTitle').textContent = 'Edit Account';
    document.getElementById('addAccountModal').classList.add('open');
}

function deleteAccount(id) {
    confirmDelete('All transactions for this account will be unlinked.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/accounts.php', {action:'delete', id});
        if (res.success) { Toast('success','Account deleted.'); setTimeout(()=>location.reload(),800); }
        else Toast('error', res.message);
    });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
