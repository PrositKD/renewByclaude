# 🔄 RenewalTracker — Installation Guide

A complete PHP/MySQL project renewal tracking system with admin dashboard, 
assigned persons, automatic reminders, and renewal history.

---

## ⚡ Quick Setup (5 minutes)

### 1. Requirements
- PHP 7.4+ (with PDO, MySQLi)
- MySQL 5.7+ or MariaDB
- Web server: Apache/Nginx (or XAMPP/WAMP/Laragon locally)

### 2. Create Database
Open phpMyAdmin or MySQL CLI and run:
```sql
SOURCE /path/to/renewal-tracker/database.sql;
```

### 3. Configure
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'renewal_tracker');
define('APP_URL', 'http://localhost/renewal-tracker');  // your URL

// Email (for reminders)
define('MAIL_USER', 'your@gmail.com');
define('MAIL_PASS', 'your_app_password');
```

### 4. Set Admin Password
The default demo password hash in database.sql is `password`. 
After importing, set a proper admin password:

```sql
UPDATE users SET password = '$2y$10$...' WHERE email = 'admin@renewal.com';
```
Generate hash: `php -r "echo password_hash('yourpassword', PASSWORD_DEFAULT);"`

Or simply log in and change via the Users page.

### 5. Set Up Cron (Auto Reminders)
Add to crontab (`crontab -e`):
```bash
# Run daily at 8:00 AM
0 8 * * * php /var/www/html/renewal-tracker/cron/send_reminders.php >> /var/log/renewal-reminders.log 2>&1
```

---

## 🔐 Default Login
- **Email:** admin@renewal.com  
- **Password:** admin123  
*(Change this immediately after first login!)*

---

## 📁 File Structure
```
renewal-tracker/
├── index.php              # Dashboard
├── login.php              # Login page
├── logout.php             # Logout
├── projects.php           # Project list + add/edit
├── project_detail.php     # Project details + history
├── renew_project.php      # Renew a project
├── users.php              # User management (admin)
├── reminders.php          # Reminder logs + manual send
├── reports.php            # Reports & analytics
├── database.sql           # DB schema + seed data
├── css/style.css          # Stylesheet
├── js/app.js              # Frontend JS
├── cron/
│   └── send_reminders.php # Cron job for auto reminders
└── includes/
    ├── config.php         # DB config + helpers
    ├── header.php         # Sidebar + topbar
    └── footer.php         # Closing tags
```

---

## ✨ Features
- **Dashboard** — overview of expiring, expired, and active projects
- **Project Management** — add, edit, delete with category, cost, status
- **Assigned Persons** — each project has a responsible person
- **Renewal Tracking** — full renewal history with dates and costs
- **Auto Reminders** — daily cron sends email reminders to assignee + admin
- **Manual Reminders** — trigger reminders instantly from admin panel
- **User Management** — admin can add/edit/deactivate users
- **Reports** — projects by category, by person, cost forecast next 12 months
- **Role System** — Admin (full access) / User (own projects only)

---

## 📧 Email Setup (Gmail)
1. Enable 2FA on your Google account
2. Go to Google Account → Security → App Passwords
3. Generate an app password for "Mail"
4. Use it in `MAIL_PASS` in config.php

For production, consider using PHPMailer or SwiftMailer for better SMTP support.

---

## 🛠 Troubleshooting
- **DB error?** Check credentials in `includes/config.php`
- **Emails not sending?** Check server's `mail()` config or switch to PHPMailer
- **Blank page?** Enable PHP errors: add `ini_set('display_errors', 1);` at top of config.php
