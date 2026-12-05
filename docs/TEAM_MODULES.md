# Team Module Assignments & Live Defense Ownership

This document maps each team member to their owned codebase modules, security responsibilities, and live-defense tracing areas.

| Team Member | Role / Focus | Owned Files & Classes | Key Logic & Security Tracing Responsibilities |
| :--- | :--- | :--- | :--- |
| **[Rana, Ma. Franchezka]** | Lead Architect & Database / Auth | `database/schema.sql`, `classes/Database.php`, `classes/User.php`, `login.php`, `register.php`, `logout.php` | InnoDB foreign keys (`CASCADE` vs. `RESTRICT`), `executePrepared()` parameter binding, `password_hash()`/`password_verify()`, `session_regenerate_id(true)`, and GAD Option B optional identity fields. |
| **[Agravante, Anika]** | Core Business Logic & File Security | `classes/Event.php`, `classes/Registration.php` | SQL transactions (`begin_transaction` / `commit` / `rollback`) in `createBooking()`, `finfo_file()` MIME validation, `TKT-XXX` generation, and GAD Option A `GROUP BY` queries excluding `cancelled` orders. |
| **[Sumpay, Carmel]** | Asynchronous API & Frontend UX | `api/filter_attendees.php`, `api/update_status.php`, `assets/app.js`, `assets/style.css` | Admin RBAC API guards (`403`/`405` JSON), debounced jQuery `$.ajax()` live search/sort/status updates, and DOM XSS prevention via `.text()`. |
| **[Ibo, Jonabel]** | Public Booking & Admin Dashboard UI | `index.php`, `templates/page.php`, `admin/dashboard.php` | `requireLogin()` / `requireAdmin()` guards, Post/Redirect/Get (PRG) flash flows, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping, and GAD revenue-share visualization. |