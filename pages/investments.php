<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Investments';

$stmt = $db->prepare("SELECT * FROM investments WHERE user_id=? ORDER BY type, name");
$stmt->execute([$user['id']]);
$investments = $stmt->fetchAll();

$totalCost  = array_sum(array_map(fn($i) => $i['buy_price'] * $i['quantity'], $investments));
$totalValue = array_sum(array_map(fn($i) => ($i['current_price'] ?? $i['buy_price']) * $i['quantity'], $investments));
$totalPnl   = $totalValue - $totalCost;
$totalPnlPct = $totalCost > 0 ? round(($totalPnl/$totalCost)*100,2) : 0;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Investment Portfolio</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Track your stocks, crypto, and more</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addInvestmentModal').classList.add('open')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Investment
    </button>
</div>

<!-- Portfolio Summary -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
    <div class="stat-card"><div class="accent-line" style="background:var(--violet);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Portfolio Value</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= formatCurrency($totalValue,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--sky);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total Invested</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= formatCurrency($totalCost,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:<?= $totalPnl >= 0 ? 'var(--emerald)' : 'var(--rose)' ?>;"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total P&L</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:<?= $totalPnl>=0?'var(--emerald)':'var(--rose)' ?>;">
            <?= ($totalPnl >= 0 ? '+' : '') . formatCurrency($totalPnl,$currency." ") ?>
        </div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:<?= $totalPnlPct >= 0 ? 'var(--emerald)' : 'var(--rose)' ?>;"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Return %</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:<?= $totalPnlPct>=0?'var(--emerald)':'var(--rose)' ?>;">
            <?= ($totalPnlPct >= 0 ? '+' : '') . $totalPnlPct ?>%
        </div>
    </div>
</div>

<!-- Investments Table -->
<div class="card" style="padding:0;overflow:hidden;">
    <?php if(empty($investments)): ?>
    <div style="text-align:center;padding:60px;color:var(--ink-soft);">
        <!-- <div style="font-size:48px;margin-bottom:12px;">📈</div> -->
        <h3 style="font-family:'Clash Display',sans-serif;font-size:18px;">No investments tracked</h3>
        <p>Add your stocks, crypto, funds, and more.</p>
        <button class="btn btn-primary" onclick="document.getElementById('addInvestmentModal').classList.add('open')">Add Investment</button>
    </div>
    <?php else: ?>
    <table class="table-styled">
        <thead><tr><th>Asset</th><th>Type</th><th>Qty</th><th>Buy Price</th><th>Current Price</th><th>Value</th><th>P&L</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($investments as $inv):
            $cost    = $inv['buy_price'] * $inv['quantity'];
            $val     = ($inv['current_price'] ?? $inv['buy_price']) * $inv['quantity'];
            $pnl     = $val - $cost;
            $pnlPct  = $cost > 0 ? round(($pnl/$cost)*100,2) : 0;
            $typeIcons = ['stock'=>'📊','crypto'=>'₿','mutual_fund'=>'🏦','real_estate'=>'🏠','bond'=>'📜','other'=>'💼'];
        ?>
        <tr>
            <td>
                <div style="font-weight:700;"><?= htmlspecialchars($inv['name']) ?></div>
                <?php if($inv['symbol']): ?><div style="font-size:12px;color:var(--ink-soft);font-weight:600;"><?= htmlspecialchars(strtoupper($inv['symbol'])) ?></div><?php endif; ?>
            </td>
            <td><span class="badge badge-violet" style="font-size:11px;"><?= $typeIcons[$inv['type']]??'💼' ?> <?= ucwords(str_replace('_',' ',$inv['type'])) ?></span></td>
            <td><?= number_format($inv['quantity'],4) ?></td>
            <td><?= formatCurrency($inv['buy_price'],$currency." ") ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:6px;">
                    <span><?= formatCurrency($inv['current_price']??$inv['buy_price'],$currency." ") ?></span>
                    <button onclick="updatePrice(<?= $inv['id'] ?>)" style="background:none;border:none;cursor:pointer;color:var(--sky);font-size:11px;">
                        Change
                    </button>
                </div>
            </td>
            <td style="font-weight:700;"><?= formatCurrency($val,$currency." ") ?></td>
            <td>
                <div style="color:<?= $pnl>=0?'var(--emerald)':'var(--rose)' ?>;font-weight:700;">
                    <?= ($pnl>=0?'+':'') . formatCurrency($pnl,$currency." ") ?>
                </div>
                <div style="font-size:11px;color:<?= $pnlPct>=0?'var(--emerald)':'var(--rose)' ?>;"><?= ($pnlPct>=0?'+':'') . $pnlPct ?>%</div>
            </td>
            <td>
                <button onclick="deleteInvestment(<?= $inv['id'] ?>)" class="btn btn-danger" style="padding:5px 10px;font-size:12px;">Del</button>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Add Investment Modal -->
<div class="modal-overlay" id="addInvestmentModal">
<div class="modal-box">
    <button onclick="document.getElementById('addInvestmentModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">Add Investment</div>
    <form id="investmentForm">
    <input type="hidden" name="action" value="create">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Asset Name *</label><input type="text" name="name" class="form-input" placeholder="e.g. Apple Inc., Bitcoin" required></div>
        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-input">
                <option value="stock">📊 Stock</option><option value="crypto">₿ Crypto</option>
                <option value="mutual_fund">🏦 Mutual Fund</option><option value="real_estate">🏠 Real Estate</option>
                <option value="bond">📜 Bond</option><option value="other">💼 Other</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Symbol/Ticker</label><input type="text" name="symbol" class="form-input" placeholder="AAPL, BTC"></div>
        <div class="form-group"><label class="form-label">Quantity *</label><input type="number" name="quantity" step="0.000001" class="form-input" placeholder="0" required></div>
        <div class="form-group"><label class="form-label">Buy Price *</label><input type="number" name="buy_price" step="0.01" class="form-input" placeholder="0.00" required></div>
        <div class="form-group"><label class="form-label">Current Price</label><input type="number" name="current_price" step="0.01" class="form-input" placeholder="Leave empty = buy price"></div>
        <div class="form-group"><label class="form-label">Buy Date</label><input type="date" name="buy_date" class="form-input" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Notes</label><textarea name="notes" class="form-input" rows="2" placeholder="Notes..."></textarea></div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addInvestmentModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Add Investment</button>
    </div>
    </form>
</div>
</div>

<!-- Update Price Modal -->
<div class="modal-overlay" id="updatePriceModal">
<div class="modal-box" style="max-width:360px;">
    <button onclick="document.getElementById('updatePriceModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title">Update Price</div>
    <form id="updatePriceForm">
    <input type="hidden" name="action" value="update_price">
    <input type="hidden" name="id" value="">
    <div class="form-group"><label class="form-label">Current Price</label><input type="number" name="current_price" step="0.01" class="form-input" required></div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('updatePriceModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Update</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('investmentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/investments.php', data);
    if (res.success) { Toast('success','Investment added!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});
document.getElementById('updatePriceForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/investments.php', data);
    if (res.success) { Toast('success','Price updated!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});
function updatePrice(id) {
    document.getElementById('updatePriceForm').querySelector('[name=id]').value = id;
    document.getElementById('updatePriceModal').classList.add('open');
}
function deleteInvestment(id) {
    confirmDelete('This investment will be deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/investments.php', {action:'delete',id});
        if (res.success) { Toast('success','Deleted!'); setTimeout(()=>location.reload(),800); }
    });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
