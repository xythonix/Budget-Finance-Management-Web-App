<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Income';

$filterMonth = $_GET['month'] ?? date('Y-m');

$stmt = $db->prepare("
    SELECT i.*, ic.name as cat_name, ic.color as cat_color, a.name as account_name
    FROM income i
    LEFT JOIN income_categories ic ON i.category_id = ic.id
    LEFT JOIN accounts a ON i.account_id = a.id
    WHERE i.user_id = ? AND DATE_FORMAT(i.date,'%Y-%m') = ?
    ORDER BY i.date DESC
");
$stmt->execute([$user['id'], $filterMonth]);
$incomes = $stmt->fetchAll();
$totalIncome = array_sum(array_column($incomes, 'amount'));

$catStmt = $db->prepare("SELECT * FROM income_categories WHERE user_id=? OR is_default=1 ORDER BY name");
$catStmt->execute([$user['id']]);
$categories = $catStmt->fetchAll();

$accStmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1");
$accStmt->execute([$user['id']]);
$accounts = $accStmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-size:14px;color:var(--ink-soft);margin:0;">Total Income</h2>
        <div style="font-family:'Clash Display',sans-serif;font-size:32px;font-weight:700;color:var(--emerald);">
            <?= formatCurrency($totalIncome, $currency." " ) ?>
        </div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addIncomeModal').classList.add('open')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Income
    </button>
</div>

<!-- Month filter -->
<div class="card" style="margin-bottom:20px;padding:14px 20px;">
    <div style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;">
        <div>
            <label class="form-label" style="margin-bottom:4px;">Month</label>
            <input type="month" id="filterMonth" class="form-input" style="width:160px;padding:8px 12px;" value="<?= htmlspecialchars($filterMonth) ?>">
        </div>
        <button class="btn btn-outline" onclick="window.location.href='income.php?month='+document.getElementById('filterMonth').value">Apply</button>
        <button class="btn btn-outline" onclick="exportCSV()" style="margin-left:auto;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export CSV
        </button>
    </div>
</div>

<!-- Income breakdown by source -->
<?php if(!empty($incomes)):
    $byCat = [];
    foreach($incomes as $inc) {
        $key = $inc['cat_name'] ?? 'Other';
        $byCat[$key] = ($byCat[$key] ?? 0) + $inc['amount'];
    }
    arsort($byCat);
?>
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
<?php foreach($byCat as $catName => $total): ?>
<div class="stat-card" style="flex:1;min-width:160px;padding:14px 18px;">
    <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;"><?= htmlspecialchars($catName) ?></div>
    <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;color:var(--emerald);"><?= formatCurrency($total,$currency." ") ?></div>
    <div style="font-size:11px;color:var(--ink-soft);margin-top:2px;"><?= $totalIncome > 0 ? round(($total/$totalIncome)*100) : 0 ?>%</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="padding:0;overflow:hidden;">
    <?php if(empty($incomes)): ?>
    <div style="text-align:center;padding:60px;color:var(--ink-soft);">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:auto;display:block;margin-bottom:12px;opacity:.4;"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        No income recorded for this month.
    </div>
    <?php else: ?>
    <table class="table-styled">
        <thead>
            <tr>
                <th>Source</th>
                <th>Category</th>
                <th>Date</th>
                <th>Account</th>
                <th>Recurring</th>
                <th>Amount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($incomes as $inc): ?>
        <tr>
            <td>
                <div style="font-weight:600;"><?= htmlspecialchars($inc['source'] ?? 'Income') ?></div>
                <?php if($inc['description']): ?><div style="font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($inc['description']) ?></div><?php endif; ?>
            </td>
            <td>
                <span style="background:<?= htmlspecialchars($inc['cat_color']??'#d1fae5') ?>33;color:<?= htmlspecialchars($inc['cat_color']??'#059669') ?>;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                    <?= htmlspecialchars($inc['cat_name'] ?? 'Other') ?>
                </span>
            </td>
            <td style="color:var(--ink-soft);"><?= date('M j, Y', strtotime($inc['date'])) ?></td>
            <td><?= htmlspecialchars($inc['account_name'] ?? '—') ?></td>
            <td><?= $inc['is_recurring'] ? '<span class="badge badge-violet" style="font-size:11px;">'.ucfirst($inc['recurring_type']).'</span>' : '—' ?></td>
            <td><span style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;color:var(--emerald);">+<?= formatCurrency($inc['amount'],$currency." ") ?></span></td>
            <td>
                <div style="display:flex;gap:6px;">
                    <button class="btn btn-outline" style="padding:5px 10px;font-size:12px;" onclick="editIncome(<?= htmlspecialchars(json_encode($inc)) ?>)">Edit</button>
                    <button class="btn btn-danger" style="padding:5px 10px;font-size:12px;" onclick="deleteIncome(<?= $inc['id'] ?>)">Del</button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Add Income Modal -->
<div class="modal-overlay" id="addIncomeModal">
<div class="modal-box">
    <button onclick="document.getElementById('addIncomeModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title">Add Income</div>
    <form id="incomeForm">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="id" value="">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
            <label class="form-label">Amount *</label>
            <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label class="form-label">Date *</label>
            <input type="date" name="date" class="form-input" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Source *</label>
            <input type="text" name="source" class="form-input" placeholder="Company / Client name" required>
        </div>
        <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-input">
                <option value="">Select category</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Account</label>
            <select name="account_id" class="form-input">
                <option value="">Select account</option>
                <?php foreach($accounts as $acc): ?>
                <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-input">
                <option value="">Select method</option>
                <?php foreach(['cash','bank_transfer','cheque','mobile_payment','other'] as $pm): ?>
                <option value="<?= $pm ?>"><?= ucwords(str_replace('_',' ',$pm)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Is Recurring?</label>
            <div style="display:flex;gap:12px;align-items:center;">
                <label style="display:flex;gap:6px;align-items:center;font-size:14px;">
                    <input type="checkbox" name="is_recurring" value="1" id="isRecurring" onchange="toggleRecurring(this)" style="accent-color:var(--emerald);"> Yes, this is recurring
                </label>
            </div>
        </div>
        <div id="recurringFields" style="display:none;grid-column:1/-1;display:none;gap:14px;grid-template-columns:1fr 1fr;">
            <div class="form-group">
                <label class="form-label">Recurring Type</label>
                <select name="recurring_type" class="form-input">
                    <option value="monthly">Monthly</option>
                    <option value="weekly">Weekly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="recurring_end_date" class="form-input">
            </div>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Notes</label>
            <textarea name="description" class="form-input" rows="2" placeholder="Notes..."></textarea>
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addIncomeModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Save Income</button>
    </div>
    </form>
</div>
</div>

<script>
function toggleRecurring(el) {
    document.getElementById('recurringFields').style.display = el.checked ? 'grid' : 'none';
}
document.getElementById('incomeForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/income.php', data);
    if (res.success) {
        Toast('success', 'Income saved!');
        setTimeout(() => location.reload(), 800);
    } else Toast('error', res.message || 'Error saving income.');
});
function editIncome(inc) {
    const form = document.getElementById('incomeForm');
    form.querySelector('[name=action]').value = 'update';
    form.querySelector('[name=id]').value = inc.id;
    form.querySelector('[name=amount]').value = inc.amount;
    form.querySelector('[name=date]').value = inc.date;
    form.querySelector('[name=source]').value = inc.source || '';
    form.querySelector('[name=category_id]').value = inc.category_id || '';
    form.querySelector('[name=account_id]').value = inc.account_id || '';
    form.querySelector('[name=payment_method]').value = inc.payment_method || '';
    form.querySelector('[name=description]').value = inc.description || '';
    document.querySelector('#addIncomeModal .modal-title').textContent = 'Edit Income';
    document.getElementById('addIncomeModal').classList.add('open');
}
function deleteIncome(id) {
    confirmDelete('This income record will be permanently deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/income.php', { action: 'delete', id });
        if (res.success) { Toast('success', 'Deleted!'); setTimeout(() => location.reload(), 800); }
        else Toast('error', res.message);
    });
}
function exportCSV() {
    window.location.href = '<?= APP_URL ?>/api/export.php?type=income&month=<?= urlencode($filterMonth) ?>';
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
