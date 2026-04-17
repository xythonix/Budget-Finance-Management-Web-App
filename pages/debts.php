<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Debt Tracker';

$stmt = $db->prepare("SELECT * FROM liabilities WHERE user_id=? ORDER BY amount DESC");
$stmt->execute([$user['id']]);
$debts = $stmt->fetchAll();
$totalDebt = array_sum(array_column($debts,'amount'));
$totalMonthlyPayment = array_sum(array_column($debts,'monthly_payment'));
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Debt Tracker</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Total debt: <strong style="color:var(--rose);"><?= formatCurrency($totalDebt,$currency." ") ?></strong></p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addDebtModal').classList.add('open')">+ Add Debt</button>
</div>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <div class="stat-card"><div class="accent-line" style="background:var(--rose);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total Debt</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--rose);"><?= formatCurrency($totalDebt,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--amber);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Monthly Payments</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= formatCurrency($totalMonthlyPayment,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--sky);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Active Loans</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= count($debts) ?></div>
    </div>
</div>

<?php if(empty($debts)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <!-- <div style="font-size:48px;margin-bottom:12px;">🎉</div> -->
    <h3 style="font-family:'Clash Display',sans-serif;font-size:20px;">No debts tracked!</h3>
    <p style="color:var(--ink-soft);">Add any loans, credit cards, or other debts to track payoff progress.</p>
    <button class="btn btn-primary" onclick="document.getElementById('addDebtModal').classList.add('open')">Add Debt</button>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;">
<?php foreach($debts as $debt):
    $typeIcons = ['loan'=>'💳','credit_card'=>'💳','mortgage'=>'🏦','other'=>'📋'];
    $icon = $typeIcons[$debt['type']] ?? '📋';
    $monthsToPayoff = ($debt['monthly_payment'] > 0) ? ceil($debt['amount'] / $debt['monthly_payment']) : null;
?>
<div class="card" style="border-left:4px solid var(--rose);min-width:420px;">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:24px;"><?= $icon ?></span>
            <div>
                <div style="font-family:'Clash Display',sans-serif;font-size:17px;font-weight:700;"><?= htmlspecialchars($debt['name']) ?></div>
                <div style="font-size:12px;color:var(--ink-soft);">
                    <?= $debt['lender'] ? htmlspecialchars($debt['lender']) : ucwords(str_replace('_',' ',$debt['type'])) ?>
                </div>
            </div>
        </div>
        <button onclick="deleteDebt(<?= $debt['id'] ?>)" style="background:none;border:none;cursor:pointer;color:var(--rose);padding:4px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
        </button>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
        <div style="padding:10px;background:#fff5f5;border-radius:10px;text-align:center;">
            <div style="font-size:11px;color:var(--ink-soft);">Outstanding</div>
            <div style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;color:var(--rose);"><?= formatCurrency($debt['amount'],$currency." ") ?></div>
        </div>
        <div style="padding:10px;background:var(--bg);border-radius:10px;text-align:center;">
            <div style="font-size:11px;color:var(--ink-soft);">Monthly Payment</div>
            <div style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;"><?= formatCurrency($debt['monthly_payment'],$currency." ") ?></div>
        </div>
    </div>

    <div style="display:flex;gap:12px;font-size:13px;margin-bottom:10px;justify-content:center;">
        <?php if($debt['interest_rate'] > 0): ?>
        <span class="badge badge-red"><?= $debt['interest_rate'] ?>% APR</span>
        <?php endif; ?>
        <?php if($monthsToPayoff): ?>
        <span class="badge badge-amber"><?= $monthsToPayoff ?> months to payoff</span>
        <?php endif; ?>
        <?php if($debt['due_date']): ?>
        <span class="badge badge-sky">Due <?= date('M j, Y', strtotime($debt['due_date'])) ?></span>
        <?php endif; ?>
    </div>

    <?php if($debt['monthly_payment'] > 0 && $totalDebt > 0):
        $pct = min(100, round((1 - $debt['amount']/$debt['amount'])*100));
    ?>
    <button onclick="makePayment(<?= $debt['id'] ?>, '<?= htmlspecialchars($debt['name']) ?>')" class="btn btn-outline" style="width:100%;justify-content:center;font-size:13px;">
        Record Payment
    </button>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Add Debt Modal -->
<div class="modal-overlay" id="addDebtModal">
<div class="modal-box">
    <button onclick="document.getElementById('addDebtModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">Add Debt / Loan</div>
    <form id="debtForm">
    <input type="hidden" name="action" value="create_liability">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Debt Name *</label><input type="text" name="name" class="form-input" placeholder="e.g. Car Loan, Student Loan" required></div>
        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-input">
                <option value="loan">Personal Loan</option><option value="credit_card">Credit Card</option>
                <option value="mortgage">Mortgage</option><option value="other">Other</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Outstanding Amount *</label><input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required></div>
        <div class="form-group"><label class="form-label">Interest Rate (% p.a.)</label><input type="number" name="interest_rate" step="0.01" class="form-input" placeholder="0.00"></div>
        <div class="form-group"><label class="form-label">Monthly Payment</label><input type="number" name="monthly_payment" step="0.01" class="form-input" placeholder="0.00"></div>
        <div class="form-group"><label class="form-label">Lender</label><input type="text" name="lender" class="form-input" placeholder="Bank / Institution"></div>
        <div class="form-group"><label class="form-label">Due/End Date</label><input type="date" name="due_date" class="form-input"></div>
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Notes</label><textarea name="notes" class="form-input" rows="2"></textarea></div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addDebtModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-danger" style="flex:2;">Add Debt</button>
    </div>
    </form>
</div>
</div>

<!-- Record Payment Modal -->
<div class="modal-overlay" id="paymentModal">
<div class="modal-box" style="max-width:380px;">
    <button onclick="document.getElementById('paymentModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title" id="paymentModalTitle">Record Payment</div>
    <form id="paymentForm">
    <input type="hidden" name="action" value="reduce_debt">
    <input type="hidden" name="id" value="">
    <div class="form-group"><label class="form-label">Payment Amount</label><input type="number" name="payment_amount" step="0.01" class="form-input" required placeholder="0.00"></div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('paymentModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Record Payment</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('debtForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/networth.php', data);
    if (res.success) { Toast('success','Debt added!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

document.getElementById('paymentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/debts.php', data);
    if (res.success) { Toast('success','Payment recorded!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

function makePayment(id, name) {
    document.getElementById('paymentForm').querySelector('[name=id]').value = id;
    document.getElementById('paymentModalTitle').textContent = 'Payment for: ' + name;
    document.getElementById('paymentModal').classList.add('open');
}

function deleteDebt(id) {
    confirmDelete('This debt record will be deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/networth.php', {action:'delete_liability', id});
        if (res.success) { Toast('success','Deleted!'); setTimeout(()=>location.reload(),800); }
    });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
