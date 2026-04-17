<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Savings Goals';

$stmt = $db->prepare("SELECT * FROM savings_goals WHERE user_id=? ORDER BY is_completed ASC, deadline ASC");
$stmt->execute([$user['id']]);
$goals = $stmt->fetchAll();

$activeGoals = array_filter($goals, fn($g) => !$g['is_completed']);
$doneGoals   = array_filter($goals, fn($g) => $g['is_completed']);
$totalTarget = array_sum(array_column(iterator_to_array($activeGoals), 'target_amount'));
$totalSaved  = array_sum(array_column(iterator_to_array($activeGoals), 'saved_amount'));
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;">Savings Goals</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;"><?= formatCurrency($totalSaved,$currency." ") ?> saved of <?= formatCurrency($totalTarget,$currency." ") ?> total target</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addGoalModal').classList.add('open')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Goal
    </button>
</div>

<!-- Overall progress -->
<?php if ($totalTarget > 0): ?>
<div class="card" style="margin-bottom:24px;background:linear-gradient(135deg,var(--ink) 0%,#1e293b 100%);border:none;color:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:16px;">
        <div>
            <div style="font-size:12px;letter-spacing:.8px;text-transform:uppercase;opacity:.6;margin-bottom:4px;">Overall Savings Progress</div>
            <div style="font-family:'Clash Display',sans-serif;font-size:32px;font-weight:700;"><?= formatCurrency($totalSaved,$currency." ") ?></div>
            <div style="font-size:14px;opacity:.7;">of <?= formatCurrency($totalTarget,$currency." ") ?> goal</div>
        </div>
        <div style="text-align:right;">
            <div style="font-family:'Clash Display',sans-serif;font-size:40px;font-weight:700;color:#34d399;"><?= $totalTarget > 0 ? round(($totalSaved/$totalTarget)*100) : 0 ?>%</div>
            <div style="font-size:13px;opacity:.6;"><?= count($activeGoals) ?> active goals</div>
        </div>
    </div>
    <div style="height:8px;background:rgba(255,255,255,.15);border-radius:4px;overflow:hidden;">
        <div style="height:100%;background:linear-gradient(90deg,#34d399,#059669);border-radius:4px;width:<?= $totalTarget>0?min(100,round(($totalSaved/$totalTarget)*100)):0 ?>%;transition:width .6s;"></div>
    </div>
</div>
<?php endif; ?>

<!-- Active Goals -->
<?php if (!empty($activeGoals)): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;margin-bottom:24px;">
<?php foreach($activeGoals as $goal):
    $pct = $goal['target_amount'] > 0 ? min(100, round(($goal['saved_amount']/$goal['target_amount'])*100)) : 0;
    $remaining = $goal['target_amount'] - $goal['saved_amount'];
    $daysLeft = $goal['deadline'] ? ceil((strtotime($goal['deadline']) - time()) / 86400) : null;
    $monthlyNeeded = ($daysLeft && $daysLeft > 0) ? ($remaining / ($daysLeft / 30)) : 0;
    $goalIcons = ['car'=>'🚗','vacation'=>'✈️','emergency'=>'🛡️','laptop'=>'💻','house'=>'🏠','phone'=>'📱','education'=>'🎓','wedding'=>'💍','other'=>'🎯'];
    $goalIcon = $goalIcons[strtolower(explode(' ',$goal['name']??'')[0])] ?? '🎯';
?>
<div class="card" style="border:2px solid <?= htmlspecialchars($goal['color']) ?>33;position:relative;overflow:hidden;">
    <div style="position:absolute;top:0;right:0;width:80px;height:80px;background:<?= htmlspecialchars($goal['color']) ?>15;border-radius:0 0 0 80px;"></div>
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:16px;position:relative;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:28px;"><?= $goalIcon ?></span>
            <div>
                <div style="font-family:'Clash Display',sans-serif;font-size:17px;font-weight:700;"><?= htmlspecialchars($goal['name']) ?></div>
                <?php if ($goal['deadline']): ?>
                <div style="font-size:12px;color:<?= $daysLeft < 30 ? 'var(--rose)' : 'var(--ink-soft)' ?>;">
                    <?= $daysLeft > 0 ? $daysLeft . ' days left' : 'Overdue!' ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex;gap:6px;">
            <button onclick="addToGoal(<?= $goal['id'] ?>, '<?= htmlspecialchars($goal['name']) ?>')" style="background:<?= htmlspecialchars($goal['color']) ?>22;border:none;cursor:pointer;border-radius:8px;padding:6px 10px;font-size:12px;font-weight:600;color:<?= htmlspecialchars($goal['color']) ?>;">+Add</button>
            <button onclick="deleteGoal(<?= $goal['id'] ?>)" style="background:none;border:none;cursor:pointer;color:var(--rose);padding:6px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
            </button>
        </div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:end;margin-bottom:8px;">
        <div>
            <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:<?= htmlspecialchars($goal['color']) ?>;"><?= formatCurrency($goal['saved_amount'],$currency." ") ?></div>
            <div style="font-size:12px;color:var(--ink-soft);">of <?= formatCurrency($goal['target_amount'],$currency." ") ?></div>
        </div>
        <div style="font-family:'Clash Display',sans-serif;font-size:28px;font-weight:700;color:<?= htmlspecialchars($goal['color']) ?>;"><?= $pct ?>%</div>
    </div>

    <div class="progress-bar" style="height:10px;margin-bottom:10px;">
        <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= htmlspecialchars($goal['color']) ?>;border-radius:4px;"></div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ink-soft);">
        <span><?= formatCurrency($remaining,$currency." ") ?> remaining</span>
        <?php if ($monthlyNeeded > 0): ?>
        <span><?= formatCurrency($monthlyNeeded,$currency." ") ?>/month needed</span>
        <?php endif; ?>
    </div>

    <?php if ($goal['notes']): ?>
    <div style="margin-top:10px;padding:8px;background:var(--bg);border-radius:8px;font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($goal['notes']) ?></div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Completed Goals -->
<?php if (!empty($doneGoals)): ?>
<div>
    <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin-bottom:12px;color:var(--ink-soft);">✅ Completed Goals</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px;">
    <?php foreach($doneGoals as $goal): ?>
    <div class="card" style="opacity:.7;background:#f0fdf4;border:1px dashed #a7f3d0;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <div>
                <div style="font-weight:700;"><?= htmlspecialchars($goal['name']) ?></div>
                <div style="font-size:12px;color:var(--emerald);">✓ <?= formatCurrency($goal['saved_amount'],$currency." ") ?> saved</div>
            </div>
            <span style="font-size:24px;">🏆</span>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (empty($goals)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <!-- <div style="font-size:48px;margin-bottom:12px;">🎯</div> -->
    <h3 style="font-family:'Clash Display',sans-serif;font-size:20px;">Set your first savings goal</h3>
    <p style="color:var(--ink-soft);">Whether it's a vacation, emergency fund, or new gadget — track your progress here.</p>
    <button class="btn btn-primary" onclick="document.getElementById('addGoalModal').classList.add('open')">Create Goal</button>
</div>
<?php endif; ?>

<!-- Add Goal Modal -->
<div class="modal-overlay" id="addGoalModal">
<div class="modal-box">
    <button onclick="document.getElementById('addGoalModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title">Create Savings Goal</div>
    <form id="goalForm">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="id" value="">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Goal Name *</label>
            <input type="text" name="name" class="form-input" placeholder="e.g. Buy a Car, Emergency Fund" required>
        </div>
        <div class="form-group">
            <label class="form-label">Target Amount *</label>
            <input type="number" name="target_amount" step="0.01" class="form-input" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label class="form-label">Already Saved</label>
            <input type="number" name="saved_amount" step="0.01" class="form-input" placeholder="0.00">
        </div>
        <div class="form-group">
            <label class="form-label">Deadline</label>
            <input type="date" name="deadline" class="form-input">
        </div>
        <div class="form-group">
            <label class="form-label">Color</label>
            <input type="color" name="color" class="form-input" value="#8b5cf6" style="padding:4px;height:42px;">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-input" rows="2" placeholder="Why is this goal important?"></textarea>
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addGoalModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Create Goal</button>
    </div>
    </form>
</div>
</div>

<!-- Add Funds Modal -->
<div class="modal-overlay" id="addFundsModal">
<div class="modal-box" style="max-width:400px;">
    <button onclick="document.getElementById('addFundsModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;">&times;</button>
    <div class="modal-title" id="addFundsTitle">Add to Goal</div>
    <form id="addFundsForm">
    <input type="hidden" name="action" value="add_funds">
    <input type="hidden" name="id" value="">
    <div class="form-group">
        <label class="form-label">Amount to Add</label>
        <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
    </div>
    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="document.getElementById('addFundsModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:2;">Add Funds</button>
    </div>
    </form>
</div>
</div>

<script>
document.getElementById('goalForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/savings.php', data);
    if (res.success) { Toast('success','Goal saved!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

document.getElementById('addFundsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await ajaxPost('<?= APP_URL ?>/api/savings.php', data);
    if (res.success) { Toast('success','Funds added!'); setTimeout(()=>location.reload(),800); }
    else Toast('error', res.message);
});

function addToGoal(id, name) {
    document.getElementById('addFundsForm').querySelector('[name=id]').value = id;
    document.getElementById('addFundsTitle').textContent = 'Add to: ' + name;
    document.getElementById('addFundsModal').classList.add('open');
}

function deleteGoal(id) {
    confirmDelete('This savings goal will be deleted.', async () => {
        const res = await ajaxPost('<?= APP_URL ?>/api/savings.php', {action:'delete', id});
        if (res.success) { Toast('success','Deleted!'); setTimeout(()=>location.reload(),800); }
    });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
