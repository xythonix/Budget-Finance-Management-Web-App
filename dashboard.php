<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
checkBudgetAlerts($_SESSION['user_id']);
$user = currentUser();
$stats = getDashboardStats($user['id']);
$trend = getMonthlyTrend($user['id'], 6);
$categorySpending = getCategorySpending($user['id']);
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Dashboard';

// Recent transactions
$db = getDB();
$stmt = $db->prepare("
    SELECT 'expense' as type, e.id, e.amount, e.description, e.date, ec.name as category, ec.color, ec.icon
    FROM expenses e LEFT JOIN expense_categories ec ON e.category_id = ec.id
    WHERE e.user_id = ?
    UNION ALL
    SELECT 'income' as type, i.id, i.amount, i.source as description, i.date, ic.name as category, ic.color, ic.icon
    FROM income i LEFT JOIN income_categories ic ON i.category_id = ic.id
    WHERE i.user_id = ?
    ORDER BY date DESC, id DESC LIMIT 8
");
$stmt->execute([$user['id'], $user['id']]);
$recentTx = $stmt->fetchAll();

// Budget progress
$stmt = $db->prepare("
    SELECT b.*, ec.name as cat_name, ec.color,
    COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.user_id=b.user_id AND e.category_id=b.category_id AND e.date>=b.start_date AND e.date<=b.end_date),0) as spent_actual
    FROM budgets b LEFT JOIN expense_categories ec ON b.category_id=ec.id
    WHERE b.user_id=? AND b.is_active=1 LIMIT 4
");
$stmt->execute([$user['id']]);
$budgets = $stmt->fetchAll();

// Top savings goals
$stmt = $db->prepare("SELECT * FROM savings_goals WHERE user_id=? AND is_completed=0 ORDER BY deadline ASC LIMIT 3");
$stmt->execute([$user['id']]);
$goals = $stmt->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Top stats row -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(400px,1fr));gap:16px;margin-bottom:24px;">
    <!-- Total Balance -->
    <div class="stat-card">
        <div class="accent-line" style="background:linear-gradient(90deg,#059669,#0d9488);"></div>
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;">
            <div>
                <div style="font-size:12px;font-weight:600;color:var(--ink-soft);text-transform:uppercase;letter-spacing:.5px;">Total Balance</div>
                <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:900;color:var(--ink);margin-top:4px;"><?= formatCurrency($stats['total_balance'], $currency." ") ?></div>
            </div>
            <div style="width:42px;height:42px;background:var(--emerald-light);border-radius:12px;display:flex;align-items:center;justify-content:center;color:var(--emerald);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </div>
        </div>
        <div style="font-size:13px;color:var(--ink-soft);">Across all accounts</div>
    </div>

    <!-- Monthly Income -->
    <div class="stat-card">
        <div class="accent-line" style="background:linear-gradient(90deg,#3b82f6,#06b6d4);"></div>
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;">
            <div>
                <div style="font-size:12px;font-weight:600;color:var(--ink-soft);text-transform:uppercase;letter-spacing:.5px;">Monthly Income</div>
                <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:900;color:var(--ink);margin-top:4px;"><?= formatCurrency($stats['monthly_income'], $currency." ") ?></div>
            </div>
            <div style="width:42px;height:42px;background:#dbeafe;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#3b82f6;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
            </div>
        </div>
        <div class="badge badge-green" style="font-size:11px;"><?= date('F Y') ?></div>
    </div>

    <!-- Monthly Expenses -->
    <div class="stat-card">
        <div class="accent-line" style="background:linear-gradient(90deg,#e11d48,#f97316);"></div>
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;">
            <div>
                <div style="font-size:12px;font-weight:600;color:var(--ink-soft);text-transform:uppercase;letter-spacing:.5px;">Monthly Expenses</div>
                <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:900;color:var(--ink);margin-top:4px;"><?= formatCurrency($stats['monthly_expenses'], $currency." ") ?></div>
            </div>
            <div style="width:42px;height:42px;background:var(--rose-light);border-radius:12px;display:flex;align-items:center;justify-content:center;color:var(--rose);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
            </div>
        </div>
        <div class="badge badge-red" style="font-size:11px;"><?= $stats['monthly_income'] > 0 ? round(($stats['monthly_expenses']/$stats['monthly_income'])*100) : 0 ?>% of income</div>
    </div>

    <!-- Net Worth -->
    <div class="stat-card">
        <div class="accent-line" style="background:linear-gradient(90deg,#7c3aed,#ec4899);"></div>
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:12px;">
            <div>
                <div style="font-size:12px;font-weight:600;color:var(--ink-soft);text-transform:uppercase;letter-spacing:.5px;">Net Worth</div>
                <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:900;color:var(--ink);margin-top:4px;"><?= formatCurrency($stats['net_worth'], $currency." ") ?></div>
            </div>
            <div style="width:42px;height:42px;background:var(--violet-light);border-radius:12px;display:flex;align-items:center;justify-content:center;color:var(--violet);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>
        <div class="badge <?= $stats['net_worth'] >= 0 ? 'badge-green' : 'badge-red' ?>" style="font-size:11px;">
            <?= $stats['net_worth'] >= 0 ? 'Assets > Liabilities' : 'Liabilities > Assets' ?>
        </div>
    </div>
</div>

<!-- Charts Row -->
<style>
/* .charts-row { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px; }
@media(max-width:1024px){ .charts-row { grid-template-columns:1fr; } } */
</style>
<div class="charts-row">
    <!-- Income vs Expense Chart -->
    <div class="card" style="margin-bottom:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <div>
                <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Income vs Expenses</h3>
                <p style="font-size:13px;color:var(--ink-soft);margin:4px 0 0;">Last 6 months comparison</p>
            </div>
            <div style="display:flex;gap:12px;font-size:12px;">
                <span style="display:flex;align-items:center;gap:5px;"><span style="width:10px;height:10px;background:#059669;border-radius:3px;display:inline-block;"></span>Income</span>
                <span style="display:flex;align-items:center;gap:5px;"><span style="width:10px;height:10px;background:#e11d48;border-radius:3px;display:inline-block;"></span>Expenses</span>
            </div>
        </div>
        <canvas id="trendChart" style="max-height:220px;"></canvas>
    </div>

    <!-- Category Pie -->
    <div class="card" style="margin-bottom:24px;">
        <div style="margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Spending by Category</h3>
            <p style="font-size:13px;color:var(--ink-soft);margin:4px 0 0;">This month</p>
        </div>
        <?php if (!empty($categorySpending)): ?>
        <canvas id="pieChart" style="max-height:160px;"></canvas>
        <div style="margin-top:12px;display:flex;flex-direction:column;gap:6px;">
            <?php foreach(array_slice($categorySpending,0,4) as $cat): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;">
                <span style="display:flex;align-items:center;gap:6px;">
                    <span style="width:8px;height:8px;background:<?= htmlspecialchars($cat['color']) ?>;border-radius:50%;display:inline-block;"></span>
                    <?= htmlspecialchars($cat['name']) ?>
                </span>
                <span style="font-weight:600;"><?= formatCurrency($cat['total'], $currency." ") ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:40px 20px;color:var(--ink-soft);">No expense data yet</div>
        <?php endif; ?>
    </div>
</div>

<!-- Middle Row: Financial Health + Recent + Budget -->
<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;margin-bottom:24px;">
    <!-- Financial Health -->
    <div class="card" style="display:flex;flex-direction:column;gap:16px;">
        <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Financial Health</h3>
        
        <!-- Score -->
        <div style="text-align:center;padding:16px 0;">
            <?php
            $score = $stats['health_score'];
            $scoreColor = $score >= 70 ? '#059669' : ($score >= 40 ? '#d97706' : '#e11d48');
            $scoreLabel = $score >= 70 ? 'Excellent' : ($score >= 40 ? 'Good' : 'Needs Work');
            ?>
            <div style="position:relative;width:100px;height:100px;margin:auto;">
                <svg viewBox="0 0 100 100" style="transform:rotate(-90deg);width:100%;height:100%;">
                    <circle cx="50" cy="50" r="42" fill="none" stroke="#e2e8f0" stroke-width="8"/>
                    <circle cx="50" cy="50" r="42" fill="none" stroke="<?= $scoreColor ?>" stroke-width="8"
                        stroke-dasharray="<?= round($score * 2.638) ?> 263.8"
                        stroke-linecap="round"/>
                </svg>
                <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                    <span style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;color:<?= $scoreColor ?>;"><?= $score ?></span>
                    <span style="font-size:10px;color:var(--ink-soft);">/ 100</span>
                </div>
            </div>
            <div style="font-weight:700;font-size:16px;color:<?= $scoreColor ?>;margin-top:8px;"><?= $scoreLabel ?></div>
        </div>

        <!-- Metrics -->
        <?php
        $metrics = [
            ['Savings Rate', $stats['savings_rate'] . '%', $stats['savings_rate'] >= 20 ? 'green' : 'amber'],
            ['Monthly Savings', formatCurrency(max(0, $stats['monthly_income'] - $stats['monthly_expenses']), $currency." "), $stats['monthly_income'] > $stats['monthly_expenses'] ? 'green' : 'red'],
            ['Expense Ratio', ($stats['monthly_income'] > 0 ? round(($stats['monthly_expenses']/$stats['monthly_income'])*100) : 0) . '%', ($stats['monthly_expenses'] <= $stats['monthly_income'] * 0.7) ? 'green' : 'red'],
        ];
        foreach ($metrics as [$label, $value, $color]):
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--bg);border-radius:10px;">
            <span style="font-size:13px;color:var(--ink-soft);"><?= $label ?></span>
            <span class="badge badge-<?= $color ?>"><?= $value ?></span>
        </div>
        <?php endforeach; ?>

        <?php if (!empty($stats['upcoming_bills'])): ?>
        <div>
            <div style="font-size:13px;font-weight:600;color:var(--ink-mid);margin-bottom:8px;">Upcoming Bills</div>
            <?php foreach($stats['upcoming_bills'] as $bill): ?>
            <div style="display:flex;justify-content:space-between;font-size:13px;padding:6px 0;border-bottom:1px solid var(--border);">
                <span><?= htmlspecialchars($bill['name']) ?></span>
                <span style="font-weight:600;color:var(--rose);"><?= formatCurrency($bill['amount'],$currency." ") ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Recent Transactions</h3>
            <a href="<?= APP_URL ?>/pages/expenses.php" style="font-size:13px;color:var(--emerald);font-weight:600;text-decoration:none;">View all →</a>
        </div>
        <div style="display:flex;flex-direction:column;gap:2px;">
            <?php if(empty($recentTx)): ?>
            <div style="text-align:center;padding:40px;color:var(--ink-soft);">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:auto;display:block;margin-bottom:8px;opacity:.4;"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                No transactions yet. Start by adding income or expenses.
            </div>
            <?php else: ?>
            <?php foreach($recentTx as $tx): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;transition:background .15s;" onmouseover="this.style.background='var(--bg)'" onmouseout="this.style.background='transparent'">
                <div style="width:38px;height:38px;background:<?= htmlspecialchars($tx['color'] ?? '#e2e8f0') ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:16px;">
                    <?php
                    $icons = ['food'=>'🍔','transport'=>'🚗','bills'=>'📄','shopping'=>'🛍️','rent'=>'🏠','health'=>'💊','education'=>'📚','entertainment'=>'🎮','travel'=>'✈️','salary'=>'💼','freelance'=>'💻','investment'=>'📈','gift'=>'🎁','other'=>'💰'];
                    $iconKey = strtolower(explode(' ',$tx['category']??'other')[0]);
                    echo $icons[$iconKey] ?? '💳';
                    ?>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:14px;font-weight:600;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($tx['description'] ?? 'Transaction') ?></div>
                    <div style="font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($tx['category'] ?? 'Uncategorized') ?> • <?= date('M j', strtotime($tx['date'])) ?></div>
                </div>
                <div style="font-size:15px;font-weight:700;<?= $tx['type']==='income' ? 'color:var(--emerald)' : 'color:var(--rose)' ?>;">
                    <?= $tx['type']==='income' ? '+' : '-' ?><?= formatCurrency($tx['amount'], $currency." ") ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Savings Goals + Budget Progress Row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <!-- Savings Goals -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Savings Goals</h3>
            <a href="<?= APP_URL ?>/pages/savings.php" style="font-size:13px;color:var(--emerald);font-weight:600;text-decoration:none;">Manage →</a>
        </div>
        <?php if(empty($goals)): ?>
        <div style="text-align:center;padding:30px;color:var(--ink-soft);font-size:14px;">No goals yet. <a href="<?= APP_URL ?>/pages/savings.php" style="color:var(--emerald);">Create one!</a></div>
        <?php else: ?>
        <?php foreach($goals as $goal):
            $pct = $goal['target_amount'] > 0 ? min(100, round(($goal['saved_amount']/$goal['target_amount'])*100)) : 0;
            $daysLeft = $goal['deadline'] ? ceil((strtotime($goal['deadline']) - time()) / 86400) : null;
        ?>
        <div style="margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:8px;">
                <div>
                    <div style="font-size:14px;font-weight:600;"><?= htmlspecialchars($goal['name']) ?></div>
                    <div style="font-size:12px;color:var(--ink-soft);"><?= formatCurrency($goal['saved_amount'],$currency." ") ?> of <?= formatCurrency($goal['target_amount'],$currency) ?></div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:15px;font-weight:700;color:<?= htmlspecialchars($goal['color']) ?>;"><?= $pct ?>%</div>
                    <?php if($daysLeft !== null): ?>
                    <div style="font-size:11px;color:var(--ink-soft);"><?= $daysLeft ?> days left</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= htmlspecialchars($goal['color']) ?>;"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Budget Progress -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0;">Budget Progress</h3>
            <a href="<?= APP_URL ?>/pages/budgets.php" style="font-size:13px;color:var(--emerald);font-weight:600;text-decoration:none;">Manage →</a>
        </div>
        <?php if(empty($budgets)): ?>
        <div style="text-align:center;padding:30px;color:var(--ink-soft);font-size:14px;">No budgets yet. <a href="<?= APP_URL ?>/pages/budgets.php" style="color:var(--emerald);">Create one!</a></div>
        <?php else: ?>
        <?php foreach($budgets as $budget):
            $pct = $budget['amount'] > 0 ? min(100,round(($budget['spent_actual']/$budget['amount'])*100)) : 0;
            $barColor = $pct >= 100 ? '#e11d48' : ($pct >= 80 ? '#d97706' : '#059669');
        ?>
        <div style="margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <span style="font-size:14px;font-weight:600;"><?= htmlspecialchars($budget['name']) ?></span>
                <span style="font-size:13px;color:var(--ink-soft);"><?= formatCurrency($budget['spent_actual'],$currency." ") ?> / <?= formatCurrency($budget['amount'],$currency) ?></span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>;"></div>
            </div>
            <div style="font-size:11px;color:<?= $barColor ?>;margin-top:4px;font-weight:600;"><?= $pct ?>% used</div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Trend Chart
const trendCtx = document.getElementById('trendChart');
if (trendCtx) {
    const trendData = <?= json_encode($trend) ?>;
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: trendData.map(d => d.month),
            datasets: [
                {
                    label: 'Income',
                    data: trendData.map(d => d.income),
                    backgroundColor: 'rgba(5,150,105,.85)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: 'Expenses',
                    data: trendData.map(d => d.expenses),
                    backgroundColor: 'rgba(225,29,72,.75)',
                    borderRadius: 6,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,.04)' },
                    ticks: { font: { family: 'Instrument Sans', size: 11 }, color: '#64748b',
                        callback: v => '<?= $currency," " ?>' + v.toLocaleString()
                    }
                },
                x: { grid: { display: false }, ticks: { font: { family: 'Instrument Sans', size: 11 }, color: '#64748b' } }
            }
        }
    });
}

// Pie Chart
const pieCtx = document.getElementById('pieChart');
if (pieCtx) {
    const catData = <?= json_encode($categorySpending) ?>;
    if (catData.length > 0) {
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: catData.map(d => d.name),
                datasets: [{
                    data: catData.map(d => parseFloat(d.total)),
                    backgroundColor: catData.map(d => d.color),
                    borderWidth: 2,
                    borderColor: '#fff',
                }]
            },
            options: {
                responsive: true,
                cutout: '65%',
                plugins: { legend: { display: false } }
            }
        });
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>