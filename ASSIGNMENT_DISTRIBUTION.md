# Smart Student Internship Portal
## Project Distribution — 12 Students (FYMCA 2025-2026)
### K.K. Wagh Institute of Engineering Education and Research, Nashik
### Industry Assignment by Infosys, Indore

---

## 👨‍🎓 Student Roster

| Roll No | Name |
|---------|------|
| 01 | Bagate Chetan |
| 02 | Bairagi Atharv |
| 03 | Balkawade Soham |
| 04 | Bhagare Disha |
| 05 | Bhoge Raj |
| 06 | Bhongade Samyak |
| 07 | Bhusare Harshvardhan |
| 08 | Bodade Rajratna |
| 09 | Borade Pranjal |
| 10 | Chaudhari Kamlesh |
| 11 | Chaudhary Mayur |
| 12 | Dange Nupur |

---

## 📂 Module-wise Code Distribution

---

### 🔵 Module 1 — Database Design & Project Foundation
**👤 Bagate Chetan (Roll No: 01)**

**Files Owned:**
- `database.sql` — Complete MySQL schema with all 9 tables
- `includes/db.php` — Database connection using MySQLi
- `includes/functions.php` — All shared helper functions (sanitize, redirect, auth guards, uploadResume, exportJSON, exportXML, importJSON, importXML, createNotification, logActivity, getUnreadCount, uploadPhoto)

**Responsibilities:**
- Design and create all database tables: `students`, `recruiters`, `admins`, `applications`, `internship_listings`, `notifications`, `recruiter_notes`, `activity_log`, `resume_data`, `ratings`
- Set up foreign key relationships between tables
- Insert sample data for testing (bcrypt-hashed passwords)
- Write reusable PHP helper functions used across all modules
- Write the database connection singleton

**PPTX Slides to Present:** Slides 2 & 3 (Foundations — Project Background & Current Challenge)

---

### 🟢 Module 2 — Landing Page & UI Design System
**👤 Bairagi Atharv (Roll No: 02)**

**Files Owned:**
- `index.php` — Public landing/home page
- `css/style.css` — Complete CSS design system (CSS variables, Bootstrap overrides, responsive layout, animation, card styles, stat cards, status badges, navbar)

**Responsibilities:**
- Build a professional, responsive landing page with hero section, features section, and how-it-works section
- Define the global CSS design system with color variables and typography
- Ensure mobile-first responsive layout (375px → 1440px)
- Style all shared components: navbar, cards, buttons, badges, stat cards, alerts

**PPTX Slides to Present:** Slides 4 & 5 (Challenge Detail & Proposed Digital Solution)

---

### 🟡 Module 3 — Student Authentication
**👤 Balkawade Soham (Roll No: 03)**

**Files Owned:**
- `student/register.php` — Student registration page
- `student/login.php` — Student login page
- `student/logout.php` — Session destroy and redirect

**Responsibilities:**
- Build full registration form: Name, Email, Password, Confirm Password, Phone, Skills
- Implement dual-layer validation: JavaScript client-side + PHP server-side
- Hash passwords using `password_hash()` (bcrypt)
- Session-based login with `session_regenerate_id()` for security
- Prevent duplicate email registration
- Redirect unauthenticated users to login page

**PPTX Slides to Present:** Slides 6 & 7 (Core Project Objectives & Technology Stack)

---

### 🟠 Module 4 — Student Dashboard & Application Submission
**👤 Bhagare Disha (Roll No: 04)**

**Files Owned:**
- `student/dashboard.php` — Main student dashboard

**Responsibilities:**
- Build Apply for Internship form: Company Name, Role, Resume Upload, Skills, Experience
- Handle server-side file upload with MIME type validation (PDF/DOCX only, max 5MB)
- Show all submitted applications in a table with status badges (Pending / Selected / Rejected)
- Display stat cards: Total Applications, Pending, Selected, Rejected
- Implement AJAX-free form submission with success/error messages

**PPTX Slides to Present:** Slides 8 & 9 (Responsive Interface & User Modules Introduction)

---

### 🔴 Module 5 — Student Profile & Internship Listings Browse
**👤 Bhoge Raj (Roll No: 05)**

**Files Owned:**
- `student/profile.php` — Student profile editor
- `student/listings.php` — Browse & apply from internship listings board

**Responsibilities (Profile):**
- Profile edit form: Name, Phone, Bio, College, Graduation Year, Skills
- Avatar/photo upload (JPG/PNG, max 2MB) with live preview
- Password change with current password verification
- Profile completeness progress bar (0–100%)

**Responsibilities (Listings):**
- Browse all active internship listings in a card grid
- Search by title/company/skills and filter by location
- Pagination (9 listings per page)
- One-click "Quick Apply" modal that pre-fills listing details
- Show average company rating (★) from ratings table

**PPTX Slides to Present:** Slide 10 (Enhanced Student Experience)

---

### 🟣 Module 6 — Recruiter Authentication & Listings Management
**👤 Bhongade Samyak (Roll No: 06)**

**Files Owned:**
- `recruiter/login.php` — Recruiter login page
- `recruiter/logout.php` — Session destroy
- `recruiter/listings.php` — Post, edit, activate/pause, and delete internship listings

**Responsibilities (Auth):**
- Recruiter login with role-based session management
- Redirect to recruiter dashboard on success

**Responsibilities (Listings):**
- Post new internship listings: Title, Company, Location, Description, Skills Required, Stipend, Duration, Deadline
- Edit existing listings via modal popup
- Toggle Active/Paused status
- Delete listings
- Show application count per listing

**PPTX Slides to Present:** Slide 11 (System Database Schema)

---

### 🩵 Module 7 — Recruiter Dashboard & Status Management
**👤 Bhusare Harshvardhan (Roll No: 07)**

**Files Owned:**
- `recruiter/dashboard.php` — Main recruiter/admin dashboard
- `recruiter/update_status.php` — AJAX endpoint to update application status

**Responsibilities:**
- Show all student applications with student details (name, email, phone)
- Real-time search/filter by name, email, skills, role, and status dropdown
- AJAX-powered status update (no page reload): Pending → Selected → Rejected with toast notification
- Export applications to JSON and XML files
- Import applications from JSON/XML via file upload modal
- Display stat cards: Total, Pending, Selected, Rejected

**PPTX Slides to Present:** Slide 12 (Projected Application Trends Chart)

---

### 🌸 Module 8 — Application Detail View & Recruiter Notes
**👤 Bodade Rajratna (Roll No: 08)**

**Files Owned:**
- `recruiter/application_detail.php` — Full application detail page

**Responsibilities:**
- Full-page detail view for each application (vs. just a table row)
- Show complete student profile: name, avatar, email, phone, college, bio, skills
- Show application details: company, role, skills, experience, applied date
- Resume "View" button opening file in new tab
- Recruiter Notes section: private textarea saved to `recruiter_notes` table
- Interview Date & Time picker
- Status update with automatic student notification triggered
- Print-friendly layout via `@media print`

**PPTX Slides to Present:** Slides 13 & 14 (Advanced Data Portability — JSON/API Exchange)

---

### 🌊 Module 9 — Notification System
**👤 Borade Pranjal (Roll No: 09)**

**Files Owned:**
- `student/notifications.php` — Student notification center
- `recruiter/notifications.php` — Recruiter notification center
- `api/notifications.php` — AJAX polling endpoint (returns unread count as JSON)

**Responsibilities:**
- In-app notification bell with unread count badge in all navbars
- Auto-polling every 30 seconds using JavaScript `setInterval`
- Notifications triggered when: student applies → notifies recruiter; status changes → notifies student
- Mark all notifications as read when notification page is visited
- Show last 50 notifications in reverse chronological order

**PPTX Slides to Present:** Slide 15 (Advanced Data Portability — Enterprise Integration / XML)

---

### 🏆 Module 10 — Admin Panel
**👤 Chaudhari Kamlesh (Roll No: 10)**

**Files Owned:**
- `admin/login.php` — Admin login page
- `admin/dashboard.php` — Admin control panel
- `admin/logout.php` — Admin session destroy

**Responsibilities:**
- Separate admin login with a distinct dark-themed UI
- View all registered students in a paginated table
- View all recruiter accounts
- Add new recruiter accounts from admin panel
- Delete students or recruiters
- Activity Log tab showing all user actions (login, apply, status change, export, etc.)
- Site-wide stat cards: total students, recruiters, applications, listings

**PPTX Slides to Present:** Slides 15 & 16 (Data Portability & System Integrity / Security)

---

### 🌟 Module 11 — Resume Builder & Rating System
**👤 Chaudhary Mayur (Roll No: 11)**

**Files Owned:**
- `student/resume_builder.php` — Interactive resume builder with live preview
- `student/ratings.php` — Company rating submission page
- `api/ratings.php` — AJAX endpoint for star ratings

**Responsibilities (Resume Builder):**
- Structured form sections: Career Objective, Education (dynamic rows), Work Experience (dynamic rows), Projects (dynamic rows), Languages
- Live HTML preview updates as the user types (no page reload)
- Add/remove rows dynamically with JavaScript
- Save structured data as JSON to `resume_data` table
- Print to PDF via `window.print()` with print CSS

**Responsibilities (Ratings):**
- Pure CSS ★★★★★ star rating widget (no JavaScript libraries)
- Students rate companies they were Selected by (1–5 stars + review text)
- Company ratings leaderboard showing average star ratings
- Ratings persist in `ratings` table with UPSERT (can update their rating)

**PPTX Slides to Present:** Slide 17 (Academic & Syllabus Alignment)

---

### 🎨 Module 12 — JavaScript, Dark Mode & UI/UX Polish
**👤 Dange Nupur (Roll No: 12)**

**Files Owned:**
- `js/main.js` — All JavaScript: form validation, search/filter, AJAX status updates, toast notifications, file preview, dark mode, notification polling

**Responsibilities:**
- Client-side validation for all forms (registration, login, apply, profile, resume builder)
- Live search/filter functionality in recruiter dashboard (no page reload)
- Toast notification system appearing top-right on status changes
- Dark mode toggle with CSS variable system, saved to `sessionStorage`
- Skeleton loading shimmer animations
- Photo upload preview using `URL.createObjectURL`
- Password show/hide toggle
- Notification bell auto-polling every 30 seconds
- All AJAX calls for status updates and notification counts
- Smooth scroll and fade-in animations

**PPTX Slides to Present:** Slides 1 & 18 (Title Slide — Opening, and Thank You — Closing)

---

## 📊 Presentation Slide Distribution

| Slide # | Topic | Presenter | Roll No |
|---------|-------|-----------|---------|
| 1 | Title Slide — Smart Student Internship Portal | Dange Nupur | 12 |
| 2 | FOUNDATIONS — Project Background & Context | Bagate Chetan | 01 |
| 3 | The Current Challenge (Problems with Legacy Systems) | Bagate Chetan | 01 |
| 4 | The Current Challenge (Visual Detail) | Bairagi Atharv | 02 |
| 5 | Proposed Digital Solution (Centralized Portal) | Bairagi Atharv | 02 |
| 6 | Core Project Objectives (Modernization, Automation, Interoperability) | Balkawade Soham | 03 |
| 7 | Robust Technology Stack (HTML, CSS, JS, PHP, MySQL, JSON/XML) | Balkawade Soham | 03 |
| 8 | Accessible Responsive Interface (Mobile-First Design) | Bhagare Disha | 04 |
| 9 | USER MODULES — System Architecture & Features | Bhagare Disha | 04 |
| 10 | Enhanced Student Experience (Register, Apply, Track) | Bhoge Raj | 05 |
| 11 | System Database Schema (Tables: Users, Applications, Profiles) | Bhongade Samyak | 06 |
| 12 | Projected Application Trends (Chart — Peak Season Analysis) | Bhusare Harshvardhan | 07 |
| 13 | Advanced Data Portability — JSON / Modern API Exchange | Bodade Rajratna | 08 |
| 14 | Advanced Data Portability — JSON cont. (Enterprise Integration) | Bodade Rajratna | 08 |
| 15 | Advanced Data Portability — XML (Enterprise Systems) | Borade Pranjal | 09 |
| 16 | System Integrity & Security (Validation, Sessions, Sanitization) | Chaudhari Kamlesh | 10 |
| 17 | Academic & Syllabus Alignment (Unit 1–5 Mapping) | Chaudhary Mayur | 11 |
| 18 | Thank You — Questions | Dange Nupur | 12 |

---

## 🗄️ Database Tables Ownership

| Table | Owner | Module |
|-------|-------|--------|
| `students` | Bagate Chetan (01) | 1 — Database Design |
| `recruiters` | Bagate Chetan (01) | 1 — Database Design |
| `admins` | Bagate Chetan (01) | 1 — Database Design |
| `applications` | Bagate Chetan (01) | 1 — Database Design |
| `internship_listings` | Bhongade Samyak (06) | 6 — Recruiter Listings |
| `notifications` | Borade Pranjal (09) | 9 — Notification System |
| `recruiter_notes` | Bodade Rajratna (08) | 8 — Application Detail |
| `activity_log` | Chaudhari Kamlesh (10) | 10 — Admin Panel |
| `resume_data` | Chaudhary Mayur (11) | 11 — Resume Builder |
| `ratings` | Chaudhary Mayur (11) | 11 — Rating System |

---

## 📁 Complete File Directory

```
internship_portal/
├── database.sql                    ← Roll 01: Bagate Chetan
├── index.php                       ← Roll 02: Bairagi Atharv
├── README.md
│
├── css/
│   └── style.css                   ← Roll 02: Bairagi Atharv
│
├── js/
│   └── main.js                     ← Roll 12: Dange Nupur
│
├── includes/
│   ├── db.php                      ← Roll 01: Bagate Chetan
│   └── functions.php               ← Roll 01: Bagate Chetan
│
├── student/
│   ├── register.php                ← Roll 03: Balkawade Soham
│   ├── login.php                   ← Roll 03: Balkawade Soham
│   ├── logout.php                  ← Roll 03: Balkawade Soham
│   ├── dashboard.php               ← Roll 04: Bhagare Disha
│   ├── profile.php                 ← Roll 05: Bhoge Raj
│   ├── listings.php                ← Roll 05: Bhoge Raj
│   ├── notifications.php           ← Roll 09: Borade Pranjal
│   ├── resume_builder.php          ← Roll 11: Chaudhary Mayur
│   └── ratings.php                 ← Roll 11: Chaudhary Mayur
│
├── recruiter/
│   ├── login.php                   ← Roll 06: Bhongade Samyak
│   ├── logout.php                  ← Roll 06: Bhongade Samyak
│   ├── listings.php                ← Roll 06: Bhongade Samyak
│   ├── dashboard.php               ← Roll 07: Bhusare Harshvardhan
│   ├── update_status.php           ← Roll 07: Bhusare Harshvardhan
│   ├── application_detail.php      ← Roll 08: Bodade Rajratna
│   ├── analytics.php               ← Roll 08: Bodade Rajratna
│   └── notifications.php           ← Roll 09: Borade Pranjal
│
├── admin/
│   ├── login.php                   ← Roll 10: Chaudhari Kamlesh
│   ├── dashboard.php               ← Roll 10: Chaudhari Kamlesh
│   └── logout.php                  ← Roll 10: Chaudhari Kamlesh
│
├── api/
│   ├── notifications.php           ← Roll 09: Borade Pranjal
│   └── ratings.php                 ← Roll 11: Chaudhary Mayur
│
└── uploads/                        ← Auto-created by PHP
    └── avatars/
```

---

## ⚡ Quick Start (XAMPP)

1. Copy `internship_portal/` → `C:\xampp\htdocs\`
2. Start Apache + MySQL in XAMPP Control Panel
3. Open phpMyAdmin → Import `database.sql`
4. Visit `http://localhost/internship_portal/`

**Test Credentials:**
| Role | Email | Password |
|------|-------|----------|
| Student | aarav@example.com | password123 |
| Recruiter | admin@portal.com | password123 |
| Admin | superadmin@portal.com | password123 |

