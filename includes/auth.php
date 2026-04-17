<?php
// ============================================================
// Authentication & Helper Functions
// ============================================================
require_once __DIR__ . '/../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function currentUser(): array {
    if (!isLoggedIn()) return [];
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: [];
    }
    return $user;
}

function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function json_response(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

function formatCurrency(float $amount, string $symbol = null, int $decimals = 2): string {
    if ($symbol === null) {
        $user = currentUser();
        $symbol = $user['currency_symbol'] ?? '$';
    }
    return $symbol . number_format($amount, $decimals);
}

function getClientIP(): string {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function getBrowserInfo(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

function logLoginHistory(int $userId, string $status = 'success'): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO login_history (user_id, ip_address, device_info, status) VALUES (?,?,?,?)");
        $stmt->execute([$userId, getClientIP(), getBrowserInfo(), $status]);
    } catch (Exception $e) {}
}

function createNotification(int $userId, string $title, string $message, string $type = 'info', string $link = ''): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)");
        $stmt->execute([$userId, $title, $message, $type, $link]);
    } catch (Exception $e) {}
}

function getUnreadNotifications(int $userId): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function checkBudgetAlerts(int $userId): void {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT b.*, ec.name as cat_name,
        COALESCE((SELECT SUM(e.amount) FROM expenses e 
            WHERE e.user_id = b.user_id 
            AND e.category_id = b.category_id 
            AND e.date >= b.start_date 
            AND e.date <= b.end_date),0) as actual_spent
        FROM budgets b
        LEFT JOIN expense_categories ec ON b.category_id = ec.id
        WHERE b.user_id = ? AND b.is_active = 1
    ");
    $stmt->execute([$userId]);
    $budgets = $stmt->fetchAll();
    foreach ($budgets as $budget) {
        $pct = $budget['amount'] > 0 ? ($budget['actual_spent'] / $budget['amount']) * 100 : 0;
        if ($pct >= $budget['alert_at'] && $pct < 100) {
            $exists = $db->prepare("SELECT id FROM notifications WHERE user_id=? AND title=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
            $exists->execute([$userId, "Budget Alert: {$budget['name']}"]);
            if (!$exists->fetch()) {
                createNotification($userId, "Budget Alert: {$budget['name']}", "You've used " . round($pct) . "% of your {$budget['name']} budget.", 'budget', 'pages/budgets.php');
            }
        }
    }
}

function getDashboardStats(int $userId): array {
    $db = getDB();
    $currentMonth = date('Y-m');

    // Monthly income
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM income WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$userId, $currentMonth]);
    $monthlyIncome = $stmt->fetchColumn();

    // Monthly expenses
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$userId, $currentMonth]);
    $monthlyExpenses = $stmt->fetchColumn();

    // Total balance across all accounts
    $stmt = $db->prepare("SELECT COALESCE(SUM(balance),0) as total FROM accounts WHERE user_id=? AND is_active=1");
    $stmt->execute([$userId]);
    $totalBalance = $stmt->fetchColumn();

    // Net worth
    $stmt = $db->prepare("SELECT COALESCE(SUM(value),0) as total FROM assets WHERE user_id=?");
    $stmt->execute([$userId]);
    $assets = $stmt->fetchColumn();
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM liabilities WHERE user_id=?");
    $stmt->execute([$userId]);
    $liabilities = $stmt->fetchColumn();

    // Savings (goals)
    $stmt = $db->prepare("SELECT COALESCE(SUM(saved_amount),0) as total FROM savings_goals WHERE user_id=? AND is_completed=0");
    $stmt->execute([$userId]);
    $savings = $stmt->fetchColumn();

    // Financial health score (0-100)
    $savingsRate = $monthlyIncome > 0 ? (($monthlyIncome - $monthlyExpenses) / $monthlyIncome) * 100 : 0;
    $healthScore = min(100, max(0, round($savingsRate * 1.5)));

    // Upcoming bills (next 7 days)
    $stmt = $db->prepare("SELECT * FROM bills WHERE user_id=? AND status='pending' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) ORDER BY due_date ASC LIMIT 5");
    $stmt->execute([$userId]);
    $upcomingBills = $stmt->fetchAll();

    return [
        'monthly_income' => (float)$monthlyIncome,
        'monthly_expenses' => (float)$monthlyExpenses,
        'total_balance' => (float)$totalBalance,
        'net_worth' => (float)($assets - $liabilities),
        'savings' => (float)$savings,
        'health_score' => $healthScore,
        'savings_rate' => round($savingsRate, 1),
        'upcoming_bills' => $upcomingBills,
    ];
}

function getMonthlyTrend(int $userId, int $months = 6): array {
    $db = getDB();
    $result = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $label = date('M Y', strtotime("-$i months"));

        $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
        $stmt->execute([$userId, $month]);
        $inc = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND DATE_FORMAT(date,'%Y-%m')=?");
        $stmt->execute([$userId, $month]);
        $exp = $stmt->fetchColumn();

        $result[] = ['month' => $label, 'income' => (float)$inc, 'expenses' => (float)$exp];
    }
    return $result;
}

function getCategorySpending(int $userId): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT ec.name, ec.color, COALESCE(SUM(e.amount),0) as total
        FROM expense_categories ec
        LEFT JOIN expenses e ON e.category_id = ec.id AND e.user_id = ? AND DATE_FORMAT(e.date,'%Y-%m') = ?
        WHERE (ec.user_id = ? OR ec.is_default = 1)
        GROUP BY ec.id
        HAVING total > 0
        ORDER BY total DESC
        LIMIT 8
    ");
    $stmt->execute([$userId, date('Y-m'), $userId]);
    return $stmt->fetchAll();
}
