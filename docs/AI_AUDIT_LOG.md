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