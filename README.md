# Workforce Scheduler

**Integrated Workforce Scheduling and Employee Request Management System**
IMS568 Final Year Project (Information Systems Management)

A web application that brings **technician site scheduling** and **employee leave management** together, so that
approved leave is checked automatically whenever someone is scheduled. It is a general-purpose prototype, tested with
synthetic data.

Built with Laravel 10, Laravel Breeze (Blade), Tailwind CSS, Alpine.js, Vite and MySQL.

## Roles

| Role | Can do |
|---|---|
| Employee (`employee`); technicians are employees with the technician flag | Request leave, see own leave, own schedule and own notifications |
| Operations Manager (`manager`) | Approve or reject leave, create and reschedule assignments, handle "Needs review", view reports |
| System Administrator (`administrator`) | Manage employees, accounts, roles and sites (working locations); view reports |

A technician is an employee with `is_technician = true` and `employment_status = active`. Only technicians can be
assigned to sites.

## Main rules

- Leave: the last day cannot be before the first; only *annual* and *emergency* leave; a request must contain at least one
  working day (Monday to Friday).
- Only a manager decides leave, once. Rejection needs remarks.
- A technician cannot be assigned during **approved** leave. Pending and rejected leave do not block. Approved leave can never be overridden.
- A technician cannot have two active assignments on the same days, unless the manager **confirms on purpose**
  (tick the box, press **Save anyway**). Every manager is then notified ("Technician at two sites").
- Approving leave marks overlapping assignments as **Needs review** (nothing is deleted).
- Rescheduling never edits in place: the old version becomes *superseded* (History) and a new one is created.
- Each site has a working week: Monday to Friday, or Sunday to Thursday (Kelantan, Terengganu and Kedah). Days off are gaps
  on the schedule board, and all reports count **working days** only.

## Setup (Laragon or any PHP 8.1+ machine)

Requirements: PHP 8.1 or newer, Composer, Node.js 18 or newer, MySQL 8 (or MariaDB 10.4+).

```bash
git clone <your-repo-url> workforce-system
cd workforce-system
composer install
npm install
npm run build
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Create the database (Laragon: *Database* button, or HeidiSQL):

```sql
CREATE DATABASE workforce_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then create the tables and the demo data:

```bash
php artisan migrate --seed
```

Open <http://workforce-system.test> (Laragon) or run `php artisan serve` and open <http://127.0.0.1:8000>.

To start again with fresh demo data: `php artisan migrate:fresh --seed`.
To make the demo data look as if "today" is another date, set `DEMO_DATE=2027-01-13` in `.env` before seeding.

## Deploying to Railway

The repository includes a `Dockerfile` (PHP 8.3 + Apache), so Railway builds it as is.

1. On railway.com, choose **New Project → Deploy from GitHub repo** and pick this repository.
2. In the same project, choose **+ New → Database → MySQL**.
3. Open the app service, go to **Variables**, and add:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | output of `php artisan key:generate --show` |
   | `APP_URL` | the public URL from step 4, e.g. `https://xxx.up.railway.app` |
   | `DB_CONNECTION` | `mysql` |
   | `DATABASE_URL` | `${{MySQL.MYSQL_URL}}` |

4. Under **Settings → Networking**, choose **Generate Domain** and put that URL in `APP_URL`.

On each start the container caches config, runs `migrate --force` and seeds the demo data
only if the database has no users, so redeploys keep data. To reset the demo data, set
`RESEED_ON_DEPLOY=true` for one deploy, then remove it. Demo login buttons are hidden
because the image runs with `APP_ENV=production` and `APP_DEBUG=false`.

## Demo accounts

All passwords: `password`. On a local environment (`APP_ENV=local`) the sign-in page has buttons that fill these in.

| Role | E-mail |
|---|---|
| System Administrator (Aisyah Admin) | `admin@example.com` |
| Operations Manager (Mahmud Manager) | `manager@example.com` |
| Technicians (Ahmad Faiz … Tan Kok Wai) | `tech1@example.com` … `tech20@example.com` |

The seeder creates 22 sites (16 government agencies and public bodies, one per state or federal territory, plus 6 more;
the Kelantan, Terengganu and Kedah sites work Sunday to Thursday and their jobs run Sunday to Thursday),
hand-written demo scenarios (see `docs/DEMO.md`) and random filler assignments (fixed seed) until 5 February 2027.
No technician is ever at two sites on the same day in the seeded data.

## Tests

Tests use SQLite in memory, so no MySQL is needed:

```bash
php artisan test
```

## Where things are

| Path | What |
|---|---|
| `app/Services/ScheduleConflictService.php` | All scheduling rules: validation, clash report, "needs review" flags |
| `app/Services/AssignmentService.php` | Create and reschedule inside a transaction with a row lock |
| `app/Services/LeaveService.php` | Submit and decide leave |
| `app/Services/RosterBuilder.php` | Builds the schedule board (days, rows, boxes, lanes, tooltips) |
| `app/Services/WorkflowNotifier.php` | Who is told what (in-system notifications) |
| `app/Http/Middleware/EnsureRole.php` | Role check on every protected route group |
| `app/Support/` | `DateRange` (inclusive ranges), `WorkWeek`, `Csv` (formula neutralisation) |
| `database/seeders/DatabaseSeeder.php` | Demo data |
| `resources/views/components/roster.blade.php` | The schedule board |
| `tests/` | Feature and unit tests (`tests/Concerns/CreatesWorkforceData.php` has the helpers) |
| `docs/DEMO.md` | Demo script (Bahasa Melayu) |

## Security

Hashed passwords, session login, CSRF on every form, server-side validation, role middleware on every route group,
users can only read their own notifications, escaped output, and CSV cells starting with `=`, `+`, `-` or `@` are
neutralised. `.env`, `vendor/` and `public/build/` are not committed.

## Known limitations

- Manual scheduling only: no optimisation, no skill matching, no route planning.
- No e-mail or SMS: notifications are in-system only.
- Single-level approval (one manager decides).
- Leave in reports is counted on a Monday to Friday week.
- Only annual and emergency leave; no leave balances or public holidays.
- Prototype tested with synthetic data (local server and a Railway trial deployment).
