# Paathshala LMS

A Learning Management System with courses, batches, enrolments, live classes, attendance and progress. Take-home assignment, Paromita Dutta.

**Stack:** PHP 8.3, Laravel 13, MySQL 8, Blade, plain CSS and JavaScript (no build step).

| Document | Content |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Design choices, the five scenarios, trade-offs, known gaps |
| [docs/er-diagram.png](docs/er-diagram.png) ([PDF](docs/er-diagram.pdf), [source](docs/er-diagram.dot)) | Database schema |
| [docs/API.md](docs/API.md) | Endpoints, examples, errors |
| [docs/WALKTHROUGH.md](docs/WALKTHROUGH.md) | Screenshots of the main flows |

## Setup

You need PHP 8.3 or newer (extensions `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml`, `zip`; the default tests also use `pdo_sqlite`), Composer 2 and MySQL 8.

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Create the database, then set `DB_USERNAME` and `DB_PASSWORD` in `.env`:

```sql
CREATE DATABASE lms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate --seed
php artisan serve             # http://localhost:8000
```

Optional: `php artisan schedule:work` closes classes that were left open.

**Demo times are relative to the moment of seeding.** The class that is live can be joined for a little under two hours after that, and the Jitsi class can be started for about one hour. To reset everything: `php artisan migrate:fresh --seed`.

### Environment variables

| Variable | Purpose |
|---|---|
| `DB_*` | Database connection |
| `LMS_DEFAULT_TIMEZONE` | Display time zone before sign-in and for new users. Storage is always UTC |
| `LMS_SHOW_DEMO_ACCOUNTS` | Shows the demo accounts on the login page. Off by default |
| `LMS_MAX_UPLOAD_KB` | Upload limit for lesson files. PHP's `upload_max_filesize` must allow it too |
| `LIVE_PROVIDER` | Default provider: `mock` or `jitsi` |
| `LIVE_MOCK_ENABLED` | Turns the mock provider on. Off by default; never use it in production |
| `LIVE_MOCK_WEBHOOK_SECRET` | Signs the mock webhooks |
| `JITSI_DOMAIN`, `JITSI_APP_ID`, `JITSI_APP_SECRET` | Jitsi server; id and secret only for a self-hosted server with tokens |

## Test accounts

Password for all: `Password123`. All people are fictional.

| Email | Role | Use it to see |
|---|---|---|
| `admin@lms.test` | Administrator | Everything |
| `riya@lms.test` | Instructor | Lead of WEB-101: all batches |
| `arjun@lms.test` | Instructor | One batch of WEB-101; lead of DB-201 |
| `ananya@lms.test` | Student | WEB-101 at 50%, not enrolled in DB-201 |
| `meera@lms.test` | Student | Moved from Morning to Evening |
| `rahul@lms.test` | Student | Late join and rejoin in the attendance |
| `sourav@lms.test` | Student | Only DB-201 |
| `kabir@lms.test` | Student | Paused enrolment |

## Demonstrate each workflow

The ids are those of a fresh seed.

1. **Course setup.** As `admin`: Courses → New course → status Active, instructor Riya → add a module → add a lesson → Publish. Add a batch.
2. **Enrolment.** On the course page choose Enrol student. The same student cannot be enrolled again.
3. **Scenario 1, wrong course.** As `ananya`, open `/courses/2`, `/lessons/13` and `/live-classes/2`: 404 each time.
4. **Scenario 5, progress.** As `ananya`, open WEB-101: 50% (5 of 10). As `riya`, the same course shows 12 lessons, 2 of them unpublished. Publish one and Ananya's value becomes 45%.
5. **Live class with attendance.** As `riya`, open "Eloquent relationships" (live). In a second browser as `ananya`, choose Join class → Connect. Riya's list updates within 15 seconds.
6. **Scenario 4, rejoin.** In the room choose Disconnect, then Connect again: still one row, two joins. A finished example is Rahul in "Routing deep dive": 37 minutes, late, two joins.
7. **Scenario 3, cancellation.** Keep "Doubt-clearing session" open as `ananya`. As `riya`, cancel it with a reason. After a reload Ananya sees the reason and no join button. The class is under "Past and cancelled".
8. **Scenario 2, transfer.** As `admin`: Enrolments → Meera → history of the move. As `meera`: My progress still shows the class of the Morning batch, and Live classes shows the Evening class.
9. **Other provider.** As `arjun`, start "Transactions clinic (Jitsi)" and open the room. Attendance stays unverified.

## Tests

```bash
php artisan test                          # in-memory SQLite, no setup
vendor/bin/phpunit -c phpunit.mysql.xml   # MySQL; needs: CREATE DATABASE lms_test;
```

68 tests cover access by role and URL, duplicate enrolment, capacity, transfer, progress, the class lifecycle, webhook signatures and redelivery, attendance duration, time zones, and every page for every role on the demo data.

## AI tools and declaration

**Declaration.** I confirm that the submitted work is my own implementation and that all AI tools and material assistance used have been disclosed below. I can explain and defend the submitted design and code.

Paromita Dutta, 23 December 2026

| Tool | Used for | Extent |
|---|---|---|
| Claude (Anthropic) | Requirements analysis, architecture, database design, backend, UI, tests, debugging, documentation | Wrote the first version of nearly all code and documents |

**Code that I personally reviewed after AI generation**

1. `app/Services/AttendanceCalculator.php`: I checked the duration logic by hand and added a test case, suggested by Claude, for a student who connects three times (10 + 20 + 20 = 50 minutes). Attendance must not count the gaps.
2. `enrolments` migration: I removed the unique index on `(student_id, course_id, active_flag)` temporarily and saw the duplicate-enrolment test fail, then restored it. This confirmed that the database blocks duplicates, not only the service.
3. `config/lms.php`: I changed the attendance threshold from 60% to 75% temporarily and saw a student with 40 of 60 minutes no longer count as present. I restored 60%.