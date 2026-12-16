<p align="center">
  <img src="public/images/logo.svg" alt="ClientNest - All your clients, one place" width="340">
</p>

# ClientNest

All your clients, one place. A mini CRM built with Laravel as a portfolio project.

## Overview
ClientNest helps a small sales team collect leads, work them through a pipeline and remember to follow up.
Each company has its own private data. Admins see everything in their company; sales users see only the leads
assigned to them.

Authentication is written by hand (no Breeze, Jetstream or Fortify), using Form Requests, middleware,
policies and service classes.

## Screenshots
All data shown is generated sample data.

| Dashboard | Pipeline |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Pipeline](docs/screenshots/pipeline.png) |

| Leads | Lead detail |
|---|---|
| ![Leads list](docs/screenshots/leads.png) | ![Lead detail](docs/screenshots/lead.png) |

![Sign in](docs/screenshots/login.png)

## Features
- **Accounts:** signup, email verification, password reset, two-factor authentication with recovery codes,
  profile and avatar, login history, sign out of other devices.
- **Team:** admin and sales roles, email invitations, deactivating users.
- **Leads:** create, edit, search, filter, assign, soft delete.
- **Pipeline:** drag-and-drop board.
- **History:** notes, follow-ups, activity timeline, daily follow-up reminder emails.
- **Lead sources:** manual entry, public quote form, CSV import with preview, signed webhook. Duplicates are skipped.
- **Customers:** convert a won lead into a customer in one step (customer, primary contact and first deal are
  created together; a lead can be converted only once). Contacts, deals with renewal dates, payments
  (paid, pending, overdue), lifetime value, a joined timeline, notes, follow-ups and CSV export.
- **Calling, WhatsApp and video meetings, all free:** `tel:` links, `wa.me` links with message templates
  (`{name}`, `{company}`, `{user}`) and Jitsi Meet rooms with `.ics` calendar files, email invitations and
  reminders. Every call, message and meeting is logged. No paid provider, API key or account is needed.
- **Dashboard:** lead and customer numbers (customers, revenue this month, pending payments, calls today,
  upcoming meetings), charts (lead sources, pipeline, lead-to-customer conversion, call outcomes, calls per
  user for admins) and overdue and due-today follow-ups.
- **Export and API:** CSV export and a token-based REST API.

## Tech stack
- Laravel 13, PHP 8.3+
- MySQL
- Blade, Tailwind CSS 4, Alpine.js (CSP build), vanilla JavaScript, Vite
- Chart.js, SortableJS
- Laravel Sanctum, database queue, task scheduler
- PHPUnit

## Database
Main tables and columns only. Framework tables (sessions, cache, jobs) are left out.

```mermaid
erDiagram
    COMPANIES ||--o{ USERS : has
    COMPANIES ||--o{ LEADS : owns
    COMPANIES ||--o{ INVITATIONS : sends
    COMPANIES ||--o{ LEAD_IMPORTS : runs
    COMPANIES ||--o{ WEBHOOK_EVENTS : receives
    COMPANIES ||--o{ CUSTOMERS : owns
    COMPANIES ||--o{ WHATSAPP_TEMPLATES : has
    USERS ||--o{ CUSTOMERS : owns
    USERS ||--o{ CALL_LOGS : makes
    USERS ||--o{ MEETINGS : hosts
    LEADS |o--o| CUSTOMERS : "converted into"
    CUSTOMERS ||--o{ CUSTOMER_CONTACTS : has
    CUSTOMERS ||--o{ DEALS : has
    DEALS ||--o{ PAYMENTS : "paid by"
    LEADS ||--o{ CALL_LOGS : "polymorphic"
    CUSTOMERS ||--o{ CALL_LOGS : "polymorphic"
    LEADS ||--o{ MEETINGS : "polymorphic"
    CUSTOMERS ||--o{ MEETINGS : "polymorphic"
    USERS ||--o{ LEADS : "is assigned"
    USERS ||--o{ LOGIN_HISTORIES : records
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : holds
    LEADS ||--o{ NOTES : has
    LEADS ||--o{ FOLLOW_UPS : has
    LEADS ||--o{ ACTIVITY_LOGS : has
    LEADS |o--o{ WEBHOOK_EVENTS : "created by"

    COMPANIES {
        bigint id PK
        string name
        string public_key UK
        text webhook_secret "encrypted"
    }
    USERS {
        bigint id PK
        bigint company_id FK
        string name
        string email UK
        string password "hashed"
        string role "admin or sales"
        text two_factor_secret
        datetime deactivated_at
    }
    LEADS {
        bigint id PK
        bigint company_id FK
        bigint assigned_to FK
        string name
        string email
        string phone
        string source
        string status
        decimal value
        datetime deleted_at
    }
    NOTES {
        bigint id PK
        bigint lead_id FK
        bigint user_id FK
        text body
    }
    FOLLOW_UPS {
        bigint id PK
        bigint lead_id FK
        bigint user_id FK
        string title
        datetime due_at
        datetime completed_at
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint lead_id FK
        bigint user_id FK
        string type
        json properties
    }
    INVITATIONS {
        bigint id PK
        bigint company_id FK
        string email
        string token_hash UK
        datetime expires_at
    }
    LEAD_IMPORTS {
        bigint id PK
        bigint company_id FK
        string status
        int imported_count
        int skipped_count
    }
    WEBHOOK_EVENTS {
        bigint id PK
        bigint company_id FK
        bigint lead_id FK
        string idempotency_key
    }
    LOGIN_HISTORIES {
        bigint id PK
        bigint user_id FK
        string ip_address
        boolean successful
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        bigint tokenable_id
        string token UK
    }
    CUSTOMERS {
        bigint id PK
        bigint company_id FK
        bigint lead_id FK "unique"
        bigint owner_id FK
        string name
        string email
        string phone
        string status
        decimal lifetime_value
        datetime deleted_at
    }
    CUSTOMER_CONTACTS {
        bigint id PK
        bigint customer_id FK
        string name
        string phone
        boolean is_primary
    }
    DEALS {
        bigint id PK
        bigint customer_id FK
        string title
        decimal amount
        string status "open, won or lost"
        date renewal_date
    }
    PAYMENTS {
        bigint id PK
        bigint deal_id FK
        decimal amount
        date due_date
        date paid_on
        string status "paid, pending or overdue"
    }
    CALL_LOGS {
        bigint id PK
        bigint company_id FK
        bigint user_id FK
        string callable_type "lead or customer"
        bigint callable_id
        string channel "phone, whatsapp or video"
        string outcome
        datetime started_at
    }
    MEETINGS {
        bigint id PK
        bigint company_id FK
        bigint user_id FK
        string meetable_type "lead or customer"
        bigint meetable_id
        datetime scheduled_at
        string meeting_link UK
        string status
    }
    WHATSAPP_TEMPLATES {
        bigint id PK
        bigint company_id FK
        string name
        text body
    }
```

`notes`, `follow_ups` and `activity_logs` also attach to customers (polymorphic). Every table above carries a
`company_id`, or reaches one through its parent, so each query is scoped to one company.

## Security features
- Strong password rules with a breached-password check.
- Rate limiting, account lockout and generic login errors.
- Two-factor authentication; new-device and password-change emails.
- Reset and invitation tokens stored hashed, single use and expiring.
- Company isolation and role rules enforced by policies; hidden records return 404.
- CSRF protection, Content-Security-Policy and other security headers.
- Protection against mass assignment, CSV formula injection and email content injection.
- Uploaded avatars are redrawn and stored privately.
- Webhook requests signed with HMAC-SHA256 and processed only once.
- Honeypot on public forms, encrypted sessions, audit log.

How each was checked, and the accepted risks, are in the [security checklist](docs/SECURITY_CHECKLIST.md).

## Setup
Needs PHP 8.3+ (with the `gd` and `pdo_mysql` extensions), Composer, Node.js and MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# create an empty MySQL database named "clientnest", then:
php artisan migrate --seed
npm run dev             # terminal 1
php artisan serve       # terminal 2
php artisan queue:work  # terminal 3: password reset emails and CSV imports
php artisan schedule:work  # terminal 4: follow-up reminders (08:00)
```

Open http://localhost:8000. With `MAIL_MAILER=log`, emails (including verification links) are written to
`storage/logs/laravel.log`.

## Demo credentials
Created by `php artisan db:seed`, with 100 sample leads, notes and follow-ups, plus 30 customers (12 converted
from won leads) with contacts, deals, paid, pending and overdue payments, call logs, WhatsApp templates and
past and upcoming meetings (never in production):

| Email | Password |
|-------|----------|
| demo@clientnest.test (admin) | Demo@1234 |
| sales1@clientnest.test to sales3@clientnest.test (sales) | Demo@1234 |

## Calling from a laptop
The **Call** button is a plain `tel:` link. A laptop cannot place a phone call itself, but it can hand the
number to your own phone, which dials it with your own SIM. No provider or key is involved.

- **Windows: Phone Link.** Pair your phone with the Phone Link app that comes with Windows 10 and 11 (on
  Android, install "Link to Windows" on the phone). When the browser asks how to open `tel:` links, choose
  Phone Link; you can also set it under Settings, Apps, Default apps. Clicking Call then opens the dialler in
  Phone Link and rings through your phone.
- **Linux (KDE): KDE Connect.** Install KDE Connect on the laptop and the KDE Connect app on your phone, pair
  them and turn on the Telephony plugin. Make KDE Connect the handler for `tel:` links; clicking Call then
  sends the number to your phone to dial.
- **Nothing set up?** Copy the number from the Call dialog and dial it on your phone. Either way, log the
  outcome in the dialog afterwards so the history and the dashboard stay accurate.

WhatsApp opens `wa.me` (WhatsApp Web or the desktop app), and video meetings open a free Jitsi Meet room in the
browser.

## Tests
```bash
php artisan test   # uses an in-memory SQLite database, so your data is not touched
php artisan test --configuration=phpunit.pgsql.xml   # same suite on PostgreSQL (see "Deployment (free)")
```
The feature tests cover lead conversion (success, a second conversion blocked, a lead that is not won blocked),
customer authorization and company isolation, lifetime value following payments, call log creation and
authorization, WhatsApp placeholder replacement, unique meeting links, the dashboard numbers and the seed data.

## API docs
Import the [Postman collection](docs/ClientNest.postman_collection.json), set the `email` and `password`
collection variables and run **Login**. Base path: `/api/v1`. Send `Accept: application/json` and
`Authorization: Bearer <token>`.

## Deployment (free)
Everything below costs nothing: a **Render** free web service (Docker) and a free **Neon PostgreSQL** database.
Local development keeps using MySQL; production uses PostgreSQL (the code runs on both).

### What you get, and the limits of the free tier
- **Cold start:** Render's free service sleeps after 15 minutes without traffic and takes about 30-60 seconds to
  wake up. The cron pinger in step 3 (every minute) keeps it awake; Render's free plan allows about 750 running
  hours a month, which is enough for one always-awake service.
- **No persistent disk:** files written to the server disappear on every deploy and restart. So photo uploads are
  **turned off in demo mode** (`AVATAR_UPLOADS=false`), CSV imports are processed immediately and deleted, and
  logs go to the Render log viewer (`LOG_CHANNEL=stderr`).
- **No background worker or cron daemon:** the queue runs inline (`QUEUE_CONNECTION=sync`) and the scheduler is
  triggered by an external pinger calling `/cron/run`.
- **Free database limits:** Neon's free plan has a small storage quota and suspends the compute after about 5 minutes
  without queries; the first query after that takes a moment to wake it. Fine for a demo; check Neon's current
  limits before storing real customer data.
- Mail: there is no mail catcher; use `MAIL_MAILER=log` to read emails in the logs, or Gmail SMTP (below).

### 1. Neon PostgreSQL
1. Sign up at [neon.tech](https://neon.tech) and create a project. Pick the AWS **Asia Pacific (Singapore)** region
   so it sits next to the Render service.
2. Open **Connect** and copy two strings: the *pooled* one (host contains `-pooler`; this is `DB_URL`) and the *direct*
   one (connection pooling off; this is `DB_URL_UNPOOLED`). They look like
   `postgresql://USER:PASSWORD@ep-xxxx(-pooler).ap-southeast-1.aws.neon.tech/neondb?sslmode=require`.
3. Keep `sslmode=require`: Neon only accepts encrypted connections. This string is your `DB_URL`.
   The app detects the pooled host and switches PDO to emulated prepares (`DB_EMULATE_PREPARES`), which Neon's
   PgBouncer pooler needs for transactions to work.

### 2. Render, from GitHub
1. Push the repository to GitHub. Generate an app key locally and keep it for step 3:
   `php artisan key:generate --show`
2. In Render choose **New > Blueprint** and select the repository. Render reads [render.yaml](../render.yaml)
   (at the repository root): a Docker web service on the free plan in Singapore, built from
   [leadflow/Dockerfile](Dockerfile) with `leadflow/` as the Docker context, health check `/healthz`. The
   database is **not** created by the Blueprint; you bring your own Neon database.
   No Blueprint? Create a **Web Service**, runtime **Docker**, Dockerfile path `./leadflow/Dockerfile`, Docker
   context `./leadflow`, instance type **Free**, health check path `/healthz`, and add the variables below.
3. Render asks for the variables marked `sync: false` (`APP_KEY`, `APP_URL`, `DB_URL`; table below), then deploys.
   On every start the container runs `php artisan migrate --force` (never `migrate:fresh`), caches config, routes
   and views, and starts nginx on Render's `PORT`.
4. Set `APP_URL` to the `https://<name>.onrender.com` address Render shows, redeploy if you set it after the first
   deploy, and open it. With `DEMO_MODE=true` the first start seeds demo data into an empty database.

### Environment variables
| Variable | Value | Notes |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | |
| `APP_KEY` | `base64:...` | from `php artisan key:generate --show`; **secret** |
| `APP_URL` | `https://your-service.onrender.com` | no trailing slash; other host names are rejected |
| `APP_TIMEZONE` | `Asia/Kolkata` | scheduled reminders use this time zone |
| `FORCE_HTTPS` | `true` | links and assets use https (defaults to on in production) |
| `TRUSTED_PROXIES` | `*` | Render's proxy supplies the real IP and scheme |
| `SESSION_SECURE_COOKIE` | `true` | |
| `DB_CONNECTION` | `pgsql` | |
| `DB_URL` | Neon **pooled** connection string | host contains `-pooler`, ends `?sslmode=require`; **secret** |
| `DB_URL_UNPOOLED` | Neon **direct** connection string | used only for `migrate` on start; **secret** |
| `DB_SSLMODE` | `require` | belt and braces if the URI has no `sslmode` |
| `SESSION_DRIVER` / `CACHE_STORE` | `database` | |
| `QUEUE_CONNECTION` | `sync` | no worker on the free plan |
| `LOG_CHANNEL` | `stderr` | read logs in the Render dashboard |
| `MAIL_MAILER` | `log` or `smtp` | see below |
| `CRON_TOKEN` | long random string | Render can generate it; **secret** |
| `DEMO_MODE` | `true` / `false` | banner, demo login, daily reset, locked demo account |
| `AVATAR_UPLOADS` | `false` | defaults to off in demo mode |

**Gmail SMTP:** turn on 2-step verification, create an *App password* at
[myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords), then set
`MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME=you@gmail.com`,
`MAIL_PASSWORD=<app password>`, `MAIL_FROM_ADDRESS=you@gmail.com`. (For port 465 also set `MAIL_SCHEME=smtps`.)
Gmail allows roughly 500 messages a day.

### 3. Scheduler with cron-job.org
Reminders (follow-ups, meetings, overdue payments, renewals) and the daily demo reset are Laravel scheduled tasks.
There is no cron on the free plan, so an outside service calls the app every minute:
1. Find your `CRON_TOKEN` in Render > Environment.
2. At [cron-job.org](https://cron-job.org) create a job: URL `https://your-service.onrender.com/cron/run?token=YOUR_TOKEN`,
   schedule **every 1 minute**, method GET. (Every minute matters: Laravel only runs a task if it is called in
   the minute the task is due.)
3. Test it: the job's history should show HTTP 200 and `{"status":"ok", ...}`. A wrong token gives 403; with no
   `CRON_TOKEN` set the endpoint returns 404.

Treat the token like a password: it is sent in the URL, so it can appear in logs. Rotate it in Render if it leaks.

### Demo mode
With `DEMO_MODE=true`:
- a banner reads "Demo - data resets daily" and the login page shows the demo email and password;
- the demo account (`demo@clientnest.test`) cannot change its email, password or two-factor settings;
- photo uploads are disabled;
- `php artisan demo:reset` wipes the database, migrates and re-seeds the demo data. It is scheduled daily at 03:00
  (`APP_TIMEZONE`) through the cron ping, and refuses to run when `DEMO_MODE` is off. `--if-empty` only seeds an
  empty database (used on container start) and never deletes anything.

Never turn on demo mode for a site with real data.

### Try the Docker image locally
```bash
docker build -t clientnest .

# a throwaway PostgreSQL
docker run -d --name cn-pg -e POSTGRES_PASSWORD=pg -e POSTGRES_DB=clientnest -p 5432:5432 postgres:16-alpine

docker run --rm -p 8080:8080 --add-host=host.docker.internal:host-gateway \
  -e PORT=8080 -e APP_ENV=production -e APP_DEBUG=false -e APP_URL=http://localhost:8080 \
  -e APP_KEY=$(php artisan key:generate --show) \
  -e FORCE_HTTPS=false -e SESSION_SECURE_COOKIE=false \
  -e DB_CONNECTION=pgsql -e DB_HOST=host.docker.internal -e DB_PORT=5432 \
  -e DB_DATABASE=clientnest -e DB_USERNAME=postgres -e DB_PASSWORD=pg \
  -e SESSION_DRIVER=database -e CACHE_STORE=database -e QUEUE_CONNECTION=sync \
  -e LOG_CHANNEL=stderr -e MAIL_MAILER=log \
  -e DEMO_MODE=true -e CRON_TOKEN=local-token \
  clientnest
```
Then open <http://localhost:8080> (health check: `/healthz`, scheduler: `/cron/run?token=local-token`).
Clean up with `docker rm -f cn-pg`.

### PostgreSQL notes
- Search (`LIKE`) uses `whereLike`, which becomes `ILIKE` on PostgreSQL, so it is case-insensitive on both databases.
- Run the whole test suite against PostgreSQL with `php artisan test --configuration=phpunit.pgsql.xml` (needs
  the `pdo_pgsql` PHP extension and an empty database `clientnest_test`; override with `DB_HOST`, `DB_PORT`,
  `DB_USERNAME`, `DB_PASSWORD`). **That database is wiped by the tests.**

## Deployment (Railway)
Railway is used because it offers MySQL. (For a fully free setup on PostgreSQL see "Deployment (free)" above.)

One service runs the website, queue worker and scheduler ([railway/start.sh](railway/start.sh)), because
uploaded files live on local disk and the website and worker both need them. A Railway volume belongs to one
service. To scale beyond one service, move uploads to S3-compatible storage first.

### 1. Create the services
1. Push the repository to GitHub.
2. In Railway, create a project from the repository.
3. In the app service settings, set **Root Directory** to `leadflow`.
4. Add a **MySQL** database to the project.
5. Add a **Volume** to the app service, mounted at `/app/storage/app/private`.
6. Set the **Custom Start Command** to `sh railway/start.sh`.
7. Generate a public domain under **Networking**.

### 2. Environment variables
Create a key locally with `php artisan key:generate --show` and keep it unchanged afterwards: changing it
makes encrypted data (2FA secrets, webhook secrets) unreadable.

```env
APP_NAME=ClientNest
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://your-app.up.railway.app
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

TRUSTED_PROXIES=*
LOG_CHANNEL=stderr
LOG_LEVEL=warning
AUDIT_LOG_DRIVER=stderr

RAILPACK_PHP_EXTENSIONS=gd,pdo_mysql
```

Set `APP_TIMEZONE` before adding real data. Also set the mail variables below.

### 3. Email
Signup needs email, so configure this before testing. Railway
[allows outbound SMTP only on the Pro plan and above](https://docs.railway.com/networking/outbound-networking).

- **Pro:** set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`.
- **Other plans:** use an email service with an HTTPS API. For Resend, run `composer require resend/resend-php`,
  commit the change, then set `MAIL_MAILER=resend` and `RESEND_API_KEY`.

Both need `MAIL_FROM_ADDRESS` on a domain your provider has verified, and `MAIL_FROM_NAME`.

Some notification emails are sent while the page request waits, so a slow mail server slows those pages.

### 4. Migrations, queue worker and scheduler
- **Migrations** run on every start (Railpack's Laravel start script). Back up the database before deploying a
  migration that changes or removes data.
- **Queue worker** and **scheduler** are started by `railway/start.sh` and restarted if they stop. No cron service
  is needed.

### 5. Check after deploying
- `/up` loads.
- Register an account and receive the verification email.
- **Security** page: login history shows your own IP address, not an internal one.
- Upload an avatar, redeploy, and confirm it is still there.
- Import the sample CSV and confirm it completes (queue worker).
- `railway ssh`, then `php artisan schedule:list` shows the reminder task.
- Browser developer tools: session cookie is `Secure`, and `Strict-Transport-Security` is sent.

### Notes and troubleshooting
- Do not set a Railway healthcheck path: the app rejects host names other than the one in `APP_URL`.
- "Permission denied" when uploading: set `RAILWAY_RUN_UID=0`.
- Redeploying a service with a volume causes a short downtime.
- The demo seeder refuses to run in production, because its password is public. A hosted copy starts empty.

Railway references: [Laravel guide](https://railway.com/guides/laravel),
[PHP builds](https://railpack.com/languages/php), [volumes](https://docs.railway.com/volumes/reference).
