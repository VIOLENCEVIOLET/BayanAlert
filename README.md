# BayanAlert

BayanAlert is a community complaint and hazard reporting system for Barangay Talon, Amadeo, built with Laravel 12.

## Main features

**Residents**
- Registration with home address and a valid ID photo
- Dashboard with total, monthly, in-progress, completed and withdrawn counts
- Complaint type and dependent specific-complaint dropdowns; urgency is assigned by the server, never chosen by the resident
- Fire and natural hazards are reported through complaint categories (no separate emergency toggle)
- Up to four private report-photo attachments
- Report history with automatic filters (status, case group, date range with quick presets), sorting and page size
- Message thread on each report to talk with barangay staff
- Notification bell with unread count, in-app notification list and "mark all read"

**Barangay staff**
- Admin console with summary cards, a "needs attention" queue (urgent or stale reports), a monthly intake chart and the full report archive
- Search, status/case-group/date filters (applied automatically), priority and newest/oldest sorting
- Bulk status actions, per-report status and priority overrides with notes
- Soft delete and restore (deleted archive), filtered CSV export
- Admin-only viewing of submitted ID photos and reporter addresses
- Staff replies in each report's message thread

**Accounts and access**
- Roles: resident and admin; new registrations are always residents
- Security question chosen at signup, with normalized answers, used for password recovery
- Password change (current password + security answer) and security-question change (old answer required)
- Email addresses are normalized to lowercase and limited to letters, numbers and `@ . _ -`
- Login is rate limited after repeated failures
- Profile page with an ID-style record, uploadable avatar, and the government ID on file (view or replace)
- Settings page with default report preferences and notification toggles

**Interface**
- Responsive Blade pages and one local stylesheet (no build step)
- Auto-applying filters, confirmation prompts, dismissible flash messages, photo lightbox and custom pagination

## Run locally in VS Code

Open the BayanAlert folder in VS Code. In a PowerShell terminal in that folder, run:

~~~powershell
& 'C:\xampp\php\php.exe' artisan package:discover
& 'C:\xampp\php\php.exe' artisan migrate --seed
& 'C:\xampp\php\php.exe' artisan serve
~~~

Open http://127.0.0.1:8000.

If PHP is already on your PATH, replace the XAMPP executable path with php.

## Prepared sign-in accounts

| Role | Email | Password | Security question | Answer |
| --- | --- | --- | --- | --- |
| Resident | resident@bayanalert.test | ResidentBA123 | Favorite cartoon | Regular Show |
| Admin | admin@bayanalert.test | AdminBA123 | Favorite cartoon | Regular Show |
| Admin | johndoe@gmail.com | JaneDoe12 | Elementary school | Talon Elementary School |

Security answers ignore letter case, extra spaces, and punctuation.

New registrations always receive the resident role. To promote an existing account to staff:

~~~powershell
& 'C:\xampp\php\php.exe' artisan bayanalert:make-admin someone@example.com
& 'C:\xampp\php\php.exe' artisan bayanalert:make-admin someone@example.com --revoke
~~~

## Tests

~~~powershell
& 'C:\xampp\php\php.exe' artisan test
~~~

The suite covers authentication, email rules, report filing and validation, authorization, admin actions, messages, notifications and CSV export.

## Password changes and recovery

Signing up asks you to pick a security question and answer it. The answer is stored hashed and normalized (case, spacing and punctuation are ignored).

- **Profile** (click your avatar or the Profile menu) shows your details as an ID-style record, lets you upload an avatar, and lets you view or replace the government ID on file.
- **Settings** holds default report preferences and notification toggles, password change (current password + security answer), and security-question change (the answer to the current question is required).

On the sign-in page, Forgot your password? asks for your email: unknown emails show "Account not found", known emails show that account's security question so you can answer it and set a new password. Requests are rate limited.

## Reports and status

Reports start at Awaiting review. Staff can set them to In progress, Resolved, or Cancelled, and can override the assigned priority. Residents can cancel their own complaint while it is awaiting review or in progress. Each status change, priority change or withdrawal is written to the report history.

In-progress cases include Awaiting review and In progress reports; completed cases are resolved reports; cancelled-by-resident cases are tracked separately from staff cancellations. The admin archive keeps every report, including deleted ones (restorable from the deleted archive), and exports the matching records as CSV.

## Notifications

Residents are notified when staff change a report's status or priority, or reply to its message thread. Staff are notified when a new report is filed, a resident withdraws a report, or a resident replies. Notifications are in-app only (bell in the header and a notifications page); no email or SMS is sent.

## Location lists

The Amadeo municipality and barangay options are configured in `config/bayanalert.php`. The barangay list follows the Philippine Statistics Authority PSGC listing for Amadeo. The landmark dropdown uses the recorded locations; an Other option lets residents enter another landmark. Edit the config file to change these lists.

## Database and uploaded files

The app uses SQLite at `database/database.sqlite`. Uploaded report photos and resident ID photos are stored under Laravel's private local storage; their paths are saved in the database. ID photos are served only through an admin-only route.

## Personal data and scope

- The ID upload accepts JPG, PNG, or WebP images up to 10 MB. Staff can view the image, but the app does not automatically verify identity.
- Anonymous display hides a resident name in the report queue. Authorized staff can still see the account for follow-up.
- The text-update checkbox stores a preference; no SMS provider is connected.
- The app records reports for staff review; it does not dispatch emergency responders.
- Emergency contact numbers are not configured.
- Location is stored as entered text. There is no GPS or interactive map.
- The application is configured for local use. A public deployment needs its own server and production configuration.

## Project folders

- app/Enums — report status and priority enums
- app/Http/Controllers — request handling and report logic
- app/Http/Requests — form validation
- app/Http/Middleware — admin access control
- app/Models — users, reports, photos, updates and messages
- app/Notifications — in-app notification payloads
- app/Policies — report authorization rules
- app/Rules — email character rule
- app/Console/Commands — the make-admin command
- database/migrations — database structure and upgrades
- database/seeders — prepared accounts and report records
- resources/views — Blade page templates
- public/css/bayanalert.css and public/js/bayanalert.js — styles and progressive-enhancement scripts
- storage/app/private — private uploads
- tests/Feature and tests/Unit — automated tests
