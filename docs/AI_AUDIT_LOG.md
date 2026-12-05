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