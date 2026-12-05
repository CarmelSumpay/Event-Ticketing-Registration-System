# Structured Prompt Iteration Log

- **Project:** Gatepass — Event Ticketing Registration System (ITEC 311 Final Project)
- **Full Transcript Archive Location:** `docs/transcripts/` (Exported PDFs/links of all Copilot & Claude sessions)

---

## Summary of Prompt Iterations

| Step | Target File / Module | AI Tool | Architectural Focus & Constraints Given | Verified By |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `database/schema.sql` | GitHub Copilot | Normalized 5-table InnoDB schema with Primary/Foreign Keys, GAD Option B columns (`gender`, `pronouns`), Admin Event CRUD support (`is_active`), and seed data (SQL-only constraint). | [Your Name] |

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