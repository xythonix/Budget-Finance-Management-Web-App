<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Calendar';

$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$monthStart = sprintf('%04d-%02d-01', $year, $month);
$monthEnd = date('Y-m-t', strtotime($monthStart));

// Get all events for month
$stmt = $db->prepare("SELECT date, SUM(amount) as total, COUNT(*) as cnt, 'expense' as type FROM expenses WHERE user_id=? AND date BETWEEN ? AND ? GROUP BY date");
$stmt->execute([$user['id'], $monthStart, $monthEnd]);
$expByDay = [];
foreach($stmt->fetchAll() as $r) $expByDay[$r['date']] = $r;

$stmt = $db->prepare("SELECT date, SUM(amount) as total, COUNT(*) as cnt, 'income' as type FROM income WHERE user_id=? AND date BETWEEN ? AND ? GROUP BY date");
$stmt->execute([$user['id'], $monthStart, $monthEnd]);
$incByDay = [];
foreach($stmt->fetchAll() as $r) $incByDay[$r['date']] = $r;

$stmt = $db->prepare("SELECT due_date as date, name, amount, status FROM bills WHERE user_id=? AND due_date BETWEEN ? AND ?");
$stmt->execute([$user['id'], $monthStart, $monthEnd]);
$billsByDay = [];
foreach($stmt->fetchAll() as $r) {
    $billsByDay[$r['date']][] = $r;
}

$firstDay = (int)date('w', strtotime($monthStart));
$daysInMonth = (int)date('t', strtotime($monthStart));
$today = date('Y-m-d');
$monthName = date('F Y', strtotime($monthStart));
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:28px;font-weight:700;margin:0;"><?= $monthName ?></h2>
        <div style="font-size:14px;color:var(--ink-soft);">Track your daily finances</div>
    </div>
    <div style="display:flex;gap:12px;align-items:center;">
        <a href="?year=<?= $month==1?$year-1:$year ?>&month=<?= $month==1?12:$month-1 ?>" class="btn btn-outline">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <a href="?year=<?= date('Y') ?>&month=<?= date('n') ?>" class="btn btn-outline">Today</a>
        <a href="?year=<?= $month==12?$year+1:$year ?>&month=<?= $month==12?1:$month+1 ?>" class="btn btn-outline">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </div>
</div>

<!-- Legend -->
<div style="display:flex;gap:16px;margin-bottom:16px;font-size:13px;">
    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;background:var(--rose);border-radius:2px;"></span>Expense</span>
    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;background:var(--emerald);border-radius:2px;"></span>Income</span>
    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;background:var(--amber);border-radius:2px;"></span>Bill due</span>
</div>

<!-- Calendar Grid -->
<div class="card" style="padding:0;overflow:hidden;">
    <!-- Day headers -->
    <div style="display:grid;grid-template-columns:repeat(7,1fr);background:var(--ink);border-radius:16px 16px 0 0;">
        <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day): ?>
        <div style="padding:14px;text-align:center;font-size:12px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:rgba(255,255,255,.6);"><?= $day ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Days grid -->
    <div style="display:grid;grid-template-columns:repeat(7,1fr);">
        <?php
        // Empty cells before month start
        for ($i = 0; $i < $firstDay; $i++):
        ?>
        <div style="min-height:120px;border-right:1px solid var(--border);border-bottom:1px solid var(--border);background:#fafafa;"></div>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++):
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $isToday = $dateStr === $today;
            $hasExp = isset($expByDay[$dateStr]);
            $hasInc = isset($incByDay[$dateStr]);
            $hasBills = isset($billsByDay[$dateStr]);
            $col = ($firstDay + $day - 1) % 7;
            $isWeekend = ($col === 0 || $col === 6);
        ?>
        <div onclick="showDayDetail('<?= $dateStr ?>')"
             style="min-height:120px;border-right:1px solid var(--border);border-bottom:1px solid var(--border);padding:10px;cursor:pointer;transition:background .15s;position:relative;<?= $isWeekend ? 'background:#fdfcff;' : '' ?><?= $isToday ? 'background:#f0fdf4;' : '' ?>"
             onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='<?= $isToday ? '#f0fdf4' : ($isWeekend ? '#fdfcff' : '#fff') ?>'">
            
            <!-- Day number -->
            <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:6px;">
                <span style="
                    <?= $isToday ? 'width:28px;height:28px;background:var(--emerald);color:#fff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700;' : '' ?>
                    font-size:14px;font-weight:<?= $isToday ? '700' : '600' ?>;
                    color:<?= $isToday ? '#fff' : ($isWeekend ? '#94a3b8' : 'var(--ink)') ?>;
                "><?= $day ?></span>
            </div>

            <!-- Income indicator -->
            <?php if ($hasInc): ?>
            <div style="background:#d1fae5;border-left:3px solid var(--emerald);border-radius:4px;padding:2px 5px;margin-bottom:2px;font-size:11px;font-weight:600;color:var(--emerald);white-space:nowrap;overflow:hidden;">
                +<?= $currency." " . number_format($incByDay[$dateStr]['total'], 0) ?>
            </div>
            <?php endif; ?>

            <!-- Expense indicator -->
            <?php if ($hasExp): ?>
            <div style="background:#ffe4e6;border-left:3px solid var(--rose);border-radius:4px;padding:2px 5px;margin-bottom:2px;font-size:11px;font-weight:600;color:var(--rose);white-space:nowrap;overflow:hidden;">
                -<?= $currency." " . number_format($expByDay[$dateStr]['total'], 0) ?>
            </div>
            <?php endif; ?>

            <!-- Bills -->
            <?php if ($hasBills): ?>
            <?php foreach(array_slice($billsByDay[$dateStr], 0, 1) as $bill): ?>
            <div style="background:#fef3c7;border-left:3px solid var(--amber);border-radius:4px;padding:2px 5px;font-size:10px;font-weight:600;color:var(--amber);white-space:nowrap;overflow:hidden;">
                📄 <?= htmlspecialchars($bill['name']) ?>
            </div>
            <?php endforeach; ?>
            <?php if(count($billsByDay[$dateStr]) > 1): ?>
            <div style="font-size:10px;color:var(--ink-soft);margin-top:1px;">+<?= count($billsByDay[$dateStr])-1 ?> more</div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endfor; ?>

        <?php
        $totalCells = $firstDay + $daysInMonth;
        $remaining = (7 - ($totalCells % 7)) % 7;
        for ($i = 0; $i < $remaining; $i++):
        ?>
        <div style="min-height:120px;border-right:1px solid var(--border);border-bottom:1px solid var(--border);background:#fafafa;"></div>
        <?php endfor; ?>
    </div>
</div>

<!-- Day Detail Modal -->
<div class="modal-overlay" id="dayModal">
<div class="modal-box" style="max-width:520px;">
    <button onclick="document.getElementById('dayModal').classList.remove('open')" style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--ink-soft);">&times;</button>
    <div class="modal-title" id="dayModalTitle">Day Details</div>
    <div id="dayModalContent" style="min-height:100px;">
        <div style="text-align:center;padding:30px;color:var(--ink-soft);">Loading...</div>
    </div>
</div>
</div>

<script>
async function showDayDetail(date) {
    document.getElementById('dayModal').classList.add('open');
    const formatted = new Date(date + 'T00:00:00').toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'});
    document.getElementById('dayModalTitle').textContent = formatted;
    document.getElementById('dayModalContent').innerHTML = '<div style="text-align:center;padding:30px;color:var(--ink-soft);">Loading...</div>';

    const res = await fetch('<?= APP_URL ?>/api/calendar.php?date=' + date);
    const data = await res.json();
    let html = '';

    if (data.income?.length > 0) {
        html += `<div style="margin-bottom:16px;"><div style="font-size:12px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--emerald);margin-bottom:8px;">💰 Income</div>`;
        data.income.forEach(inc => {
            html += `<div style="display:flex;justify-content:space-between;padding:8px 12px;background:#f0fdf4;border-radius:8px;margin-bottom:4px;">
                <span style="font-size:14px;">${inc.source || 'Income'} <span style="font-size:12px;color:var(--ink-soft);">(${inc.cat_name || 'Other'})</span></span>
                <span style="font-weight:700;color:var(--emerald);">+<?= $currency." " ?>${parseFloat(inc.amount).toFixed(2)}</span>
            </div>`;
        });
        html += '</div>';
    }

    if (data.expenses?.length > 0) {
        html += `<div style="margin-bottom:16px;"><div style="font-size:12px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">💸 Expenses</div>`;
        data.expenses.forEach(exp => {
            html += `<div style="display:flex;justify-content:space-between;padding:8px 12px;background:#fff5f5;border-radius:8px;margin-bottom:4px;">
                <span style="font-size:14px;">${exp.description || 'Expense'} <span style="font-size:12px;color:var(--ink-soft);">(${exp.cat_name || 'Other'})</span></span>
                <span style="font-weight:700;color:var(--rose);">-<?= $currency." " ?>${parseFloat(exp.amount).toFixed(2)}</span>
            </div>`;
        });
        html += '</div>';
    }

    if (data.bills?.length > 0) {
        html += `<div style="margin-bottom:16px;"><div style="font-size:12px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--amber);margin-bottom:8px;">📄 Bills Due</div>`;
        data.bills.forEach(bill => {
            html += `<div style="display:flex;justify-content:space-between;padding:8px 12px;background:#fffbeb;border-radius:8px;margin-bottom:4px;">
                <span style="font-size:14px;">${bill.name}</span>
                <span style="font-weight:700;color:var(--amber);"><?= $currency." " ?>${parseFloat(bill.amount).toFixed(2)}</span>
            </div>`;
        });
        html += '</div>';
    }

    if (!html) {
        html = `<div style="text-align:center;padding:40px;color:var(--ink-soft);">
            No activity on this day.
        </div>`;
    } else {
        const net = (data.totals?.income || 0) - (data.totals?.expenses || 0);
        html += `<div style="padding:12px;background:var(--bg);border-radius:10px;display:flex;justify-content:space-around;margin-top:8px;">
            <div style="text-align:center;"><div style="font-size:11px;color:var(--ink-soft);margin-bottom:2px;">Income</div><div style="font-weight:700;color:var(--emerald);"><?= $currency." " ?>${(data.totals?.income||0).toFixed(2)}</div></div>
            <div style="text-align:center;"><div style="font-size:11px;color:var(--ink-soft);margin-bottom:2px;">Expenses</div><div style="font-weight:700;color:var(--rose);"><?= $currency." " ?>${(data.totals?.expenses||0).toFixed(2)}</div></div>
            <div style="text-align:center;"><div style="font-size:11px;color:var(--ink-soft);margin-bottom:2px;">Net</div><div style="font-weight:700;color:${net>=0?'var(--emerald)':'var(--rose)'};"><?= $currency." " ?>${net.toFixed(2)}</div></div>
        </div>`;
    }

    document.getElementById('dayModalContent').innerHTML = html;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
