<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Search';

$q         = trim($_GET['q'] ?? '');
$dateFrom  = $_GET['date_from'] ?? '';
$dateTo    = $_GET['date_to'] ?? '';
$cat       = $_GET['cat'] ?? '';
$amtMin    = $_GET['amt_min'] ?? '';
$amtMax    = $_GET['amt_max'] ?? '';
$payment   = $_GET['payment'] ?? '';
$merchant  = trim($_GET['merchant'] ?? '');
$txType    = $_GET['type'] ?? 'both';

$results = [];
if ($q || $dateFrom || $dateTo || $cat || $amtMin || $amtMax || $payment || $merchant) {
    // Build expenses query
    if ($txType !== 'income') {
        $expWhere = "e.user_id = ?"; $expParams = [$user['id']];
        if ($q) { $expWhere .= " AND (e.description LIKE ? OR e.merchant LIKE ? OR e.tags LIKE ?)"; $expParams = array_merge($expParams,["%$q%","%$q%","%$q%"]); }
        if ($dateFrom) { $expWhere .= " AND e.date >= ?"; $expParams[] = $dateFrom; }
        if ($dateTo)   { $expWhere .= " AND e.date <= ?"; $expParams[] = $dateTo; }
        if ($cat)      { $expWhere .= " AND e.category_id = ?"; $expParams[] = $cat; }
        if ($amtMin)   { $expWhere .= " AND e.amount >= ?"; $expParams[] = (float)$amtMin; }
        if ($amtMax)   { $expWhere .= " AND e.amount <= ?"; $expParams[] = (float)$amtMax; }
        if ($payment)  { $expWhere .= " AND e.payment_method = ?"; $expParams[] = $payment; }
        if ($merchant) { $expWhere .= " AND e.merchant LIKE ?"; $expParams[] = "%$merchant%"; }
        $stmt = $db->prepare("SELECT 'expense' as tx_type, e.id, e.amount, e.description as title, e.date, e.merchant, e.payment_method, e.tags, ec.name as category, ec.color FROM expenses e LEFT JOIN expense_categories ec ON e.category_id=ec.id WHERE $expWhere ORDER BY e.date DESC LIMIT 100");
        $stmt->execute($expParams);
        $results = array_merge($results, $stmt->fetchAll());
    }

    // Build income query
    if ($txType !== 'expense') {
        $incWhere = "i.user_id = ?"; $incParams = [$user['id']];
        if ($q)       { $incWhere .= " AND (i.source LIKE ? OR i.description LIKE ?)"; $incParams = array_merge($incParams,["%$q%","%$q%"]); }
        if ($dateFrom){ $incWhere .= " AND i.date >= ?"; $incParams[] = $dateFrom; }
        if ($dateTo)  { $incWhere .= " AND i.date <= ?"; $incParams[] = $dateTo; }
        if ($amtMin)  { $incWhere .= " AND i.amount >= ?"; $incParams[] = (float)$amtMin; }
        if ($amtMax)  { $incWhere .= " AND i.amount <= ?"; $incParams[] = (float)$amtMax; }
        if ($payment) { $incWhere .= " AND i.payment_method = ?"; $incParams[] = $payment; }
        $stmt = $db->prepare("SELECT 'income' as tx_type, i.id, i.amount, i.source as title, i.date, '' as merchant, i.payment_method, '' as tags, ic.name as category, ic.color FROM income i LEFT JOIN income_categories ic ON i.category_id=ic.id WHERE $incWhere ORDER BY i.date DESC LIMIT 100");
        $stmt->execute($incParams);
        $results = array_merge($results, $stmt->fetchAll());
    }
    usort($results, fn($a,$b) => strcmp($b['date'],$a['date']));
}

$catStmt = $db->prepare("SELECT * FROM expense_categories WHERE user_id=? OR is_default=1 ORDER BY name");
$catStmt->execute([$user['id']]);
$categories = $catStmt->fetchAll();
$paymentMethods = ['cash','bank_transfer','credit_card','debit_card','mobile_payment','cheque','other'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="margin-bottom:24px;">
    <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Search & Filter</h2>
    <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Find any transaction across your history</p>
</div>

<!-- Search Form -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET">
    <!-- Main search bar -->
    <div style="position:relative;margin-bottom:16px;">
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-input" placeholder="Search by description, merchant, tags..." style="padding-left:40px;font-size:15px;">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--ink-soft);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    </div>
    <!-- Filters -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin-bottom:16px;">
        <div>
            <label class="form-label" style="margin-bottom:4px;">Type</label>
            <select name="type" class="form-input">
                <option value="both" <?= $txType==='both'?'selected':'' ?>>All Transactions</option>
                <option value="expense" <?= $txType==='expense'?'selected':'' ?>>Expenses Only</option>
                <option value="income" <?= $txType==='income'?'selected':'' ?>>Income Only</option>
            </select>
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Date From</label>
            <input type="date" name="date_from" class="form-input" value="<?= htmlspecialchars($dateFrom) ?>">
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Date To</label>
            <input type="date" name="date_to" class="form-input" value="<?= htmlspecialchars($dateTo) ?>">
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Category</label>
            <select name="cat" class="form-input">
                <option value="">All Categories</option>
                <?php foreach($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $cat==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Min Amount</label>
            <input type="number" name="amt_min" step="0.01" class="form-input" placeholder="0.00" value="<?= htmlspecialchars($amtMin) ?>">
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Max Amount</label>
            <input type="number" name="amt_max" step="0.01" class="form-input" placeholder="∞" value="<?= htmlspecialchars($amtMax) ?>">
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Payment Method</label>
            <select name="payment" class="form-input">
                <option value="">All Methods</option>
                <?php foreach($paymentMethods as $pm): ?>
                <option value="<?= $pm ?>" <?= $payment===$pm?'selected':'' ?>><?= ucwords(str_replace('_',' ',$pm)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" style="margin-bottom:4px;">Merchant</label>
            <input type="text" name="merchant" class="form-input" placeholder="Merchant name" value="<?= htmlspecialchars($merchant) ?>">
        </div>
    </div>
    <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Search
        </button>
        <a href="search.php" class="btn btn-outline">Reset</a>
    </div>
    </form>
</div>

<!-- Results -->
<?php if (!empty($results)): ?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <div style="font-size:14px;color:var(--ink-soft);"><?= count($results) ?> results found</div>
    <div style="font-size:14px;font-weight:600;">
        Total: <span style="color:var(--ink);"><?= formatCurrency(array_sum(array_column($results,'amount')),$currency." ") ?></span>
    </div>
</div>
<div class="card" style="padding:0;overflow:hidden;">
    <table class="table-styled">
        <thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Payment</th><th>Type</th><th>Amount</th></tr></thead>
        <tbody>
        <?php foreach($results as $r): ?>
        <tr>
            <td style="color:var(--ink-soft);white-space:nowrap;"><?= date('M j, Y', strtotime($r['date'])) ?></td>
            <td>
                <div style="font-weight:600;"><?= htmlspecialchars($r['title'] ?? '—') ?></div>
                <?php if($r['merchant']): ?><div style="font-size:12px;color:var(--ink-soft);">@ <?= htmlspecialchars($r['merchant']) ?></div><?php endif; ?>
                <?php if($r['tags']): ?><div style="margin-top:3px;"><?php foreach(explode(',',$r['tags']) as $tag): ?><span class="badge badge-sky" style="font-size:10px;margin-right:3px;"><?= htmlspecialchars(trim($tag)) ?></span><?php endforeach; ?></div><?php endif; ?>
            </td>
            <td><?php if($r['category']): ?><span style="background:<?= htmlspecialchars($r['color']??'#e2e8f0') ?>22;color:<?= htmlspecialchars($r['color']??'#64748b') ?>;padding:2px 8px;border-radius:20px;font-size:12px;font-weight:600;"><?= htmlspecialchars($r['category']) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><?php if($r['payment_method']): ?><span class="badge badge-amber" style="font-size:11px;"><?= ucwords(str_replace('_',' ',$r['payment_method'])) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><span class="badge badge-<?= $r['tx_type']==='income'?'green':'red' ?>" style="font-size:11px;"><?= ucfirst($r['tx_type']) ?></span></td>
            <td><span style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;color:<?= $r['tx_type']==='income'?'var(--emerald)':'var(--rose)' ?>;">
                <?= $r['tx_type']==='income'?'+':'-' ?><?= formatCurrency($r['amount'],$currency." ") ?>
            </span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif ($q || $dateFrom || $dateTo || $cat || $amtMin || $amtMax || $payment || $merchant): ?>
<div class="card" style="text-align:center;padding:60px;color:var(--ink-soft);">
    <!-- <div style="font-size:36px;margin-bottom:8px;">🔍</div> -->
    <div style="font-size:16px;font-weight:600;">No results found</div>
    <div>Try adjusting your search filters.</div>
</div>
<?php else: ?>
<div class="card" style="text-align:center;padding:60px;color:var(--ink-soft);">
    <!-- <div style="font-size:36px;margin-bottom:8px;">🔍</div> -->
    <div style="font-size:16px;font-weight:600;">Search your transactions</div>
    <div>Use the filters above to find specific income or expense records.</div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
