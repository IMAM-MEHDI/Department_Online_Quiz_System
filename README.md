# Department Online Quiz System

**PHP + MySQL | XAMPP | Department LAN**

A centralized web-based quiz system built for academic departments. Teachers create and publish MCQ quizzes, students attempt them under a countdown timer, and scores are computed and stored on the server. An administrator manages all user accounts, roles, and audit records.

> **Version 1.0** — Released 27 November 2026

---

## Table of Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Technology Stack](#technology-stack)
- [Quick Start (XAMPP)](#quick-start-xampp)
- [Default Demo Accounts](#default-demo-accounts)
- [Project Structure](#project-structure)
- [Database Schema](#database-schema)
- [Features by Role](#features-by-role)
- [Security](#security)
- [Backup & Restore](#backup--restore)
- [Troubleshooting](#troubleshooting)
- [Future Roadmap](#future-roadmap)
- [License](#license)

---

## Features

- **Role-based access control** — Admin, Teacher, and Student roles with dedicated dashboards
- **Quiz management** — Teachers create quizzes with title, category, instructions, and duration; publish or save as draft
- **MCQ question editor** — Add unlimited four-option single-answer questions per quiz with configurable points
- **Timed quiz attempts** — Browser countdown timer with server-recorded deadlines; auto-submits on expiry
- **Server-side scoring** — Answers validated and scored on the backend via MySQL; no client-side answer exposure
- **Answer review** — Students review their selected vs. correct answers after submission
- **Attempt history** — Full history of submitted quizzes with scores and percentages
- **User management** — Admin creates accounts, toggles active/inactive status, and resets passwords
- **Audit logging** — All login, quiz, and account actions recorded in `audit_logs`
- **Search & catalogue** — Students search published quizzes by title, category, or description
- **Responsive UI** — Clean sidebar layout that adapts to desktop and mobile screens
- **CSRF protection** — Every form submission verified with a per-session token
- **Prepared statements** — All SQL queries use PDO prepared statements against injection
- **LAN-ready** — Runs on any department computer connected to the XAMPP host

---

## Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP 8+ |
| Database | MySQL / MariaDB |
| Server | Apache (XAMPP) |
| Auth | `password_hash()` / `password_verify()` (bcrypt) |
| Data access | PDO with prepared statements |

---

## Quick Start (XAMPP)

### 1. Prerequisites

- **Windows** computer with [XAMPP](https://www.apachefriends.org/) installed
- **Apache** and **MySQL** services available in XAMPP Control Panel
- **PHP 8+** (bundled with XAMPP)
- A modern browser (Chrome, Edge, Firefox)

### 2. Copy Project Files

Copy or clone the entire `Department_Online_Quiz_System` folder into:

```
C:\xampp\htdocs\
```

Or clone from GitHub:

```bash
cd C:\xampp\htdocs
git clone https://github.com/IMAM-MEHDI/Department_Online_Quiz_System.git
```

### 3. Start XAMPP Services

Open **XAMPP Control Panel** and start:
- **Apache**
- **MySQL**

### 4. Import Database Schema

**Option A — Command line (PowerShell):**

```powershell
# Create the database and tables
Get-Content C:\xampp\htdocs\Department_Online_Quiz_System\database\schema.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root

# Seed sample data (3 users, 3 subjects, 3 quizzes with 12 questions)
C:\xampp\php\php.exe C:\xampp\htdocs\Department_Online_Quiz_System\database\seed.php
```

**Option B — phpMyAdmin:**

1. Open http://localhost/phpmyadmin
2. Click **Import** → select `database/schema.sql` → click **Go**
3. Then open http://localhost/Department_Online_Quiz_System/database/seed.php in the browser

### 5. Open the System

Navigate to:

```
http://localhost/Department_Online_Quiz_System/
```

You will be redirected to the **login page**. Use one of the demo accounts below.

### 6. LAN Access (Other Computers)

From other computers on the same network, replace `localhost` with the host machine's IP address:

```
http://192.168.x.x/Department_Online_Quiz_System/
```

---

## Default Demo Accounts

| Role | Username | Password | Access Level |
|------|----------|----------|--------------|
| **Admin** | `admin` | `Admin@123` | Full system control |
| **Teacher** | `teacher1` | `Teacher@123` | Quiz creation & management |
| **Student** | `student1` | `Student@123` | Browse quizzes & attempt |

> **Note:** Change these passwords after first login in a real deployment. Admin can reset any user's password from the Users & Audit page.

---

## Project Structure

```
Department_Online_Quiz_System/
│
├── config/
│   └── db.php                  # PDO database connection (host, name, user, pass)
│
├── database/
│   ├── schema.sql              # MySQL CREATE TABLE statements (8 tables)
│   └── seed.php                # Sample data seeder (users, subjects, quizzes)
│
├── includes/
│   ├── auth.php                # Session management, CSRF, role guards, audit helper
│   └── layout.php              # Shared HTML header/sidebar/footer template
│
├── login.php                   # Authentication page (POST → verify → session)
├── logout.php                  # Session destroy and redirect
├── index.php                   # Role-aware dashboard with stats & featured quizzes
├── quizzes.php                 # Published quiz catalogue with search
├── take_quiz.php               # Quiz attempt: timer, questions, server-side scoring
├── result.php                  # Student score, answer review, attempt history
├── manage_quizzes.php          # Teacher/Admin: create, publish, delete quizzes
├── edit_questions.php          # Teacher/Admin: add/remove MCQ questions per quiz
├── admin_users.php             # Admin: create users, toggle status, reset pw, audit log
│
├── style.css                   # Shared responsive stylesheet
├── index.html                  # Legacy static prototype (localStorage version)
├── app.js                      # Legacy static prototype JavaScript
├── README.txt                  # Legacy readme
├── .nojekyll                   # GitHub Pages static deploy marker
└── README.md                   # This file
```

---

## Database Schema

**Database name:** `department_quiz_db`

| Table | Purpose |
|-------|---------|
| `users` | Student, teacher, and admin accounts with hashed passwords |
| `subjects` | Department subjects/courses (planned for quiz linking) |
| `quizzes` | Quiz metadata: title, category, duration, draft/published status |
| `questions` | MCQ question text, points, and ordering within a quiz |
| `options` | Four options per question with `is_correct` flag |
| `attempts` | Student quiz attempts: start time, deadline, score, percentage |
| `attempt_answers` | Per-question selected option and correctness per attempt |
| `audit_logs` | System activity log: logins, quiz changes, user management |

**Key relationships:**
- `quizzes` → `users` (created_by)
- `questions` → `quizzes` (quiz_id, CASCADE delete)
- `options` → `questions` (question_id, CASCADE delete)
- `attempts` → `quizzes` + `users` (quiz_id, student_id)
- `attempt_answers` → `attempts` + `questions` + `options`

---

## Features by Role

### 👨‍🎓 Student
- Log in and view personal dashboard (published quizzes, completed count, average score)
- Browse and search the published quiz catalogue
- Start a timed MCQ quiz with progress tracking
- Submit answers — scoring is computed server-side
- View score, percentage, and answer-by-answer review after submission
- View full attempt history with links to review each past attempt

### 👩‍🏫 Teacher
- Dashboard showing total quizzes, questions, and attempt counts
- Create new quizzes with title, category/subject, instructions, duration, and status (draft or published)
- Open the question editor to add unlimited MCQ questions (4 options, 1 correct, configurable points)
- Remove individual questions from a quiz
- Publish or unpublish quizzes at any time
- Delete quizzes (cascades to questions, options, and attempts)
- Preview any quiz by attempting it

### 🔧 Admin
- All teacher capabilities, plus:
- Create new department user accounts with assigned roles (student, teacher, admin)
- Activate or deactivate user accounts
- Reset any user's password
- View the audit log of recent system actions (logins, quiz changes, account management)

---

## Security

| Measure | Implementation |
|---------|---------------|
| Password storage | `password_hash()` with `PASSWORD_DEFAULT` (bcrypt) |
| CSRF protection | Per-session random token verified on every POST |
| SQL injection | PDO prepared statements with bound parameters |
| Session security | `httponly` and `samesite=Lax` cookie flags; `session_regenerate_id()` on login |
| Output encoding | `htmlspecialchars()` with `ENT_QUOTES` on all user-facing output |
| Role enforcement | Server-side `require_role()` guard on every protected page |

> ⚠️ **Important:** This system is designed for trusted department LAN use. For public internet deployment, add HTTPS, rate limiting, account lockout, and additional hardening.

---

## Backup & Restore

### Backup

**Command line:**

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root department_quiz_db > backup_2026-11-27.sql
```

**phpMyAdmin:**
1. Open http://localhost/phpmyadmin
2. Select `department_quiz_db`
3. Click **Export** → **Go**

### Restore

```powershell
C:\xampp\mysql\bin\mysql.exe -u root department_quiz_db < backup_2026-11-27.sql
```

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Database connection failed" | Ensure MySQL is running in XAMPP Control Panel |
| Login page doesn't load | Ensure Apache is running; check URL path matches folder name |
| "Table doesn't exist" error | Run `schema.sql` import (Step 4 above) |
| No quizzes or users appear | Run `seed.php` (Step 4 above) |
| Port 80 conflict | Stop other web servers (IIS, Skype) or change Apache port in XAMPP |
| Port 3306 conflict | Stop other MySQL instances or change port in XAMPP |
| LAN users can't connect | Use the host machine's LAN IP, not `localhost`; check firewall settings |

---

## Future Roadmap

| Phase | Features |
|-------|----------|
| **Phase 2** | Quiz editing (update title/duration), question reordering, subject linking |
| **Phase 3** | Student enrollment per course, attempt limits, quiz scheduling windows |
| **Phase 4** | Teacher class-specific result views, CSV/PDF export, performance charts |
| **Phase 5** | Randomized question/option order, question images, explanations |
| **Phase 6** | HTTPS, cloud deployment, accessibility improvements, mobile optimization |

---

## License

This project is developed for educational and departmental use.  
Feel free to use, modify, and distribute for academic purposes.

---

**Developed by [IMAM-MEHDI](https://github.com/IMAM-MEHDI)**  
**Repository:** https://github.com/IMAM-MEHDI/Department_Online_Quiz_System
