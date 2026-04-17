<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Transfers';

$stmt = $db->prepare("
    SELECT t.*, fa.name as from_name, ta.name as to_name
    FROM transfers t
    JOIN accounts fa ON t.from_account_id = fa.id
    JOIN accounts ta ON t.to_account_id = ta.id
    WHERE t.user_id=? ORDER BY t.date DESC, t.id DESC LIMIT 50
");
$stmt->execute([$user['id']]);
$transfers = $stmt->fetchAll();

$accStmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1");
$accStmt->execute([$user['id']]);
$accounts = $accStmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Transfers</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Move money between your accounts</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('transferModal').classList.add('open')">
        <i data-feather="repeat" style="width:15px;height:15px;"></i> New Transfer
    </button>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <?php if(empty($transfers)): ?>
    <div style="text-align:center;padding:60px;color:var(--ink-soft);">
        <!-- <div style="font-size:48px;margin-bottom:12px;">🔄</div> -->
        <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;">No transfers yet</h3>
        <p>Transfer money between your accounts here.</p>
        <button class="btn btn-primary" onclick="document.getElementById('transferModal').classList.add('open')">Make Transfer</button>
    </div>
    <?php else: ?>
    <table class="table-styled">
        <thead><tr><th>Date</th><th>From</th><th>To</th><th>Amount</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach($transfers as $t): ?>
        <tr>
            <td><?= date('M j, Y', strtotime($t['date'])) ?></td>
            <td><span class="badge badge-red"><?= htmlspecialchars($t['from_name']) ?></span></td>
            <td><span class="badge badge-green"><?= htmlspecialchars($t['to_name']) ?></span></td>
            <td><span style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;"><?= formatCurrency($t['amount'],$currency." ") ?></span></td>
            <td style="color:var(--ink-soft);font-size:13px;"><?= htmlspecialchars($t['notes']??'—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Transfer Modal -->
<div class="modal-overlay" id="transferModal">
<div class="modal-box" style="max-width:460px;">
    <button onclick="document.getElementById('transferModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">New Transfer</div>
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
    <div style="text-align:center;margin:8px 0;color:var(--ink-soft);">
        <i data-feather="arrow-down" style="width:20px;height:20px;"></i>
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
    <div class="form-group"><label class="form-label">Amount *</label><input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required></div>
    <div class="form-group"><label class="form-label">Date</label><input type="date" name="date" class="form-input" value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group"><label class="form-label">Notes</label><input type="text" name="notes" class="form-input" placeholder="Transfer notes"></div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('transferModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Transfer</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('transferForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    data.action = 'transfer';
    const res = await ajaxPost('<?= APP_URL ?>/api/accounts.php', data);
    if (res.success) { Toast('success','Transfer completed!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
