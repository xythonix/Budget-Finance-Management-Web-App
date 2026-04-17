<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Net Worth';

$stmt = $db->prepare("SELECT * FROM assets WHERE user_id=? ORDER BY type, name");
$stmt->execute([$user['id']]);
$assets = $stmt->fetchAll();

$stmt = $db->prepare("SELECT * FROM liabilities WHERE user_id=? ORDER BY type, name");
$stmt->execute([$user['id']]);
$liabilities = $stmt->fetchAll();

// Account balances as assets
$stmt = $db->prepare("SELECT * FROM accounts WHERE user_id=? AND is_active=1");
$stmt->execute([$user['id']]);
$accountAssets = $stmt->fetchAll();

$totalAssets = array_sum(array_column($assets,'value')) + array_sum(array_column($accountAssets,'balance'));
$totalLiabilities = array_sum(array_column($liabilities,'amount'));
$netWorth = $totalAssets - $totalLiabilities;

// Group assets by type
$assetsByType = [];
foreach($assets as $a) $assetsByType[$a['type']][] = $a;
foreach($accountAssets as $a) $assetsByType['bank'][] = array_merge($a,['value'=>$a['balance'],'name'=>$a['name'].' (Account)']);

$liabsByType = [];
foreach($liabilities as $l) $liabsByType[$l['type']][] = $l;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<!-- Net Worth Hero -->
<div class="card" style="background:linear-gradient(135deg,var(--ink),#1e293b);border:none;color:#fff;margin-bottom:24px;text-align:center;padding:36px;">
    <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;opacity:.6;margin-bottom:8px;">Your Net Worth</div>
    <div style="font-family:'Clash Display',sans-serif;font-size:52px;font-weight:700;color:<?= $netWorth >= 0 ? '#34d399' : '#f87171' ?>;">
        <?= formatCurrency($netWorth, $currency." ") ?>
    </div>
    <div style="display:flex;justify-content:center;gap:40px;margin-top:20px;opacity:.8;">
        <div>
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;">Total Assets</div>
            <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#34d399;"><?= formatCurrency($totalAssets,$currency." ") ?></div>
        </div>
        <div style="width:1px;background:rgba(255,255,255,.2);"></div>
        <div>
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;">Total Liabilities</div>
            <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#f87171;"><?= formatCurrency($totalLiabilities,$currency." ") ?></div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <!-- Assets Column -->
    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0;color:var(--emerald);">Assets</h3>
            <button class="btn btn-primary" style="padding:7px 14px;font-size:13px;" onclick="document.getElementById('addAssetModal').classList.add('open')">+ Add Asset</button>
        </div>
        <?php
        $assetTypeLabels = ['bank'=>['🏦','Bank/Cash'],'investment'=>['📈','Investments'],'property'=>['🏠','Property'],'vehicle'=>['🚗','Vehicles'],'cash'=>['💵','Cash'],'other'=>['💰','Other']];
        foreach($assetsByType as $type => $items):
            [$icon,$label] = $assetTypeLabels[$type] ?? ['💰','Other'];
            $typeTotal = array_sum(array_column($items,'value'));
        ?>
        <div class="card" style="margin-bottom:12px;padding:16px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <div style="display:flex;align-items:center;gap:8px;font-weight:700;">
                    <span style="font-size:18px;"><?= $icon ?></span>
                    <?= $label ?>
                </div>
                <span style="font-family:'Clash Display',sans-serif;font-weight:700;color:var(--emerald);"><?= formatCurrency($typeTotal,$currency." ") ?></span>
            </div>
            <?php foreach($items as $a): ?>
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-size:14px;">
                <span style="color:var(--ink-mid);"><?= htmlspecialchars($a['name']) ?></span>
                <span style="font-weight:600;"><?= formatCurrency($a['value'],$currency." ") ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php if(empty($assetsByType)): ?>
        <div class="card" style="text-align:center;padding:32px;color:var(--ink-soft);">No assets added yet.</div>
        <?php endif; ?>
    </div>

    <!-- Liabilities Column -->
    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin:0;color:var(--rose);">Liabilities</h3>
            <button class="btn btn-danger" style="padding:7px 14px;font-size:13px;" onclick="document.getElementById('addLiabilityModal').classList.add('open')">+ Add Liability</button>
        </div>
        <?php
        $liabTypeLabels = ['loan'=>['💳','Loans'],'credit_card'=>['💳','Credit Cards'],'mortgage'=>['🏦','Mortgages'],'other'=>['📋','Other']];
        foreach($liabsByType as $type => $items):
            [$icon,$label] = $liabTypeLabels[$type] ?? ['📋','Other'];
            $typeTotal = array_sum(array_column($items,'amount'));
        ?>
        <div class="card" style="margin-bottom:12px;padding:16px 20px;border-left:3px solid var(--rose);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <div style="display:flex;align-items:center;gap:8px;font-weight:700;">
                    <span style="font-size:18px;"><?= $icon ?></span>
                    <?= $label ?>
                </div>
                <span style="font-family:'Clash Display',sans-serif;font-weight:700;color:var(--rose);"><?= formatCurrency($typeTotal,$currency." ") ?></span>
            </div>
            <?php foreach($items as $l): ?>
            <div style="border-top:1px solid var(--border);padding:6px 0;">
                <div style="display:flex;justify-content:space-between;font-size:14px;">
                    <span style="color:var(--ink-mid);"><?= htmlspecialchars($l['name']) ?></span>
                    <span style="font-weight:600;color:var(--rose);"><?= formatCurrency($l['amount'],$currency." ") ?></span>
                </div>
                <?php if($l['interest_rate'] > 0): ?>
                <div style="font-size:11px;color:var(--ink-soft);"><?= $l['interest_rate'] ?>% interest · <?= $l['lender'] ? htmlspecialchars($l['lender']) : '' ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php if(empty($liabsByType)): ?>
        <div class="card" style="text-align:center;padding:32px;color:var(--ink-soft);">No liabilities — great!</div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Asset Modal -->
<div class="modal-overlay" id="addAssetModal">
<div class="modal-box">
    <button onclick="document.getElementById('addAssetModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">Add Asset</div>
    <form id="assetForm">
    <input type="hidden" name="action" value="create_asset">
    <div class="form-group"><label class="form-label">Asset Name *</label><input type="text" name="name" class="form-input" required placeholder="e.g. Savings Account, House"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-input">
                <option value="bank">Bank Account</option><option value="cash">Cash</option>
                <option value="investment">Investment</option><option value="property">Property</option>
                <option value="vehicle">Vehicle</option><option value="other">Other</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Value *</label><input type="number" name="value" step="0.01" class="form-input" placeholder="0.00" required></div>
        <div class="form-group"><label class="form-label">Date</label><input type="date" name="date" class="form-input" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group"><label class="form-label">Notes</label><input type="text" name="notes" class="form-input" placeholder="Optional"></div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addAssetModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Add Asset</button>
    </div>
    </form>
</div>
</div>

<!-- Add Liability Modal -->
<div class="modal-overlay" id="addLiabilityModal">
<div class="modal-box">
    <button onclick="document.getElementById('addLiabilityModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">Add Liability</div>
    <form id="liabilityForm">
    <input type="hidden" name="action" value="create_liability">
    <div class="form-group"><label class="form-label">Name *</label><input type="text" name="name" class="form-input" required placeholder="e.g. Car Loan, Credit Card"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-input">
                <option value="loan">Loan</option><option value="credit_card">Credit Card</option>
                <option value="mortgage">Mortgage</option><option value="other">Other</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Amount *</label><input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required></div>
        <div class="form-group"><label class="form-label">Interest Rate (%)</label><input type="number" name="interest_rate" step="0.01" class="form-input" placeholder="0.00"></div>
        <div class="form-group"><label class="form-label">Monthly Payment</label><input type="number" name="monthly_payment" step="0.01" class="form-input" placeholder="0.00"></div>
        <div class="form-group"><label class="form-label">Lender</label><input type="text" name="lender" class="form-input" placeholder="Bank/Institution name"></div>
        <div class="form-group"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-input"></div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addLiabilityModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-danger" style="flex:2;">Add Liability</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('assetForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/networth.php', data);
    if (res.success) { Toast('success','Asset added!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});
document.getElementById('liabilityForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/networth.php', data);
    if (res.success) { Toast('success','Liability added!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
