# Structured Prompt Iteration Log

- **Project:** Gatepass — Event Ticketing Registration System (ITEC 311 Final Project)
- **Full Transcript Archive Location:** `docs/transcripts/` (Exported PDFs/links of all Copilot & Claude sessions)

---

## Summary of Prompt Iterations

| Step | Target File / Module | AI Tool | Architectural Focus & Constraints Given | Verified By |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `database/schema.sql` | GitHub Copilot | Normalized 5-table InnoDB schema with Primary/Foreign Keys, GAD Option B columns (`gender`, `pronouns`), Admin Event CRUD support (`is_active`), and seed data (SQL-only constraint). | [Rana] |
| 2 | `classes/Database.php`, `classes/User.php` | GitHub Copilot | PHP 8+ OOP encapsulation (`private` DB credentials), centralized `executePrepared()` helper, `password_hash()`/`password_verify()`, `session_regenerate_id(true)`, and RBAC guards (`requireLogin`, `requireAdmin`). | [Agravante] |
| 3 | `classes/Event.php`, `classes/Registration.php` | GitHub Copilot | Admin Event/Schedule CRUD with `ON DELETE RESTRICT` handling, server-side price lookup, `finfo_file()` MIME upload validation, whitelisted `ORDER BY`, and SQL `GROUP BY` GAD analytics. | [Sumpay] |
| 4 | `api/filter_attendees.php`, `api/update_status.php`, `assets/app.js` | GitHub Copilot | RBAC-protected JSON endpoints (`json_encode()`), debounced jQuery `$.ajax()` live search/sort/status updates, and XSS-safe `.text()` DOM rendering. | [Rana&Ibo] |
| 5 | `register.php`, `login.php`, `logout.php`, `index.php`, `templates/page.php` | GitHub Copilot | RBAC login guards, PRG redirects, GAD Option B gender/pronouns registration inputs, and XSS-escaped private attendee ticket cards. | [Agravante&Sumpay] |
| 6 | `admin/dashboard.php`, `assets/app.js`, `assets/style.css` | GitHub Copilot | Admin RBAC guard (`requireAdmin`), Event/Schedule CRUD with PRG flash feedback, GAD Option A disaggregated analytics with revenue-share bars, and 12-column AJAX attendee table. | [All] |
---

## Detailed Iteration Records

### Iteration 1: Relational MySQL Schema & GAD Data Modeling
- **AI Tool Used:** GitHub Copilot Chat (VS Code)
- **Target File:** `database/schema.sql`
- **Transcript Reference:** `docs/transcripts/01_copilot_database_schema.pdf` *(save your exported Copilot chat here before submission)*
- **Prompt Strategy & Constraints Applied:**
  Instead of dumping the entire assignment brief into a single prompt, we isolated the database architecture layer first and enforced strict structural constraints:
  1. **Workspace Context:** Referenced `#file:includes/data.php` so Copilot preserved existing midterm domain entities (4 events, nested multi-day schedules, and 3 ticket tiers).
  2. **Normalization & Referential Integrity:** Required `InnoDB` engine, `utf8mb4` encoding, explicit `PRIMARY KEY` / `AUTO_INCREMENT`, `ON DELETE CASCADE` for event schedules, and `ON DELETE RESTRICT` for ticket registrations to prevent orphaned bookings.
  3. **GAD Integration (Option A & B):** Added nullable `gender` and `pronouns` fields on `users` to support inclusive profile registration (Option B) and `GROUP BY` gender-disaggregated analytics in the Admin dashboard (Option A).
  4. **Scope Control:** Explicitly instructed Copilot to output **SQL only** (no PHP yet) so the database schema could be reviewed and imported into phpMyAdmin before writing backend classes.
- **Verification & Outcome:**
  - Verified all 5 `CREATE TABLE` statements and foreign key constraints in phpMyAdmin (`gatepass_db`).
  - Confirmed seed `INSERT` statements populated the 4 Bicol events, 8 schedule dates, 3 ticket tiers, and 1 default administrator account.

  ### Iteration 2: OOP Database Layer, Secure Authentication & RBAC
- **AI Tool Used:** GitHub Copilot Chat (VS Code — New Session)
- **Target Files:** `classes/Database.php`, `classes/User.php`
- **Transcript Reference:** `docs/transcripts/02_copilot_database_and_user_auth.pdf`
- **Prompt Strategy & Constraints Applied:**
  Started a fresh Copilot session to isolate the data-access and authentication layer from the SQL schema step, enforcing strict security and OOP constraints:
  1. **Strict Typing & Encapsulation:** Required `declare(strict_types=1);` and `private` visibility for `$host`, `$dbName`, `$username`, `$password`, and `$conn` inside `Database.php` so raw credentials cannot be accessed outside the class.
  2. **Centralized Prepared Statements:** Enforced a reusable `executePrepared()` wrapper using `prepare()`, `bind_param()`, and `execute()` to eliminate raw SQL concatenation across all user queries.
  3. **Password & Session Hardening:** Specified `password_hash(..., PASSWORD_DEFAULT)` on registration, `password_verify()` on login, `session_regenerate_id(true)` to prevent session fixation, and explicit `exit;` calls inside `requireLogin()` and `requireAdmin()`.
  4. **Separation of Concerns:** Prohibited HTML output inside both classes, requiring structured `['success' => bool, 'errors' => array]` return payloads instead.
- **Verification & Outcome:**
  - Verified `Database.php` connects cleanly to `gatepass_db` using `utf8mb4` without leaking credentials on error.
  - Audited `User.php` and caught missing email lowercase normalization and empty-string handling on optional GAD fields (`gender`, `pronouns`), logging and fixing both in `docs/AI_AUDIT_LOG.md` (Entry 1).


### Iteration 3: Admin Event CRUD, Server-Side Ticket Booking & GAD Disaggregated Analytics
- **AI Tool Used:** GitHub Copilot Chat (VS Code — New Session)
- **Target Files:** `classes/Event.php`, `classes/Registration.php`
- **Transcript Reference:** `docs/transcripts/03_copilot_event_and_registration.pdf`
- **Prompt Strategy & Constraints Applied:**
  Started a new Copilot session referencing `#file:database/schema.sql`, `#file:classes/Database.php`, and `#file:includes/functions.php` to enforce OOP modularity, transaction safety, and strict input/output boundaries:
  1. **Admin Event & Schedule CRUD (`Event.php`):** Required transactional `INSERT`/`UPDATE` across `events` and `event_schedules`, plus graceful `mysqli_sql_exception` handling (`SQLSTATE` / error code `1451`) when `ON DELETE RESTRICT` prevents deleting events with existing ticket sales.
  2. **Zero-Trust Booking & Upload Security (`Registration.php`):** Required querying ticket tier prices directly from MySQL (never trusting client-submitted totals), inspecting uploaded badge photos via `finfo_file()` MIME detection (JPG/PNG/WebP, max 2 MB), and generating sequential `TKT-XXX` codes inside a database transaction with file rollback on failure.
  3. **SQL Injection Prevention & GAD Reporting:** Enforced a strict `ASC`/`DESC` whitelist before interpolating `ORDER BY` in `getAttendees()`, and specified `GROUP BY` queries using `COALESCE(NULLIF(TRIM(u.gender), ''), 'Unspecified')` for the Admin GAD Option A dashboard.
- **Verification & Outcome:**
  - Verified all SQL operations route through `$this->database->executePrepared()`.
  - Audited both classes and caught two logic bugs—mandatory guest speaker validation blocking speaker-less events and cancelled tickets inflating GAD revenue totals—documenting and fixing both in `docs/AI_AUDIT_LOG.md` (Entry 2).


  ### Iteration 4: Asynchronous JSON API Endpoints & Dynamic jQuery AJAX Layer
- **AI Tool Used:** GitHub Copilot Chat (VS Code — New Session)
- **Target Files:** `api/filter_attendees.php`, `api/update_status.php`, `assets/app.js`
- **Transcript Reference:** `docs/transcripts/04_copilot_ajax_endpoints.pdf`
- **Prompt Strategy & Constraints Applied:**
  Started a fresh Copilot session referencing `#file:classes/Database.php`, `#file:classes/User.php`, `#file:classes/Registration.php`, and `#file:assets/app.js` to replace static page reloads with asynchronous JSON communication while protecting against unauthorized access and DOM XSS:
  1. **RBAC-Protected JSON Endpoints (`api/*.php`):** Enforced `Content-Type: application/json; charset=utf-8` headers, HTTP method validation (`POST` on `update_status.php`), and `User::isAdmin()` checks returning HTTP `403`/`405` JSON responses before executing any database queries.
  2. **Server-Enriched JSON Payloads (`api/filter_attendees.php`):** Combined `Registration::getAttendees()` with `formatPeso()`, `getSpendLevel()`, and `getGroupType()` helper outputs inside `json_encode()`.
  3. **XSS-Safe jQuery AJAX Rendering (`assets/app.js`):** Required debounced `$.ajax()` filtering (`#adminSearch`, `#adminEventFilter`, `#adminSort`), inline status updates (`.status-select`), and strict `.text()` / `.attr()` node construction instead of raw HTML string concatenation.
- **Verification & Outcome:**
  - Verified unauthenticated requests to `api/filter_attendees.php` return HTTP `403` JSON (`{"success":false,"message":"Unauthorized"}`).
  - Audited `assets/app.js` and removed the obsolete midterm HTML-scraping `.sort-controls` handler while adding badge thumbnail and GAD gender/pronouns cells to `renderAttendees()`, logging the refactor in `docs/AI_AUDIT_LOG.md` (Entry 3).


  ### Iteration 5: Authentication Flow, GAD Option B Registration & Public Booking Portal
- **AI Tool Used:** GitHub Copilot Chat (VS Code — New Session)
- **Target Files:** `register.php`, `login.php`, `logout.php`, `index.php`, `templates/page.php`
- **Transcript Reference:** `docs/transcripts/05_copilot_auth_and_booking_ui.pdf`
- **Prompt Strategy & Constraints Applied:**
  Started a fresh Copilot session referencing the OOP classes and CSS stylesheet to connect the authentication and attendee booking workflows to MySQL:
  1. **GAD Option B Registration (`register.php`):** Included optional `gender` allowlist select and `pronouns` input alongside `User::register()` validation and PRG redirect to `login.php?registered=1`.
  2. **Role-Aware Login & Logout (`login.php`, `logout.php`):** Routed admins to `admin/dashboard.php` and attendees to `index.php`, using `User::logout()` to destroy sessions cleanly.
  3. **Authenticated Booking & Digital Badges (`index.php`, `templates/page.php`):** Enforced `$user->requireLogin()`, queried active events and ticket tiers from MySQL, processed badge uploads via `Registration::createBooking()` with `$_SESSION['flash_success']` PRG feedback, and escaped all user output with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Verification & Outcome:**
  - Verified `git diff` preserved all prior `User.php` and `Registration.php` security fixes.
  - Audited `templates/page.php` and `assets/app.js` and reconnected jQuery 3.7.1, `data-price` attributes, `#live-total`, and `#badge-photo-preview`, logging the refactor in `docs/AI_AUDIT_LOG.md` (Entry 4).


### Iteration 6: Admin Dashboard, GAD Option A Disaggregated Analytics & Event CRUD
- **AI Tool Used:** GitHub Copilot Chat (VS Code — New Session)
- **Target Files:** `admin/dashboard.php`, `assets/app.js`, `assets/style.css`
- **Transcript Reference:** `docs/transcripts/06_copilot_admin_dashboard.pdf`
- **Prompt Strategy & Constraints Applied:**
  Started a fresh Copilot session referencing all OOP classes, JSON endpoints, and frontend assets to build the unified administrative control center:
  1. **RBAC Entry Guard & PRG CRUD:** Enforced `$user->requireAdmin('../login.php')` before output and wired `create_event`, `update_event`, and `delete_event` forms to `Event` methods with `$_SESSION['admin_flash']` PRG redirects.
  2. **GAD Option A Analytics:** Rendered KPI totals alongside disaggregated tables and percentage share bars for Gender Identity, Ticket Tier, and Gender × Ticket Tier cross-tabulation.
  3. **Dynamic 12-Column AJAX Attendee Table:** Connected `#adminSearch`, `#adminEventFilter`, `#adminSort`, and `.status-select` to `api/filter_attendees.php` and `api/update_status.php` via jQuery `$.ajax()`.
- **Verification & Outcome:**
  - Audited `admin/dashboard.php` for XSS escaping (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) and confirmed all 12 table headers align with `renderAttendees()` in `assets/app.js`.