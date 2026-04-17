<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Bills & Subscriptions';

// ── Inline AJAX handler ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? '';
    $id     = intval($input['id'] ?? 0);
    try {

        // ── MARK PAID: update bill + insert expense + deduct account balance ──
        if ($action === 'mark_paid') {

            // Fetch bill (security: must belong to this user)
            $billStmt = $db->prepare("SELECT * FROM bills WHERE id=? AND user_id=?");
            $billStmt->execute([$id, $user['id']]);
            $bill = $billStmt->fetch(PDO::FETCH_ASSOC);

            if (!$bill) {
                echo json_encode(['success' => false, 'message' => 'Bill not found.']);
                exit;
            }

            // Find best-match expense category: prefer "Bills & Utilities", fall back to any
            $catStmt = $db->prepare(
                "SELECT id FROM expense_categories
                 WHERE (name LIKE '%Bills%' OR name LIKE '%Utilit%')
                   AND (user_id = ? OR is_default = 1)
                 ORDER BY is_default DESC LIMIT 1"
            );
            $catStmt->execute([$user['id']]);
            $catRow     = $catStmt->fetch(PDO::FETCH_ASSOC);
            $categoryId = $catRow ? $catRow['id'] : null;

            $db->beginTransaction();

            // 1. Mark bill as paid
            $db->prepare("UPDATE bills SET status='paid' WHERE id=? AND user_id=?")
               ->execute([$id, $user['id']]);

            // 2. Insert expense record
            $db->prepare("
                INSERT INTO expenses
                    (user_id, account_id, category_id, amount, description,
                     date, payment_method, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ")->execute([
                $user['id'],
                $bill['account_id'] ?: null,
                $categoryId,
                $bill['amount'],
                $bill['name'],
                date('Y-m-d'),
                $bill['payment_method'] ?: null,
                'Bill payment: ' . $bill['name'],
            ]);

            // 3. Deduct from linked account balance
            if (!empty($bill['account_id'])) {
                $db->prepare(
                    "UPDATE accounts SET balance = balance - ? WHERE id = ? AND user_id = ?"
                )->execute([$bill['amount'], $bill['account_id'], $user['id']]);
            }

            $db->commit();
            echo json_encode(['success' => true]);

        // ── CREATE ────────────────────────────────────────────────────────
        } elseif ($action === 'create') {
            $db->prepare("
                INSERT INTO bills
                    (user_id, name, amount, due_date, billing_cycle, category,
                     account_id, payment_method, reminder_days, notes, status, is_active)
                VALUES (?,?,?,?,?,?,?,?,?,?,'pending',1)
            ")->execute([
                $user['id'],
                $input['name']           ?? '',
                $input['amount']         ?? 0,
                $input['due_date']       ?? date('Y-m-d'),
                $input['billing_cycle']  ?? 'monthly',
                $input['category']       ?? '',
                $input['account_id']     ?: null,
                $input['payment_method'] ?? '',
                $input['reminder_days']  ?? 3,
                $input['notes']          ?? '',
            ]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);

        // ── UPDATE ────────────────────────────────────────────────────────
        } elseif ($action === 'update') {
            $db->prepare("
                UPDATE bills
                SET name=?, amount=?, due_date=?, billing_cycle=?, category=?,
                    account_id=?, payment_method=?, reminder_days=?, notes=?
                WHERE id=? AND user_id=?
            ")->execute([
                $input['name']           ?? '',
                $input['amount']         ?? 0,
                $input['due_date']       ?? date('Y-m-d'),
                $input['billing_cycle']  ?? 'monthly',
                $input['category']       ?? '',
                $input['account_id']     ?: null,
                $input['payment_method'] ?? '',
                $input['reminder_days']  ?? 3,
                $input['notes']          ?? '',
                $id, $user['id'],
            ]);
            echo json_encode(['success' => true]);

        // ── DELETE ────────────────────────────────────────────────────────
        } elseif ($action === 'delete') {
            $db->prepare("DELETE FROM bills WHERE id=? AND user_id=?")
               ->execute([$id, $user['id']]);
            echo json_encode(['success' => true]);

        } else {
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        }

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
// ──────────────────────────────────────────────────────────────────────────

$stmt = $db->prepare("SELECT b.*, a.name as account_name FROM bills b LEFT JOIN accounts a ON b.account_id=a.id WHERE b.user_id=? ORDER BY b.due_date ASC");
$stmt->execute([$user['id']]);
$bills = $stmt->fetchAll();

$pending = array_filter($bills, fn($b) => $b['status']==='pending');
$overdue = array_filter($bills, fn($b) => $b['status']==='overdue' || ($b['status']==='pending' && strtotime($b['due_date']) < strtotime('today')));
$paid    = array_filter($bills, fn($b) => $b['status']==='paid');

$totalMonthly = array_sum(array_column(array_filter($bills, fn($b) => $b['billing_cycle']==='monthly' && $b['is_active']), 'amount'));
$totalYearly = array_sum(array_column(array_filter($bills, fn($b) => $b['is_active']), 'amount'));

$accounts = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1")->execute([$user['id']]) ? [] : [];
$accStmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1");
$accStmt->execute([$user['id']]);
$accounts = $accStmt->fetchAll();

$subIcons = ['netflix'=>'🎬','internet'=>'🌐','electricity'=>'⚡','rent'=>'🏠','insurance'=>'🛡️','spotify'=>'🎵','gym'=>'💪','phone'=>'📱','amazon'=>'📦','youtube'=>'▶️','water'=>'💧','gas'=>'🔥'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Bills & Subscriptions</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Recurring payments tracker</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addBillModal').classList.add('open')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Bill
    </button>
</div>

<!-- Summary Cards -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
    <div class="stat-card">
        <div class="accent-line" style="background:var(--amber);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Monthly Total</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= formatCurrency($totalMonthly,$currency." ") ?></div>
    </div>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--rose);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Overdue</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--rose);"><?= count($overdue) ?></div>
    </div>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--sky);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Pending</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--sky);"><?= count($pending) ?></div>
    </div>
    <div class="stat-card">
        <div class="accent-line" style="background:var(--emerald);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:6px;">Paid</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--emerald);"><?= count($paid) ?></div>
    </div>
</div>

<!-- Bills Table -->
<div class="card" style="padding:0;overflow:hidden;">
    <?php if(empty($bills)): ?>
    <div style="text-align:center;padding:60px;color:var(--ink-soft);">
        <!-- <div style="font-size:48px;margin-bottom:12px;">📄</div> -->
        <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;">No bills added yet</h3>
        <p>Track your recurring payments and never miss a due date.</p>
        <button class="btn btn-primary" onclick="document.getElementById('addBillModal').classList.add('open')">Add First Bill</button>
    </div>
    <?php else: ?>
    <table class="table-styled">
        <thead><tr><th>Bill</th><th>Amount</th><th>Due Date</th><th>Cycle</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($bills as $bill):
            $isOverdue = $bill['status']==='pending' && strtotime($bill['due_date']) < strtotime('today');
            $dueIn = ceil((strtotime($bill['due_date'])-time())/86400);
            $nameKey = strtolower(explode(' ',$bill['name'])[0]);
            $icon = $subIcons[$nameKey] ?? '';
        ?>
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:22px;"><?= $icon ?></span>
                    <div>
                        <div style="font-weight:600;"><?= htmlspecialchars($bill['name']) ?></div>
                        <?php if($bill['category']): ?><div style="font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($bill['category']) ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td><span style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;"><?= formatCurrency($bill['amount'],$currency." ") ?></span></td>
            <td>
                <div style="font-weight:600;color:<?= $isOverdue?'var(--rose)':($dueIn<=3?'var(--amber)':'var(--ink)') ?>;">
                    <?= date('M j, Y', strtotime($bill['due_date'])) ?>
                </div>
                <div style="font-size:12px;color:<?= $isOverdue?'var(--rose)':($dueIn<=7?'var(--amber)':'var(--ink-soft)') ?>;">
                    <?= $isOverdue ? 'OVERDUE' : ($dueIn===0?'Today':($dueIn>0?"in $dueIn days":"$dueIn days ago")) ?>
                </div>
            </td>
            <td><span class="badge badge-sky" style="font-size:11px;"><?= ucfirst($bill['billing_cycle']) ?></span></td>
            <td>
                <?php
                $statusBadge = $isOverdue ? 'red' : ($bill['status']==='paid'?'green':'amber');
                $statusLabel = $isOverdue ? 'Overdue' : ucfirst($bill['status']);
                ?>
                <span class="badge badge-<?= $statusBadge ?>"><?= $statusLabel ?></span>
            </td>
            <td>
                <div style="display:flex;gap:6px;">
                    <?php if ($bill['status'] !== 'paid'): ?>
                    <button onclick="markPaid(<?= $bill['id'] ?>, <?= htmlspecialchars(json_encode($bill['name'])) ?>, '<?= $currency . ' ' . number_format($bill['amount'],2) ?>', <?= htmlspecialchars(json_encode($bill['account_name'] ?? '')) ?>)" class="btn btn-outline" style="padding:5px 10px;font-size:12px;color:var(--emerald);border-color:var(--emerald);">✓ Paid</button>
                    <?php endif; ?>
                    <button onclick="editBill(<?= htmlspecialchars(json_encode($bill)) ?>)" class="btn btn-outline" style="padding:5px 10px;font-size:12px;">Edit</button>
                    <button onclick="deleteBill(<?= $bill['id'] ?>)" class="btn btn-danger" style="padding:5px 10px;font-size:12px;">Del</button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Add Bill Modal -->
<div class="modal-overlay" id="addBillModal">
<div class="modal-box">
    <button onclick="document.getElementById('addBillModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title" id="billModalTitle">Add Bill</div>
    <form id="billForm">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="id" value="">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Bill Name *</label>
            <input type="text" name="name" class="form-input" placeholder="e.g. Netflix, Electricity" required>
        </div>
        <div class="form-group">
            <label class="form-label">Amount *</label>
            <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label class="form-label">Due Date *</label>
            <input type="date" name="due_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Billing Cycle</label>
            <select name="billing_cycle" class="form-input">
                <option value="monthly">Monthly</option>
                <option value="weekly">Weekly</option>
                <option value="quarterly">Quarterly</option>
                <option value="yearly">Yearly</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Category</label>
            <input type="text" name="category" class="form-input" placeholder="e.g. Streaming, Utilities">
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
                <option value="">Select</option>
                <option value="auto_debit">Auto Debit</option>
                <option value="credit_card">Credit Card</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cash">Cash</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Reminder (days before)</label>
            <input type="number" name="reminder_days" class="form-input" value="3" min="0" max="30">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Notes</label>
            <input type="text" name="notes" class="form-input" placeholder="Additional notes">
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addBillModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Save Bill</button>
    </div>
    </form>
</div>
</div>

<script>
// Post to this page's own handler
async function billsPost(data) {
    const res = await fetch('<?= APP_URL ?>/pages/bills.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data)
    });
    return res.json();
}

document.getElementById('billForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await billsPost(data);
    if (res.success) { Toast('success','Bill saved!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message || 'Failed to save.');
});

async function markPaid(id, name, amount, accountName) {
    const acctNote = accountName
        ? `<br><span style="font-size:12px;color:#64748b;">This will deduct <strong>${amount}</strong> from <strong>${accountName}</strong> and add an expense record.</span>`
        : `<br><span style="font-size:12px;color:#64748b;">An expense record will be created. No account is linked so no balance will change.</span>`;

    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: `Mark "${name}" as Paid?`,
        html: acctNote,
        confirmButtonText: '✓ Confirm Payment',
        cancelButtonText: 'Cancel',
        showCancelButton: true,
        reverseButtons: true,
        customClass: {
            popup: 'swal-ff-popup', title: 'swal-ff-title',
            htmlContainer: 'swal-ff-html',
            confirmButton: 'swal-ff-confirm', cancelButton: 'swal-ff-cancel',
        },
        buttonsStyling: false,
    });

    if (!isConfirmed) return;

    const res = await billsPost({ action: 'mark_paid', id });
    if (res.success) {
        Toast('success', `"${name}" marked as paid — expense recorded!`);
        setTimeout(() => location.reload(), 900);
    } else {
        Toast('error', res.message || 'Update failed.');
    }
}

function editBill(bill) {
    const form = document.getElementById('billForm');
    ['action','id','name','amount','due_date','billing_cycle','category','payment_method','reminder_days','notes'].forEach(f => {
        const el = form.querySelector(`[name=${f}]`);
        if (el) el.value = bill[f] ?? (f==='action'?'update':'');
    });
    form.querySelector('[name=action]').value = 'update';
    form.querySelector('[name=id]').value = bill.id;
    if (form.querySelector('[name=account_id]')) form.querySelector('[name=account_id]').value = bill.account_id || '';
    document.getElementById('billModalTitle').textContent = 'Edit Bill';
    document.getElementById('addBillModal').classList.add('open');
}

function deleteBill(id) {
    confirmDelete('This bill will be permanently deleted.', async () => {
        const res = await billsPost({action:'delete', id});
        if (res.success) { Toast('success','Deleted!'); setTimeout(()=>location.reload(),800); }
        else Toast('error', res.message);
    });
}

// Reset form when Add Bill button is clicked
document.querySelector('[onclick*="addBillModal"]') && (() => {
    const addBtn = document.querySelector('button.btn-primary[onclick*="addBillModal"]');
    if (addBtn) addBtn.setAttribute('onclick',
        "document.getElementById('billForm').reset();" +
        "document.querySelector('[name=action]').value='create';" +
        "document.querySelector('[name=id]').value='';" +
        "document.getElementById('billModalTitle').textContent='Add Bill';" +
        "document.getElementById('addBillModal').classList.add('open');"
    );
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>