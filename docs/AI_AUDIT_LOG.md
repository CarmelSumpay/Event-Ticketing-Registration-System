# AI Code Audit & Refactoring Log

## Entry 1: Email Case-Normalization & Null-Sanitization for Optional GAD Fields
- **AI Tool Used:** GitHub Copilot Chat (VS Code)
- **Target File:** `classes/User.php` (`register()` and `login()`)
- **Issue Identified (Data Integrity & GAD Analytics Accuracy):**
  Copilot applied `trim()` to `$email` but omitted `strtolower()`, creating inconsistent case handling during duplicate email checks and login lookups. Additionally, Copilot inserted nullable GAD fields (`$gender`, `$pronouns`) directly into MySQL without trimming or converting blank form submissions (`""`) into `NULL`, which would fragment empty strings vs. `NULL` values in our Admin GAD Analytics `GROUP BY` queries.
- **Original AI Code:**
  ```php
  $fullName = trim($fullName);
  $email = trim($email);
  // ...
  \$this->database->executePrepared(
      "INSERT INTO users (full_name, email, password_hash, role, gender, pronouns)
       VALUES (?, ?, ?, 'attendee', ?, ?)",
      'sssss',
      [\$fullName, $email,$passwordHash, $gender,$pronouns]
  )->close();


  ## Entry 2: Optional Event Guest Validation & Cancelled-Order Revenue Distortion in GAD Analytics
- **AI Tool Used:** GitHub Copilot Chat (VS Code)
- **Target Files:** `classes/Event.php` (`createEvent()`) and `classes/Registration.php` (`getGadAnalytics()`)
- **Issue Identified (Domain Logic & Reporting Accuracy):**
  1. In `Event::createEvent()`, Copilot enforced `$guest` as a mandatory field, contradicting `database/schema.sql` (`guest VARCHAR(150) NOT NULL DEFAULT ''`) where multi-day festivals and e-sports tournaments do not always feature a guest speaker.
  2. In `Registration::getGadAnalytics()`, Copilot aggregated `SUM(r.qty)` and `SUM(r.total)` across all registration statuses without excluding `'cancelled'` records, causing cancelled bookings to inflate GAD revenue and attendance reports.
- **Refactored & Hardened Code:**
  - Removed `'guest'` from the required-fields check in `Event::createEvent()` while keeping `trim($guest)` sanitization.
  - Added `WHERE r.status != 'cancelled'` across all `GROUP BY` queries in `Registration::getGadAnalytics()` and added a cross-tabulated `by_gender_and_tier` query so admins can evaluate gender representation across ticket tiers.
- **Verification & Impact:**
  Verified admins can create new events without a guest speaker and confirmed cancelling an attendee record immediately deducts their tickets and revenue from the GAD analytics totals.


  ## Entry 3: Removing Legacy HTML-Scraping AJAX Handler & Preserving Badge/GAD Columns in JSON Rendering
- **AI Tool Used:** GitHub Copilot Chat (VS Code)
- **Target File:** `assets/app.js` (and scope check on `classes/User.php`)
- **Issue Identified (Architecture Consistency & Unintended Scope Mutation):**
  1. Copilot left the midterm HTML-scraping `.sort-controls` `$.ajax({ dataType: 'html' })` handler in `assets/app.js` alongside the new `filter_attendees.php` JSON endpoint, creating duplicate sorting paths.
  2. Copilot's `renderAttendees()` DOM builder omitted the attendee's badge photo thumbnail and gender/pronouns columns, causing table columns to shift after an AJAX search or filter.
  3. Copilot also touched `classes/User.php` unprompted, requiring a `git diff` audit to ensure Entry 1's normalization fixes remained intact.
- **Refactored & Hardened Code:**
  - Removed the legacy HTML-scraping `.sort-controls` handler so all attendee sorting and filtering flows through `../api/filter_attendees.php` (`dataType: 'json'`).
  - Updated `renderAttendees()` using safe jQuery `.text()` and `.attr()` nodes to render the badge photo thumbnail and GAD gender/pronoun metadata consistently.
- **Verification & Impact:**
  Verified `git diff classes/User.php` preserved Entry 1 fixes and confirmed `assets/app.js` renders all attendee columns cleanly via JSON without page reloads.


## Entry 4: Reconnecting jQuery Live Total Calculator & Badge Photo Preview to Public Booking Template
- **AI Tool Used:** GitHub Copilot Chat (VS Code)
- **Target Files:** `templates/page.php` and `assets/app.js`
- **Issue Identified (Missing Frontend Script & DOM Hook Regression):**
  When refactoring `templates/page.php` for authenticated MySQL bookings, Copilot omitted the jQuery and `assets/app.js` `<script>` tags before `</body>`, switched ticket tiers to a `<select id="tier-id">` without `data-price` attributes, and removed the `#live-total` and `#badge-photo-preview` elements—breaking live price estimation and client-side badge image preview.
- **Refactored & Hardened Code:**
  - Restored SRI-verified jQuery 3.7.1 and `assets/app.js` at the end of `templates/page.php`.
  - Added `data-price` attributes to `#tier-id` options alongside `#live-total` (`aria-live="polite"`) and `#badge-photo-preview`, and updated `updateLiveTotal()` in `assets/app.js` to read `#tier-id option:selected`.
- **Verification & Impact:**
  Verified changing ticket tiers or quantities updates the live PHP total immediately and selecting a badge photo renders a local preview prior to upload.