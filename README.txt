BAYANALERT
Community Complaint and Hazard Reporting System
Barangay Talon, Amadeo

OVERVIEW
BayanAlert lets residents submit community complaints and hazard reports and check their status. Barangay staff can review reports, add updates, reply to residents, and track filed cases.

TECHNOLOGY
- Laravel 12 and PHP 8.2
- SQLite database
- Blade web pages, one local CSS file and one local JS file (no build step)
- Laravel Eloquent models and migrations
- PHPUnit feature and unit tests

RUN LOCALLY IN VS CODE
Open the BayanAlert folder. Open a PowerShell terminal in that folder (the folder containing artisan) and run:

& 'C:\xampp\php\php.exe' artisan package:discover
& 'C:\xampp\php\php.exe' artisan migrate --seed
& 'C:\xampp\php\php.exe' artisan serve

Then visit http://127.0.0.1:8000.

PREPARED SIGN-IN ACCOUNTS
Resident: resident@bayanalert.test / ResidentBA123
  Security question: favorite cartoon / Regular Show
Admin: admin@bayanalert.test / AdminBA123
  Security question: favorite cartoon / Regular Show
Admin: johndoe@gmail.com / JaneDoe12
  Security question: elementary school / Talon Elementary School
Security answers ignore letter case, extra spaces and punctuation.
New registrations are residents. Promote an account with:
& 'C:\xampp\php\php.exe' artisan bayanalert:make-admin someone@example.com
Add --revoke to return the account to the resident role.

TESTS
& 'C:\xampp\php\php.exe' artisan test

EMAIL RULES
Email addresses are trimmed, lowercased, and limited to letters, numbers and @ . _ -. Passwords are unchanged.

PROFILE, SETTINGS AND RECOVERY
Profile shows your details as an ID-style record, lets you upload an avatar, and view or replace your government ID. Settings holds default report preferences, notification toggles, password change (current password plus security answer) and security-question change (the old answer is required).
On sign-in, Forgot your password? asks for your email. Unknown emails show "Account not found."; known emails show the account's security question so you can answer it and set a new password.

REPORTING
Residents choose a complaint type, then a specific complaint, enter details and location, and may attach up to four photos. Choosing Other opens a text box. Urgency is assigned by the server from config/bayanalert.php; residents cannot select priority. Edit that file to change complaint choices, urgency mappings and location lists.

Reports start as Awaiting review. Staff can mark them In progress, Resolved, or Cancelled, and can override priority. A resident can cancel their own complaint while it is awaiting review or in progress. Each change is added to report history with a timestamp.

FILTERS
Report lists and the admin archive apply filters automatically when a control changes. Quick presets (today, 7 days, 30 days, this month), sorting and page size are available, and active filters appear as removable chips.

MESSAGES AND NOTIFICATIONS
Each report has a message thread between the resident and barangay staff. The header notification bell (for residents and staff) shows unread updates: status or priority changes, replies, new reports for staff, and resident withdrawals. Notifications are in-app only; no email or SMS is sent.

ADMIN WORKFLOW
The admin console groups its content into summary cards, a needs-attention queue (urgent or stale reports), a monthly intake chart, and the report archive. Staff can bulk-update statuses, override priority, soft-delete and restore reports, and export the filtered archive as CSV.

DATABASE
SQLite file: database/database.sqlite
Main tables: users, reports, report_photos, report_updates, report_messages, notifications.
Report photo and ID photo files live in Laravel private local storage; the database keeps their paths and metadata. Backups may be kept in database/backups.

CURRENT SCOPE
- The text-update checkbox stores a preference. No SMS provider is connected.
- BayanAlert does not dispatch emergency responders.
- Emergency contact numbers are not configured.
- There is no GPS map.
- The application is set up for local use.
