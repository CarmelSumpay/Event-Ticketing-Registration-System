| count, asort | index.php |
# GATEPASS - Event Ticketing

GATEPASS is a PHP 8+ and MySQL event booking application. Copy the project into
`MAMP/htdocs/<your-folder>/`, import `database/schema.sql` into a database named
`gatepass_db`, and open `http://localhost:8888/<your-folder>/`. The default
database connection uses MAMP's `root` account with an empty password. The
`uploads/` folder must be writable by PHP.

## Main pages

| Page | Purpose |
|---|---|
| `register.php` | Create an attendee account, with optional gender and pronouns |
| `login.php`, `logout.php` | Authenticate and end attendee/admin sessions |
| `index.php` | Browse active events, book tickets, and view the logged-in attendee's tickets and digital badges |
| `templates/page.php` | Render the attendee booking page and account navigation |
| `classes/User.php` | Validate registration and manage authentication/session state |
| `classes/Event.php` | Load events and schedules from MySQL |
| `classes/Registration.php` | Create bookings and retrieve ticket tiers and attendee bookings |

Page output escapes dynamic HTML with `htmlspecialchars(..., ENT_QUOTES,
'UTF-8')`. Registration and booking submissions use Post/Redirect/Get after
success to prevent accidental resubmission.
