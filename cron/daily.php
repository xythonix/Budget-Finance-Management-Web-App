<?php
/**
 * Cron Job — Run daily to send bill reminders and budget alerts
 * Add to crontab: 0 8 * * * php /path/to/financeapp/cron/daily.php
 */
define('CRON_RUN', true);
require_once __DIR__ . '/../includes/auth.php';

$db = getDB();

// Get all active users
$users = $db->query("SELECT * FROM users WHERE is_active=1")->fetchAll();
$processed = 0;

foreach ($users as $user) {
    // 1. Bill reminders
    $stmt = $db->prepare("
        SELECT * FROM bills 
        WHERE user_id=? AND status='pending' AND is_active=1
        AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL reminder_days DAY)
    ");
    $stmt->execute([$user['id']]);
    $dueBills = $stmt->fetchAll();

    foreach ($dueBills as $bill) {
        $daysLeft = ceil((strtotime($bill['due_date']) - time()) / 86400);
        $msgTitle = "Bill Due: {$bill['name']}";
        $msgBody  = "Your bill '{$bill['name']}' of {$user['currency_symbol']}{$bill['amount']} is due in {$daysLeft} day(s).";
        // Check not already sent today
        $already = $db->prepare("SELECT id FROM notifications WHERE user_id=? AND title=? AND DATE(created_at)=CURDATE()");
        $already->execute([$user['id'], $msgTitle]);
        if (!$already->fetch()) {
            createNotification($user['id'], $msgTitle, $msgBody, 'bill', 'pages/bills.php');
        }
    }

    // 2. Overdue bills — mark overdue
    $db->prepare("UPDATE bills SET status='overdue' WHERE user_id=? AND status='pending' AND due_date < CURDATE()")
       ->execute([$user['id']]);

    // 3. Budget alerts
    checkBudgetAlerts($user['id']);

    // 4. Savings milestone notifications
    $stmt = $db->prepare("SELECT * FROM savings_goals WHERE user_id=? AND is_completed=0");
    $stmt->execute([$user['id']]);
    $goals = $stmt->fetchAll();
    foreach ($goals as $goal) {
        $pct = $goal['target_amount'] > 0 ? ($goal['saved_amount'] / $goal['target_amount']) * 100 : 0;
        foreach ([25, 50, 75, 90] as $milestone) {
            if ($pct >= $milestone) {
                $mTitle = "Savings Milestone: {$goal['name']}";
                $already = $db->prepare("SELECT id FROM notifications WHERE user_id=? AND title=? AND message LIKE ?");
                $already->execute([$user['id'], $mTitle, "%$milestone%%"]);
                if (!$already->fetch()) {
                    createNotification($user['id'], $mTitle, "You've reached {$milestone}% of your '{$goal['name']}' goal! Keep going!", 'saving', 'pages/savings.php');
                }
            }
        }
    }

    $processed++;
}

echo "Cron completed. Processed {$processed} users.\n";
