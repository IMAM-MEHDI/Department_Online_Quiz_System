# Department Online Quiz System

## PHP + MySQL | XAMPP | Department LAN

A centralized web-based quiz system for department use.  
Students, teachers, and administrators log in with role-based accounts.  
All data is stored in MySQL via XAMPP.

---

## Quick Start (XAMPP)

### 1. Prerequisites

- **XAMPP** installed with **Apache** and **MySQL** services
- **PHP 8+** (bundled with XAMPP)
- A modern browser (Chrome, Edge, Firefox)

### 2. Copy Files

Copy the entire `Department_Online_Quiz_System` folder into:

```
C:\xampp\htdocs\
```

### 3. Start Services

Open **XAMPP Control Panel** and start:
- **Apache**
- **MySQL**

### 4. Import Database

Open a terminal (cmd or PowerShell) and run:

```powershell
# Import the schema
Get-Content C:\xampp\htdocs\Department_Online_Quiz_System\database\schema.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root

# Seed sample data (users, subjects, sample quizzes)
C:\xampp\php\php.exe C:\xampp\htdocs\Department_Online_Quiz_System\database\seed.php
```

Or import `database/schema.sql` via **phpMyAdmin** at http://localhost/phpmyadmin, then run `database/seed.php` from the browser.

### 5. Open in Browser

Navigate to:

```
http://localhost/Department_Online_Quiz_System/
```

You will be redirected to the login page.

---

## Default Demo Accounts

| Role    | Username   | Password       |
|---------|-----------|----------------|
| Admin   | `admin`   | `Admin@123`    |
| Teacher | `teacher1`| `Teacher@123`  |
| Student | `student1`| `Student@123`  |

---

## Project Structure

```
Department_Online_Quiz_System/
├── config/
│   └── db.php                # PDO database connection
├── database/
│   ├── schema.sql            # MySQL table definitions
│   └── seed.php              # Sample data seeder
├── includes/
│   ├── auth.php              # Session, CSRF, role helpers
│   └── layout.php            # HTML header/footer template
├── index.php                 # Dashboard (role-aware)
├── login.php                 # Authentication page
├── logout.php                # Session termination
├── quizzes.php               # Published quiz catalogue
├── take_quiz.php             # Quiz attempt + server scoring
├── result.php                # Student results & review
├── manage_quizzes.php        # Teacher/Admin quiz management
├── edit_questions.php        # MCQ question editor
├── admin_users.php           # Admin user & audit management
├── style.css                 # Shared stylesheet
├── index.html                # (Legacy static prototype)
├── app.js                    # (Legacy static prototype)
├── .nojekyll                 # GitHub Pages marker
└── README.md                 # This file
```

---

## Features by Role

### Student
- Login and view dashboard with personal stats
- Browse published quizzes with search
- Take timed MCQ quizzes (server-scored)
- View results, scores, and answer review
- View attempt history

### Teacher
- Dashboard with quiz and attempt statistics
- Create quizzes (title, category, duration, draft/publish)
- Add/remove MCQ questions with 4 options each
- Publish or unpublish quizzes
- Delete quizzes
- Preview quizzes

### Admin
- Full teacher capabilities
- Create user accounts (student, teacher, admin)
- Activate/deactivate accounts
- Reset user passwords
- View audit log of system actions

---

## Security Notes

- Passwords are hashed with `password_hash()` (bcrypt)
- All forms use CSRF tokens
- SQL queries use PDO prepared statements
- Sessions use `httponly` and `samesite` cookie flags
- **This system is intended for trusted LAN use, not public internet**

---

## Database

- **Name:** `department_quiz_db`
- **Tables:** `users`, `subjects`, `quizzes`, `questions`, `options`, `attempts`, `attempt_answers`, `audit_logs`
- **Backup:** Use phpMyAdmin Export or `mysqldump`:
  ```
  C:\xampp\mysql\bin\mysqldump.exe -u root department_quiz_db > backup.sql
  ```
