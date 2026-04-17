<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$user = currentUser();
$db = getDB();
$currency = $user['currency_symbol'] ?? '$';
$pageTitle = 'Reports & Analytics';

$year = (int)($_GET['year'] ?? date('Y'));

// Yearly income vs expenses by month
$monthlyData = [];
for ($m = 1; $m <= 12; $m++) {
    $monthStr = sprintf('%04d-%02d', $year, $m);
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$user['id'],$monthStr]); $inc = (float)$stmt->fetchColumn();
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$user['id'],$monthStr]); $exp = (float)$stmt->fetchColumn();
    $monthlyData[] = ['month'=>date('M',mktime(0,0,0,$m,1)),'income'=>$inc,'expenses'=>$exp,'savings'=>max(0,$inc-$exp)];
}

// Category breakdown this year
$stmt = $db->prepare("
    SELECT ec.name, ec.color, SUM(e.amount) as total
    FROM expenses e JOIN expense_categories ec ON e.category_id=ec.id
    WHERE e.user_id=? AND YEAR(e.date)=?
    GROUP BY ec.id ORDER BY total DESC LIMIT 10
");
$stmt->execute([$user['id'],$year]);
$catData = $stmt->fetchAll();

// Top merchants
$stmt = $db->prepare("SELECT merchant, COUNT(*) as cnt, SUM(amount) as total FROM expenses WHERE user_id=? AND YEAR(date)=? AND merchant!='' GROUP BY merchant ORDER BY total DESC LIMIT 8");
$stmt->execute([$user['id'],$year]);
$merchants = $stmt->fetchAll();

// Yearly totals
$totalIncome   = array_sum(array_column($monthlyData,'income'));
$totalExpenses = array_sum(array_column($monthlyData,'expenses'));
$totalSavings  = max(0,$totalIncome-$totalExpenses);
$savingsRate   = $totalIncome > 0 ? round(($totalSavings/$totalIncome)*100,1) : 0;

// Daily spending heatmap this year
$stmt = $db->prepare("SELECT DATE_FORMAT(date,'%Y-%m-%d') as d, SUM(amount) as total FROM expenses WHERE user_id=? AND YEAR(date)=? GROUP BY d");
$stmt->execute([$user['id'],$year]);
$heatmap = [];
foreach($stmt->fetchAll() as $r) $heatmap[$r['d']] = (float)$r['total'];
$maxDay = $heatmap ? max($heatmap) : 1;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<!-- Year selector -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <h2 style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;margin:0;"><?= $year ?> Financial Report</h2>
        <p style="font-size:14px;color:var(--ink-soft);margin:4px 0 0;">Complete yearly analysis</p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <a href="?year=<?= $year-1 ?>" class="btn btn-outline">&laquo; <?= $year-1 ?></a>
        <span style="font-weight:700;padding:8px 16px;background:var(--ink);color:#fff;border-radius:10px;"><?= $year ?></span>
        <?php if($year < date('Y')): ?><a href="?year=<?= $year+1 ?>" class="btn btn-outline"><?= $year+1 ?> &raquo;</a><?php endif; ?>
        <a href="<?= APP_URL ?>/api/export.php?type=all" class="btn btn-outline">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export All
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
    <div class="stat-card"><div class="accent-line" style="background:var(--emerald);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total Income</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--emerald);"><?= formatCurrency($totalIncome,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--rose);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total Expenses</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--rose);"><?= formatCurrency($totalExpenses,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--sky);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Total Savings</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--sky);"><?= formatCurrency($totalSavings,$currency." ") ?></div>
    </div>
    <div class="stat-card"><div class="accent-line" style="background:var(--violet);"></div>
        <div style="font-size:12px;color:var(--ink-soft);margin-bottom:4px;">Savings Rate</div>
        <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--violet);"><?= $savingsRate ?>%</div>
        <div class="progress-bar" style="margin-top:8px;"><div class="progress-fill" style="width:<?= $savingsRate ?>%;background:var(--violet);"></div></div>
    </div>
</div>

<!-- Charts Row 1 -->
<div style="display:grid;grid-template-columns:3fr 2fr;gap:20px;margin-bottom:24px;">
    <div class="card">
        <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">Monthly Income vs Expenses</h3>
        <canvas id="yearlyChart" style="max-height:260px;"></canvas>
    </div>
    <div class="card">
        <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">Spending by Category</h3>
        <?php if(!empty($catData)): ?>
        <canvas id="catPieChart" style="max-height:180px;"></canvas>
        <div style="margin-top:12px;display:flex;flex-direction:column;gap:5px;max-height:130px;overflow-y:auto;">
            <?php foreach($catData as $cat): ?>
            <div style="display:flex;justify-content:space-between;font-size:12px;">
                <span style="display:flex;align-items:center;gap:6px;"><span style="width:8px;height:8px;background:<?= htmlspecialchars($cat['color']) ?>;border-radius:50%;display:inline-block;"></span><?= htmlspecialchars($cat['name']) ?></span>
                <span style="font-weight:600;"><?= formatCurrency($cat['total'],$currency." ") ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?><div style="text-align:center;padding:40px;color:var(--ink-soft);">No expense data for this year.</div><?php endif; ?>
    </div>
</div>

<!-- Monthly Savings Line Chart -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">Monthly Savings Trend</h3>
    <canvas id="savingsChart" style="max-height:200px;"></canvas>
</div>

<!-- Spending Heatmap -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">Daily Spending Heatmap — <?= $year ?></h3>
    <div style="overflow-x:auto;">
        <div style="display:flex;gap:3px;flex-wrap:nowrap;">
            <?php
            $startOfYear = new DateTime("$year-01-01");
            $endOfYear   = new DateTime("$year-12-31");
            $startDow    = (int)$startOfYear->format('w');
            // blanks
            for($i=0;$i<$startDow;$i++) echo '<div style="width:14px;height:14px;"></div>';
            $cur = clone $startOfYear;
            while ($cur <= $endOfYear):
                $d = $cur->format('Y-m-d');
                $amt = $heatmap[$d] ?? 0;
                $intensity = $maxDay > 0 ? min(1, $amt / $maxDay) : 0;
                $alpha = $amt > 0 ? max(0.15, $intensity) : 0;
                $dow = (int)$cur->format('w');
                if ($dow === 0 && $cur != $startOfYear) echo '<div style="width:0;"></div>';
            ?>
            <div title="<?= $d ?>: <?= formatCurrency($amt,$currency." ") ?>"
                 style="width:14px;height:14px;background:<?= $amt>0 ? "rgba(5,150,105,$alpha)" : '#e2e8f0' ?>;border-radius:2px;cursor:pointer;"
                 onclick="filterByDate('<?= $d ?>')"></div>
            <?php
                $cur->modify('+1 day');
            endwhile; ?>
        </div>
        <div style="display:flex;gap:6px;align-items:center;margin-top:8px;font-size:12px;color:var(--ink-soft);">
            Less <div style="width:14px;height:14px;background:#e2e8f0;border-radius:2px;"></div>
            <div style="width:14px;height:14px;background:rgba(5,150,105,.3);border-radius:2px;"></div>
            <div style="width:14px;height:14px;background:rgba(5,150,105,.6);border-radius:2px;"></div>
            <div style="width:14px;height:14px;background:rgba(5,150,105,1);border-radius:2px;"></div>
            More
        </div>
    </div>
</div>

<!-- Top Merchants -->
<?php if(!empty($merchants)): ?>
<div class="card">
    <h3 style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">Top Merchants</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
    <?php foreach($merchants as $m): $pct = $totalExpenses > 0 ? round(($m['total']/$totalExpenses)*100,1) : 0; ?>
    <div style="padding:12px 16px;background:var(--bg);border-radius:12px;">
        <div style="font-weight:700;font-size:14px;margin-bottom:4px;"><?= htmlspecialchars($m['merchant']) ?></div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
            <span style="color:var(--ink-soft);"><?= $m['cnt'] ?> transactions</span>
            <span style="font-weight:700;color:var(--rose);"><?= formatCurrency($m['total'],$currency." ") ?></span>
        </div>
        <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%;background:var(--rose);"></div></div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
const mData = <?= json_encode($monthlyData) ?>;
const months = mData.map(d=>d.month);
const currency = '<?= addslashes($currency." ") ?>';

// Yearly bar chart
new Chart(document.getElementById('yearlyChart'), {
    type:'bar',
    data:{
        labels:months,
        datasets:[
            {label:'Income',data:mData.map(d=>d.income),backgroundColor:'rgba(5,150,105,.8)',borderRadius:4,borderSkipped:false},
            {label:'Expenses',data:mData.map(d=>d.expenses),backgroundColor:'rgba(225,29,72,.75)',borderRadius:4,borderSkipped:false}
        ]
    },
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{labels:{font:{family:'Instrument Sans'}}}},scales:{y:{beginAtZero:true,grid:{color:'rgba(0,0,0,.04)'},ticks:{callback:v=>currency+v.toLocaleString(),font:{family:'Instrument Sans',size:11}}},x:{grid:{display:false},ticks:{font:{family:'Instrument Sans',size:11}}}}}
});

// Category pie
<?php if(!empty($catData)): ?>
new Chart(document.getElementById('catPieChart'), {
    type:'doughnut',
    data:{
        labels:<?= json_encode(array_column($catData,'name')) ?>,
        datasets:[{data:<?= json_encode(array_map(fn($c)=>(float)$c['total'],$catData)) ?>,backgroundColor:<?= json_encode(array_column($catData,'color')) ?>,borderWidth:2,borderColor:'#fff'}]
    },
    options:{responsive:true,cutout:'60%',plugins:{legend:{display:false}}}
});
<?php endif; ?>

// Savings line chart
new Chart(document.getElementById('savingsChart'), {
    type:'line',
    data:{
        labels:months,
        datasets:[{
            label:'Savings',
            data:mData.map(d=>d.savings),
            borderColor:'#0284c7',backgroundColor:'rgba(2,132,199,.08)',
            fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#0284c7',borderWidth:2
        }]
    },
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'rgba(0,0,0,.04)'},ticks:{callback:v=>currency+v.toLocaleString(),font:{family:'Instrument Sans',size:11}}},x:{grid:{display:false},ticks:{font:{family:'Instrument Sans',size:11}}}}}
});

function filterByDate(date) {
    window.open('<?= APP_URL ?>/pages/expenses.php?month='+date.substring(0,7),'_self');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
