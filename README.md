# X Students – Student Community Management System

**X Students** is a modern, responsive, and secure university social media & academic collaboration platform built exclusively with **HTML5, CSS3, Vanilla JavaScript (ES6+), Native PHP 8+, and MySQL (PDO)**.

---

## Key Features

- **Authentication & Security**
  - Student registration with Faculty, Department, Academic Year, Student ID, and optional profile picture.
  - Secure login with `password_hash()` / `password_verify()`, Remember Me cookie tokens, session fixation protection (`session_regenerate_id`), inactivity timeout, and brute-force login rate limiting.
  - Password recovery (`forgot-password.php`) with SHA-256 hashed tokens and a documented local development reset link (no external SMTP required).
  - CSRF protection (`hash_equals`), XSS output escaping (`htmlspecialchars`), PDO prepared statements (`ATTR_EMULATE_PREPARES = false`), and strict MIME/extension upload validation.
- **Social Feed & Posts**
  - Create Text, Question, Resource, Announcement, and Multi-Image posts.
  - Tag subjects, post to communities, set visibility (`public`, `friends`, `community`).
  - Like/Unlike, Comment & Nested Replies, Share, Save/Bookmark, Edit, Delete, and Report.
  - Feed tabs (Latest, Trending, Popular, My Communities) with AJAX pagination.
- **Academic Communities**
  - Public and Private communities with dedicated pages (`pages/community.php`).
  - Join, Leave, Request to Join private communities, Approve/Reject join requests, Community Rules, Announcements, Resources, and Members list.
- **Academic Resources Library**
  - Upload and download PDF, DOC/DOCX, PPT/PPTX, ZIP, TXT, and Image files.
  - Filter by Faculty, Subject, Academic Year, and keyword.
  - Protected `uploads/resources/` directory (`.htaccess` blocks direct access; downloads go through `api/resources.php` with auth & download counter).
- **Private Messaging & Notifications**
  - 1-to-1 conversations with Vanilla JS `fetch()` polling (`assets/js/messages.js`), unread indicators, image attachments, and message deletion.
  - Real-time notification counter polling and notification center (`pages/notifications.php`).
- **Student Networking & Global Search**
  - Friend requests (send, accept, decline, cancel, remove), Follow/Unfollow, and Student Profiles with visibility controls (`public`, `friends`, `private`).
  - Live topbar search dropdown + full `pages/explore.php` search across Students, Posts, Communities, Resources, and Subjects.
- **Admin & Moderation Panel**
  - Role-based access control (`Student`, `Moderator`, `Administrator`).
  - Live MySQL dashboard statistics, User & Role management, Posts/Comments moderation, Communities & Resources management, Reports queue, Subjects/Faculties, and Platform Settings.
- **Design & UX**
  - Modern 2026 SaaS interface with Light Mode and Dark Mode toggle persisted in `localStorage`.
  - Fully responsive across desktop, laptop, tablet, and mobile (drawer sidebar + mobile bottom nav).

---

## Installation & Setup (XAMPP / Apache + PHP 8 + MySQL)

1. **Copy the project** into your web server root (for example, `htdocs/uniconnect` in XAMPP).
2. **Start Apache and MySQL** in XAMPP Control Panel.
3. **Import the database**:
   - Open `http://localhost/phpmyadmin`
   - Create or import `database.sql` (it creates the `uniconnect` database, all 35 tables, and realistic demo data).
4. **Configure database credentials** (if different from XAMPP defaults):
   - Edit `config/database.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) or set environment variables `UNICONNECT_DB_HOST`, `UNICONNECT_DB_NAME`, `UNICONNECT_DB_USER`, `UNICONNECT_DB_PASS`.
5. **Ensure `uploads/` is writable** by the web server (`uploads/profiles`, `uploads/posts`, `uploads/resources`).
6. **Open in browser**:
   - Visit `http://localhost/uniconnect/` (or `http://localhost:8000/` if using PHP's built-in server).

---

## Demo Login Credentials

All demo accounts use the password: **`Password123!`**

| Role | Email | Student / Staff ID |
| --- | --- | --- |
| **Administrator** | `admin@uniconnect.edu` | `ADM-0001` |
| **Moderator** | `mod.sara@uniconnect.edu` | `MOD-1001` |
| **Moderator** | `mod.omar@uniconnect.edu` | `MOD-1002` |
| **Student** | `moustafa@uniconnect.edu` | `2023001` |
| **Student** | `laila.nour@uniconnect.edu` | `2023002` |
| **Student** | `youssef.adel@uniconnect.edu` | `2023003` |

*(Plus 12 additional seeded student accounts in `database.sql`.)*

---

## Project Structure

```
├── index.php                  # Public landing page
├── login.php                  # Sign in
├── register.php               # Student registration
├── forgot-password.php        # Password recovery (token + dev link)
├── logout.php                 # Secure sign out
├── dashboard.php              # Main 3-column social feed
├── database.sql               # Complete MySQL schema & demo data
├── config/
│   └── database.php           # PDO connection & app constants
├── includes/
│   ├── auth.php               # Session security, RBAC, rate limiting
│   ├── csrf.php               # CSRF token generation & verification
│   ├── functions.php          # Escaping, uploads, notifications, logs
│   ├── post_helpers.php       # Post queries & card rendering
│   ├── header.php             # Top navigation & theme init
│   ├── sidebar.php            # Left navigation drawer
│   └── footer.php             # Modals, toasts, mobile nav, scripts
├── pages/
│   ├── explore.php            # Global search & explore
│   ├── profile.php            # Student profile
│   ├── communities.php        # Community directory & creation
│   ├── community.php          # Single community page & settings
│   ├── messages.php           # Private messaging UI
│   ├── friends.php            # Friends & student discovery
│   ├── resources.php          # Academic resources library
│   ├── notifications.php      # Notification center
│   ├── saved.php              # Saved posts & resources
│   └── settings.php           # Edit profile & change password
├── admin/
│   ├── _nav.php               # Admin sub-navigation
│   ├── index.php              # Admin/Mod overview & logs
│   ├── users.php              # User & role management
│   ├── posts.php              # Posts moderation
│   ├── communities.php        # Communities management
│   ├── resources.php          # Resources management
│   ├── reports.php            # Reports queue
│   └── settings.php           # Subjects, faculties & settings
├── api/
│   ├── posts.php              # Posts CRUD, save, share, report
│   ├── comments.php           # Comments & nested replies
│   ├── likes.php              # Post & comment likes
│   ├── communities.php        # Join, leave, approve/reject requests
│   ├── resources.php          # Secure file download, save, delete
│   ├── messages.php           # Chat polling, send, delete
│   ├── friends.php            # Friend requests & follows
│   ├── notifications.php      # Badge counts & mark read
│   └── search.php             # Live topbar search
├── assets/
│   ├── css/                   # style.css, dashboard.css, components.css, auth.css, admin.css, responsive.css
│   └── js/                    # main.js, posts.js, messages.js, notifications.js, search.js
└── uploads/
    ├── profiles/
    ├── posts/
    └── resources/
```

---

## Testing Checklist

- [x] **Authentication**: Registration validation, email/student_id uniqueness, login, remember me, logout, forgot/reset password, brute-force lockout.
- [x] **Posts & Feed**: Create text/question/announcement/image posts, edit own post, delete own/mod post, like/unlike, comment & reply, save, share, report, feed tabs & pagination.
- [x] **Communities**: Create public/private community, join/leave, request to join private community, approve/reject requests, update community rules/settings.
- [x] **Resources**: Upload allowed documents/images, block executables, filter by faculty/subject/year, authenticated download with counter, save & report.
- [x] **Messaging & Notifications**: Start 1-to-1 conversation, send text/image, Fetch API polling updates, unread badges, mark notifications as read.
- [x] **Admin & Security**: Role-based route protection (`requireRole`), CSRF verification on all POST/API actions, PDO prepared statements, XSS escaping on all user outputs.
