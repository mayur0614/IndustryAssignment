# 🎓 InternHub — Smart Student Internship Portal

A complete PHP + MySQL web application for digitizing college internship applications.

---

## 📦 Tech Stack
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript (ES6)
- **Backend**: Core PHP 8+ (no frameworks)
- **Database**: MySQL 5.7+
- **Extras**: JSON & XML export/import

---

## 📂 Project Structure

```
internship_portal/
├── index.php                  ← Landing / home page
├── database.sql               ← SQL schema + sample data
├── README.md
│
├── css/
│   └── style.css              ← Custom styles
│
├── js/
│   └── main.js                ← Validation + dynamic UI
│
├── images/                    ← (place any images here)
│
├── uploads/                   ← Resume uploads (auto-created, writable)
│
├── includes/
│   ├── db.php                 ← Database connection
│   └── functions.php          ← Shared helpers, upload, export/import
│
├── student/
│   ├── register.php           ← Registration form
│   ├── login.php              ← Student login
│   ├── dashboard.php          ← Apply + view applications
│   └── logout.php
│
└── recruiter/
    ├── login.php              ← Recruiter login
    ├── dashboard.php          ← View/filter/update all applications
    ├── update_status.php      ← AJAX status update endpoint
    └── logout.php
```

---

## 🚀 Setup on XAMPP (Step-by-Step)

### Step 1 — Install XAMPP
Download and install XAMPP from https://www.apachefriends.org/
Make sure **Apache** and **MySQL** modules are started in the XAMPP Control Panel.

### Step 2 — Copy project files
Copy the entire `internship_portal/` folder into:
```
C:\xampp\htdocs\internship_portal\      (Windows)
/opt/lampp/htdocs/internship_portal/    (Linux/Mac)
```

### Step 3 — Create the database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar
3. Name the database `internship_portal` and click **Create**
4. Click the **Import** tab at the top
5. Choose the file `internship_portal/database.sql`
6. Click **Go** — this creates all tables and inserts sample data

### Step 4 — Set uploads folder permissions
The `uploads/` folder needs to be writable by PHP.

**Windows (XAMPP)**: Usually works by default.

**Linux/Mac**:
```bash
chmod 755 /opt/lampp/htdocs/internship_portal/uploads
```

### Step 5 — (Optional) Edit database credentials
Open `includes/db.php` and update if your MySQL credentials differ:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // empty by default in XAMPP
define('DB_NAME', 'internship_portal');
```

### Step 6 — Open in browser
Navigate to: `http://localhost/internship_portal/`

---

## 🔑 Demo Login Credentials

### Student
| Field | Value |
|-------|-------|
| Email | aarav@example.com |
| Password | password123 |

Other students: `priya@example.com`, `rohan@example.com` (same password)

### Recruiter / Admin
| Field | Value |
|-------|-------|
| Email | admin@portal.com |
| Password | password123 |

---

## ✨ Features Summary

### Student Module
- ✅ Register with validation (JS + PHP)
- ✅ Login with session management
- ✅ Apply for internships (with resume upload)
- ✅ View all submitted applications with status

### Recruiter Module
- ✅ Separate login with role-based session
- ✅ View all applications from all students
- ✅ Search by name / email / skills
- ✅ Filter by role and status
- ✅ Update application status (Pending/Selected/Rejected) via AJAX
- ✅ Export all applications to JSON
- ✅ Export all applications to XML
- ✅ Import applications from JSON or XML

### Security
- ✅ Passwords hashed with `password_hash()` (bcrypt)
- ✅ Prepared statements (MySQLi) — SQL injection protected
- ✅ Session regeneration on login
- ✅ File upload validation (MIME type, size, extension)
- ✅ Output escaped with `htmlspecialchars()`

---

## 🧪 Testing the JSON/XML Export-Import

1. Log in as recruiter
2. Have at least one application in the system (log in as student first and apply)
3. Click **⬇ JSON** or **⬇ XML** in the navbar — file downloads
4. Click **⬆ Import** button → upload the downloaded file
5. New records (matched by student email) will be inserted

---

## 📝 Notes
- Resume files are stored in `/uploads/` with randomized filenames
- The app uses Bootstrap 5 loaded from CDN — internet connection needed for first load
- To run fully offline, download Bootstrap and Google Fonts and update the CSS/HTML links
