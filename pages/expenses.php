<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Expenses';

// Filters
$filterMonth = $_GET['month'] ?? date('Y-m');
$filterCat = $_GET['cat'] ?? '';
$filterPayment = $_GET['payment'] ?? '';

// Build query
$where = "e.user_id = ?";
$params = [$user['id']];
if ($filterMonth) {
    $where .= " AND DATE_FORMAT(e.date,'%Y-%m') = ?";
    $params[] = $filterMonth;
}
if ($filterCat) {
    $where .= " AND e.category_id = ?";
    $params[] = $filterCat;
}
if ($filterPayment) {
    $where .= " AND e.payment_method = ?";
    $params[] = $filterPayment;
}

$stmt = $db->prepare("
    SELECT e.*, ec.name as cat_name, ec.color as cat_color,
    esc.name as subcat_name, a.name as account_name
    FROM expenses e
    LEFT JOIN expense_categories ec ON e.category_id = ec.id
    LEFT JOIN expense_subcategories esc ON e.subcategory_id = esc.id
    LEFT JOIN accounts a ON e.account_id = a.id
    WHERE $where ORDER BY e.date DESC, e.id DESC
");
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Total for filter
$totalFiltered = array_sum(array_column($expenses,'amount'));

// Categories
$catStmt = $db->prepare("SELECT * FROM expense_categories WHERE user_id=? OR is_default=1 ORDER BY name");
$catStmt->execute([$user['id']]);
$categories = $catStmt->fetchAll();

// Accounts
$accStmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1");
$accStmt->execute([$user['id']]);
$accounts = $accStmt->fetchAll();

$paymentMethods = ['cash','bank_transfer','credit_card','debit_card','mobile_payment','cheque','other'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-size:14px;color:var(--ink-soft);margin:0;">Total this period</h2>
        <div style="font-family:'Clash Display',sans-serif;font-size:32px;font-weight:700;color:var(--rose);">
            <?= formatCurrency($totalFiltered, $currency." ") ?>
        </div>
    </div>
    <button class="btn btn-primary" onclick="resetExpenseForm()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Expense
    </button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;padding:16px 20px;">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
        <div>
            <label class="form-label" style="margin-bottom:4px;">Month</label>
            <input type="month" id="filterMonth" class="form-input" style="width:160px;padding:8px 12px;" value="<?= htmlspecialchars($filterMonth) ?>">
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Category</label>
            <select id="filterCat" class="form-input" style="width:160px;padding:8px 12px;">
                <option value="">All Categories</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $filterCat==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Payment</label>
            <select id="filterPayment" class="form-input" style="width:160px;padding:8px 12px;">
                <option value="">All Methods</option>
                <?php foreach($paymentMethods as $pm): ?>
                <option value="<?= $pm ?>" <?= $filterPayment===$pm?'selected':'' ?>><?= ucwords(str_replace('_',' ',$pm)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-outline" onclick="applyFilters()">Apply</button>
        <button class="btn btn-outline" onclick="window.location.href='expenses.php'">Reset</button>
        <button class="btn btn-outline" onclick="exportCSV()" style="margin-left:auto;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export CSV
        </button>
    </div>
</div>

<!-- Expenses Table -->
<div class="card" style="padding:0;overflow:hidden;">
    <?php if(empty($expenses)): ?>
    <div style="text-align:center;padding:60px 20px;color:var(--ink-soft);">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:auto;display:block;margin-bottom:12px;opacity:.4;"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/></svg>
        <div style="font-size:16px;font-weight:600;margin-bottom:4px;">No expenses found</div>
        <div style="font-size:14px;">Try changing filters or add your first expense.</div>
    </div>
    <?php else: ?>
    <table class="table-styled">
        <thead>
            <tr>
                <th>Description</th>
                <th>Category</th>
                <th>Date</th>
                <th>Account</th>
                <th>Payment</th>
                <th>Amount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($expenses as $exp): ?>
        <tr>
            <td>
                <div style="font-weight:600;"><?= htmlspecialchars($exp['description'] ?? 'Expense') ?></div>
                <?php if($exp['merchant']): ?><div style="font-size:12px;color:var(--ink-soft);">@ <?= htmlspecialchars($exp['merchant']) ?></div><?php endif; ?>
                <?php if($exp['tags']): ?><div style="margin-top:4px;"><?php foreach(explode(',',$exp['tags']) as $tag): ?><span class="badge badge-sky" style="font-size:10px;margin-right:3px;"><?= htmlspecialchars(trim($tag)) ?></span><?php endforeach; ?></div><?php endif; ?>
            </td>
            <td>
                <span style="display:inline-flex;align-items:center;gap:5px;background:<?= htmlspecialchars($exp['cat_color']??'#e2e8f0') ?>22;color:<?= htmlspecialchars($exp['cat_color']??'#64748b') ?>;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                    <?= htmlspecialchars($exp['cat_name'] ?? 'Uncategorized') ?>
                </span>
                <?php if($exp['subcat_name']): ?><div style="font-size:11px;color:var(--ink-soft);margin-top:3px;"><?= htmlspecialchars($exp['subcat_name']) ?></div><?php endif; ?>
            </td>
            <td style="color:var(--ink-soft);"><?= date('M j, Y', strtotime($exp['date'])) ?></td>
            <td style="font-size:13px;"><?= htmlspecialchars($exp['account_name'] ?? '—') ?></td>
            <td>
                <?php if($exp['payment_method']): ?>
                <span class="badge badge-amber" style="font-size:11px;"><?= ucwords(str_replace('_',' ',$exp['payment_method'])) ?></span>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td><span style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;color:var(--rose);"><?= formatCurrency($exp['amount'], $currency." ") ?></span></td>
            <td>
                <div style="display:flex;gap:6px;">
                    <button class="btn btn-outline" style="padding:5px 10px;font-size:12px;" onclick="editExpense(<?= htmlspecialchars(json_encode($exp)) ?>)">Edit</button>
                    <button class="btn btn-danger" style="padding:5px 10px;font-size:12px;" onclick="deleteExpense(<?= $exp['id'] ?>)">Del</button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Add Expense Modal -->
<div class="modal-overlay" id="addExpenseModal">
<div class="modal-box" style="max-width:640px;">
    <button onclick="document.getElementById('addExpenseModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;color:var(--ink-soft);font-size:20px;">&times;</button>
    <div class="modal-title">Add Expense</div>
    <form id="expenseForm">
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
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-input" placeholder="What did you spend on?">
        </div>
        <div class="form-group">
            <label class="form-label">Merchant</label>
            <input type="text" name="merchant" class="form-input" placeholder="Store/merchant name">
        </div>
        <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-input" id="expCatSelect" onchange="loadSubcats(this.value)">
                <option value="">Select category</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="visibility:hidden;" >
            <label class="form-label">Subcategory</label>
            <select name="subcategory_id" class="form-input" id="expSubcatSelect">
                <option value="">Select subcategory</option>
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
                <?php foreach($paymentMethods as $pm): ?>
                <option value="<?= $pm ?>"><?= ucwords(str_replace('_',' ',$pm)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Tags (comma separated)</label>
            <input type="text" name="tags" class="form-input" placeholder="food, work, personal">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-input" rows="2" placeholder="Additional notes..."></textarea>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Location</label>
            <input type="text" name="location" class="form-input" placeholder="Location (optional)">
        </div>
        <!-- Custom Category section -->
        <div style="grid-column:1/-1;padding:12px;background:var(--bg);border-radius:10px;">
            <div style="font-size:13px;font-weight:600;color:var(--ink-mid);margin-bottom:8px;">➕ Add Custom Category</div>
            <div style="display:flex;gap:8px;">
                <input type="text" id="newCatName" class="form-input" placeholder="Category name" style="flex:1;">
                <button type="button" class="btn btn-outline" onclick="addCustomCategory()">Add</button>
            </div>
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:20px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addExpenseModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Save Expense</button>
    </div>
    </form>
</div>
</div>

<script>
function resetExpenseForm() {
    const form = document.getElementById('expenseForm');
    form.reset();
    form.querySelector('[name=action]').value = 'create';
    form.querySelector('[name=id]').value = '';
    form.querySelector('[name=date]').value = '<?= date('Y-m-d') ?>';
    document.getElementById('expSubcatSelect').innerHTML = '<option value="">Select subcategory</option>';
    document.querySelector('#addExpenseModal .modal-title').textContent = 'Add Expense';
    document.getElementById('addExpenseModal').classList.add('open');
}

function applyFilters() {
    const month = document.getElementById('filterMonth').value;
    const cat = document.getElementById('filterCat').value;
    const payment = document.getElementById('filterPayment').value;
    let url = 'expenses.php?';
    if (month) url += 'month=' + month + '&';
    if (cat) url += 'cat=' + cat + '&';
    if (payment) url += 'payment=' + payment;
    window.location.href = url;
}

async function loadSubcats(catId) {
    const sel = document.getElementById('expSubcatSelect');
    sel.innerHTML = '<option value="">Loading...</option>';
    if (!catId) { sel.innerHTML = '<option value="">Select subcategory</option>'; return; }
    const res = await fetch('<?= APP_URL ?>/api/expense_categories.php?action=subcats&cat_id=' + catId);
    const data = await res.json();
    sel.innerHTML = '<option value="">Select subcategory</option>';
    (data.subcats || []).forEach(sc => {
        sel.innerHTML += `<option value="${sc.id}">${sc.name}</option>`;
    });
}

document.getElementById('expenseForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    const data = Object.fromEntries(fd.entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/expenses.php', data);
    if (res.success) {
        Toast('success', data.action === 'update' ? 'Expense updated!' : 'Expense added!');
        setTimeout(() => location.reload(), 800);
    } else {
        Toast('error', res.message || 'Failed to save expense.');
    }
});

function editExpense(exp) {
    const form = document.getElementById('expenseForm');
    form.querySelector('[name=action]').value = 'update';
    form.querySelector('[name=id]').value = exp.id;
    form.querySelector('[name=amount]').value = exp.amount;
    form.querySelector('[name=date]').value = exp.date;
    form.querySelector('[name=description]').value = exp.description || '';
    form.querySelector('[name=merchant]').value = exp.merchant || '';
    form.querySelector('[name=category_id]').value = exp.category_id || '';
    form.querySelector('[name=account_id]').value = exp.account_id || '';
    form.querySelector('[name=payment_method]').value = exp.payment_method || '';
    form.querySelector('[name=tags]').value = exp.tags || '';
    form.querySelector('[name=notes]').value = exp.notes || '';
    form.querySelector('[name=location]').value = exp.location || '';
    if (exp.category_id) loadSubcats(exp.category_id).then(() => {
        form.querySelector('[name=subcategory_id]').value = exp.subcategory_id || '';
    });
    document.querySelector('#addExpenseModal .modal-title').textContent = 'Edit Expense';
    document.getElementById('addExpenseModal').classList.add('open');
}

function deleteExpense(id) {
    confirmDelete('This expense will be permanently deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/expenses.php', { action: 'delete', id });
        if (res.success) { Toast('success', 'Expense deleted!'); setTimeout(() => location.reload(), 800); }
        else Toast('error', res.message);
    });
}

async function addCustomCategory() {
    const name = document.getElementById('newCatName').value.trim();
    if (!name) return;
    const res = await ajaxPost('<?= APP_URL ?>/api/expense_categories.php', { action: 'create', name });
    if (res.success) {
        const sel = document.getElementById('expCatSelect');
        sel.innerHTML += `<option value="${res.id}">${name}</option>`;
        sel.value = res.id;
        document.getElementById('newCatName').value = '';
        Toast('success', 'Category added!');
    }
}

function exportCSV() {
    window.location.href = '<?= APP_URL ?>/api/export.php?type=expenses&month=<?= urlencode($filterMonth) ?>';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>