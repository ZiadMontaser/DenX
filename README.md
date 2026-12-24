# DenX

Dental clinic software for a local network: appointments, patient records,
prescriptions, printed certificates and reports. PHP 7.2 or newer with
MariaDB/MySQL; made for XAMPP on Windows.

| Role | Can do |
| --- | --- |
| Receptionist | Patients, booking and editing visits, entry fees |
| Dentist | Own visits and patients: notes, diagnosis, managements, prescriptions, printing |
| Admin | Patient list, diagnosis/treatment/visit reports, backup and restore |
| Super admin | Everything the admin can, plus staff, finance and clinic information |

## Install

1. Copy this folder into `C:\xampp\htdocs` and start Apache and MySQL.
2. Run `bin\windows\db-load.bat`. It creates `config\config.php` (fill in the MySQL
   password), creates the database and asks for the first super admin.
3. Open `http://localhost/<folder>/` and add the staff.

Without the script: copy `config/config.example.php` to `config/config.php`,
import `database/denx.sql`, then run `php bin/create-admin.php`.

The `.htaccess` files keep backups, configuration and code private. They need
`AllowOverride All`, which is XAMPP's default. Check it once: opening
`/<folder>/database/denx.sql` in a browser must give an error, not a file.

## Upgrade an existing clinic

1. **Back up the database first**, and keep a copy of the old program folder.
2. Move the old program folder out of `htdocs` and put the new one in its place.
   **Do not copy the new files over the old ones:** old pages left behind give
   access to patient records without a password. Then move your old `backups`
   folder into the new one.
3. Copy `config/config.example.php` to `config/config.php` and enter the MySQL
   password. Leave `db_charset` empty: names already stored in Arabic depend on it.
4. Run `C:\xampp\php\php bin\migrate.php`. It only adds missing tables, columns
   and indexes, and can be run again safely.

Staff keep their passwords. Each one is replaced by a secure hash at the next
login, after which the old version of the program no longer accepts it.

Forgotten password: a super admin double-clicks the person in the staff list, or
run `php bin/create-admin.php <username>` on the server.

## Backups

*App Data → Backup* downloads a copy and also keeps it in `backups/`. Restoring
first saves the current data there and puts it back if the restore fails.
Backups contain every patient record: store them somewhere private, and keep some
on another computer.

## Good to know

- Visits two or more days old open read-only. `Ctrl+Q` unlocks the open one.
- The Edit, Delete and Block buttons in lists also work by double-click (edit) and right-click (the rest).
- In a visit, the menu shows which sections already have something recorded, and
  an amber dot where something typed is not saved yet.
- In dialogs, Enter goes to the next field and saves on the last one. In a search
  box it picks the only match.
- Clicking a time in the week or day view books a visit at that time.
- Colors and layout are in `assets/css/app.css`; printed documents only use `assets/css/print_page.css`.
- In the table `patients`, the column `ssn` holds the **phone** and `sn` the SSN.
- An unknown birthdate is stored as `0000-00-00`.

## Code

```
*.php         the pages people open
api/          what the pages call, one file per action, grouped by subject
  visits/  patients/  notes/  items/  staff/  clinic/  reports/  backup/
app/          shared PHP code
  bootstrap.php   configuration, database, login checks, validation
  records.php     the parts of a visit's record and their database columns
  views/          page header, forms and report tabs
  data/           diagnosis and treatment codes offered while typing
assets/       styles, scripts, logo, and third-party libraries in vendor/
  js/shared/      used by every page; js/<page>.js is one page's own script
bin/          command-line tools; windows/ has the setup scripts
config/       config.php (yours, not in git) and its example
database/     schema for new installations
tests/        end-to-end tests
```

**To add an action,** create a file in `api/`. It must call `require_role(...)`, or
`require_role_post(...)` if it changes something (which also checks the request
token), itself or through a function in `app/records.php`. The tests fail if any
file in `api/` answers without a login. Pass values to SQL only as parameters, and
to HTML only through `h()` or jQuery's `.text()`.

**To add a note to the visit record,** add it to `NOTES` in `app/records.php`, its
table to `app/schema.php` and `database/denx.sql`, and its tab to `dentist.php` and
`assets/js/dentist.js`.

Tests, using a separate database that is deleted afterwards:

    php tests/api.php
