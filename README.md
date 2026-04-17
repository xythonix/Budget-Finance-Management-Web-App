# 💰 FinanceFlow — Complete Finance Management System

A full-featured personal finance management system built with **PHP, MySQL, AJAX, SweetAlert2, TailwindCSS & Chart.js**.

---

## ✨ Features

### 🔐 Authentication & Security
- User registration & login with email verification
- Password hashing (bcrypt, cost 12)
- Forgot/reset password with token expiry
- Google & GitHub OAuth social login
- Login history & activity tracking
- Session management & device tracking
- Multiple profile types: Personal, Family, Business

### 📊 Dashboard
- Total balance, monthly income/expenses, net worth
- Financial health score (0–100)
- Income vs Expense bar chart (6-month trend)
- Category spending doughnut chart
- Recent transactions
- Budget progress bars
- Savings goals progress
- Upcoming bills alert

### 💸 Income Management
- Track salary, freelance, investment, business, passive, bonus, gift income
- Recurring income (weekly/monthly/yearly)
- Full CRUD with category management
- Export to CSV

### 🧾 Expense Management
- Full CRUD with receipt upload support
- Custom categories + subcategories (per user)
- Tags, merchant, location tracking
- Payment method tracking
- Recurring expenses
- Advanced filters (month, category, payment method)
- Export to CSV

### 📅 Calendar View
- Beautiful month calendar showing daily income/expenses/bills
- Click any day to see full breakdown
- Previous/next month navigation
- Color-coded indicators

### 📋 Budget Planning
- Monthly, weekly, yearly budgets
- Per-category budgets
- Visual progress bars with color alerts (green/amber/red)
- Auto-notifications when nearing budget limit

### 🎯 Savings Goals
- Create goals with target amount, deadline & color
- Track progress with percentage & days remaining
- Monthly payment needed calculator
- Add funds to goals
- Auto-completion detection with notification
- Milestone notifications (25%, 50%, 75%, 90%)

### 📄 Bills & Subscriptions
- Track recurring bills (Netflix, Internet, Electricity, etc.)
- Due date tracking with overdue detection
- Mark as paid (auto-creates next cycle)
- Billing cycle: weekly/monthly/quarterly/yearly
- Reminder days setting

### 📈 Financial Reports & Analytics
- Yearly income vs expenses bar chart
- Monthly savings line chart
- Category spending pie chart
- Daily spending heatmap (GitHub-style)
- Top merchants ranking
- KPIs: Total income, expenses, savings, savings rate
- Year-by-year navigation

### 💎 Net Worth Tracking
- Assets: bank, cash, investment, property, vehicle, other
- Liabilities: loans, credit cards, mortgages
- Net Worth = Total Assets – Total Liabilities
- Account balances auto-included in assets

### 🏦 Accounts System
- Cash, bank, credit card, PayPal, crypto, investment accounts
- Custom colors & icons
- Transfer money between accounts (with full audit trail)
- Recent transactions preview per account

### 📊 Investment Tracking
- Stocks, crypto, mutual funds, real estate, bonds
- Track quantity, buy price, current price
- Real-time P&L calculation (profit/loss & percentage)
- Portfolio total value display
- Update current price anytime

### 💳 Debt Tracker
- Track loans, credit cards, mortgages
- Outstanding balance, interest rate, monthly payment
- Record payments (reduces balance)
- Payoff timeline estimation
- Auto-notification on debt payoff

### 🔔 Notifications
- In-app notification bell with unread count
- Bill due reminders
- Budget limit alerts
- Savings milestones
- Mark all as read

### 🔍 Search & Filters
- Search across all expenses & income
- Filter by: date range, category, amount range, payment method, merchant, type
- Results with totals

### 💱 Multi-Currency
- 15+ currencies (USD, EUR, GBP, JPY, INR, PKR, AED, SAR, etc.)
- **Single setting** — change once, updates everywhere across the entire app
- Currency symbol customizable

### 📤 Data Export
- Export expenses to CSV
- Export income to CSV
- Export all transactions to CSV

### ⚙️ Settings
- Profile photo upload
- Name, timezone, profile type
- Password change
- Currency & region settings
- Login history viewer
- Tab-based UI

---

## 🛠 Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Backend     | PHP 7.4+                            |
| Database    | MySQL 5.7+ / MariaDB 10.3+          |
| Frontend    | HTML5, CSS3, Vanilla JS, AJAX       |
| UI Framework| TailwindCSS (CDN)                   |
| Charts      | Chart.js 4.4                        |
| Alerts      | SweetAlert2 v11                     |
| Icons       | Feather Icons                       |
| Fonts       | Clash Display + Instrument Sans     |

---

## 🚀 Installation

### Method 1: Web Installer (Recommended)
1. Upload files to your web server
2. Visit `http://yourdomain.com/financeapp/install.php`
3. Fill in database credentials and click **Run Installation**
4. Login with demo account or register a new one
5. **Delete `install.php`** after setup

### Method 2: Manual
1. Create a MySQL database
2. Import `config/schema.sql` into the database
3. Edit `config/database.php` — set DB credentials, APP_URL
4. Visit the app and register

### Demo Credentials (created by installer)
```
Email:    demo@financeflow.app
Password: Demo@1234
```

---

## ⚙️ Configuration

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'financeapp');
define('APP_URL', 'http://yourdomain.com/financeapp');

// Google OAuth
define('GOOGLE_CLIENT_ID', 'your_google_client_id');
define('GOOGLE_CLIENT_SECRET', 'your_google_secret');

// GitHub OAuth  
define('GITHUB_CLIENT_ID', 'your_github_client_id');
define('GITHUB_CLIENT_SECRET', 'your_github_secret');
```

---

## 🔄 Cron Job (Daily)

Add to server crontab for automatic bill reminders and budget alerts:
```bash
0 8 * * * php /path/to/financeapp/cron/daily.php
```

---

## 📁 Directory Structure

```
financeapp/
├── index.php               # Redirect to dashboard/login
├── login.php               # Login page
├── register.php            # Registration page
├── dashboard.php           # Main dashboard
├── logout.php              # Logout
├── forgot-password.php     # Password reset request
├── reset-password.php      # Password reset form
├── install.php             # Web installer (DELETE AFTER USE)
├── .htaccess               # Apache security rules
│
├── config/
│   ├── database.php        # DB config & connection
│   └── schema.sql          # Full database schema
│
├── includes/
│   ├── auth.php            # Auth + helper functions
│   ├── header.php          # Sidebar + topbar template
│   └── footer.php          # JS init + footer
│
├── pages/
│   ├── accounts.php        # Accounts management
│   ├── income.php          # Income tracking
│   ├── expenses.php        # Expense tracking
│   ├── transfers.php       # Account transfers
│   ├── calendar.php        # Calendar view
│   ├── budgets.php         # Budget planning
│   ├── savings.php         # Savings goals
│   ├── bills.php           # Bills & subscriptions
│   ├── networth.php        # Net worth tracker
│   ├── investments.php     # Investment portfolio
│   ├── debts.php           # Debt tracker
│   ├── reports.php         # Analytics & reports
│   ├── search.php          # Search & filters
│   └── settings.php        # User settings
│
├── api/
│   ├── accounts.php        # Accounts CRUD + transfer
│   ├── expenses.php        # Expenses CRUD
│   ├── income.php          # Income CRUD
│   ├── budgets.php         # Budgets CRUD
│   ├── savings.php         # Savings goals CRUD
│   ├── bills.php           # Bills CRUD + mark paid
│   ├── networth.php        # Assets & liabilities CRUD
│   ├── investments.php     # Investments CRUD
│   ├── debts.php           # Debt payment recording
│   ├── calendar.php        # Calendar day data
│   ├── expense_categories.php # Category + subcategory
│   ├── notifications.php   # Notification management
│   └── export.php          # CSV export
│
├── auth/
│   ├── google.php          # Google OAuth redirect
│   ├── google-callback.php # Google OAuth callback
│   ├── github.php          # GitHub OAuth redirect
│   └── github-callback.php # GitHub OAuth callback
│
├── cron/
│   └── daily.php           # Daily cron for reminders
│
└── uploads/
    ├── receipts/           # Expense receipt uploads
    └── avatars/            # Profile photo uploads
```

---

## 🔒 Security Features

- PDO prepared statements (SQL injection prevention)
- bcrypt password hashing (cost 12)
- Session-based authentication
- CSRF-ready structure
- `.htaccess` directory protection
- XSS prevention (htmlspecialchars throughout)
- Secure file upload validation
- Login history & suspicious activity logging

---

## 🌐 Server Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache with mod_rewrite (or Nginx equivalent)
- PDO MySQL extension
- GD extension (for image uploads)
- 10MB+ upload limit

---

## 📝 License

MIT License — Free for personal and commercial use.

---

## 🙏 Credits

Built with ❤️ using PHP, MySQL, TailwindCSS, Chart.js, SweetAlert2, Feather Icons, Clash Display & Instrument Sans fonts.
