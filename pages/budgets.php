<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Budgets';

$stmt = $db->prepare("
    SELECT b.*, ec.name as cat_name, ec.color,
    COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.user_id=b.user_id AND (b.category_id IS NULL OR e.category_id=b.category_id) AND e.date>=b.start_date AND e.date<=b.end_date),0) as spent_actual
    FROM budgets b LEFT JOIN expense_categories ec ON b.category_id=ec.id
    WHERE b.user_id=? ORDER BY b.created_at DESC
");
$stmt->execute([$user['id']]);
$budgets = $stmt->fetchAll();

$catStmt = $db->prepare("SELECT * FROM expense_categories WHERE user_id=? OR is_default=1 ORDER BY name");
$catStmt->execute([$user['id']]);
$categories = $catStmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Budget Planning</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Track and manage your spending limits</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addBudgetModal').classList.add('open')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Budget
    </button>
</div>

<?php if(empty($budgets)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <!-- <div style="font-size:48px;margin-bottom:12px;">📊</div> -->
    <h3 style="font-family:'Clash Display',sans-serif;font-size:20px;">No budgets yet</h3>
    <p style="color:var(--ink-soft);">Create budgets to track and limit your spending.</p>
    <button class="btn btn-primary" onclick="document.getElementById('addBudgetModal').classList.add('open')">Create First Budget</button>
</div>
<?php else: ?>

<!-- Stats summary -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <?php
    $totalBudget = array_sum(array_column($budgets,'amount'));
    $totalSpent = array_sum(array_column($budgets,'spent_actual'));
    $totalRemaining = $totalBudget - $totalSpent;
    $overBudget = count(array_filter($budgets, fn($b) => $b['spent_actual'] > $b['amount']));
    ?>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--violet);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Total Budgeted</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;"><?= formatCurrency($totalBudget,$currency." ") ?></div>
    </div>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--rose);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Total Spent</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;color:var(--rose);"><?= formatCurrency($totalSpent,$currency." ") ?></div>
    </div>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--emerald);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Remaining</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;color:<?= $totalRemaining >= 0 ? 'var(--emerald)' : 'var(--rose)' ?>;"><?= formatCurrency(abs($totalRemaining),$currency." ") ?></div>
        <?php if($overBudget > 0): ?><div class="badge badge-red" style="font-size:11px;margin-top:4px;"><?= $overBudget ?> over budget</div><?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;">
<?php foreach($budgets as $b):
    $pct = $b['amount'] > 0 ? min(100, round(($b['spent_actual']/$b['amount'])*100)) : 0;
    $remaining = $b['amount'] - $b['spent_actual'];
    $barColor = $pct >= 100 ? '#e11d48' : ($pct >= 80 ? '#d97706' : '#059669');
    $status = $pct >= 100 ? 'Over Budget' : ($pct >= 80 ? 'Warning' : 'On Track');
    $statusBadge = $pct >= 100 ? 'red' : ($pct >= 80 ? 'amber' : 'green');
?>
<div class="card" style="position:relative;">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:14px;">
        <div>
            <div style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;"><?= htmlspecialchars($b['name']) ?></div>
            <div style="font-size:12px;color:var(--ink-soft);"><?= ucfirst($b['period_type']) ?> budget<?= $b['cat_name'] ? ' · ' . htmlspecialchars($b['cat_name']) : '' ?></div>
        </div>
        <div style="display:flex;gap:6px;align-items:center;">
            <span class="badge badge-<?= $statusBadge ?>"><?= $status ?></span>
            <button onclick="deleteBudget(<?= $b['id'] ?>)" style="background:none;border:none;cursor:pointer;color:var(--rose);padding:4px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
            </button>
        </div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
        <span style="color:var(--ink-soft);">Spent</span>
        <span style="font-weight:700;color:<?= $barColor ?>;"><?= formatCurrency($b['spent_actual'],$currency." ") ?> / <?= formatCurrency($b['amount'],$currency." ") ?></span>
    </div>

    <div class="progress-bar" style="height:10px;margin-bottom:8px;">
        <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>;"></div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ink-soft);">
        <span><?= $pct ?>% used</span>
        <span><?= $remaining >= 0 ? formatCurrency($remaining,$currency." ") . ' remaining' : formatCurrency(abs($remaining),$currency." ") . ' over' ?></span>
    </div>

    <?php if ($b['start_date']): ?>
    <div style="font-size:11px;color:var(--mist);margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
        <?= date('M j', strtotime($b['start_date'])) ?> – <?= date('M j, Y', strtotime($b['end_date'])) ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Add Budget Modal -->
<div class="modal-overlay" id="addBudgetModal">
<div class="modal-box">
    <button onclick="document.getElementById('addBudgetModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title">Create Budget</div>
    <form id="budgetForm">
    <input type="hidden" name="action" value="create">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Budget Name *</label>
            <input type="text" name="name" class="form-input" placeholder="e.g. Monthly Food Budget" required>
        </div>
        <div class="form-group">
            <label class="form-label">Amount *</label>
            <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label class="form-label">Period</label>
            <select name="period_type" class="form-input">
                <option value="monthly">Monthly</option>
                <option value="weekly">Weekly</option>
                <option value="yearly">Yearly</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Category (optional)</label>
            <select name="category_id" class="form-input">
                <option value="">All Categories</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Alert at (%)</label>
            <input type="number" name="alert_at" class="form-input" value="80" min="10" max="100">
        </div>
        <div class="form-group">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-input" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-input" value="<?= date('Y-m-t') ?>">
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addBudgetModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Create Budget</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('budgetForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/budgets.php', data);
    if (res.success) { Toast('success','Budget created!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message || 'Error creating budget.');
});
function deleteBudget(id) {
    confirmDelete('This budget will be deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/budgets.php', {action:'delete', id});
        if (res.success) { Toast('success','Deleted!'); setTimeout(()=>location.reload(),800); }
    });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
