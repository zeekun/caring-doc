# Caring Doc — Women's Health

A complete, responsive **PHP + MySQL website** for *Caring Doc*, a private women's health clinic in Jumeirah, Dubai — built to run on ordinary **shared hosting such as Namecheap/cPanel**.

- **Front end:** semantic HTML5, modern CSS and jQuery 3.7.1 (no front-end framework or build step).
- **Back end:** plain **PHP 8** + **MySQL/MariaDB** via PDO, server-rendered PHP templates where SEO matters, and a jQuery admin panel.
- **No npm, no Node.js, no Composer, no long-running process.** Everything is uploaded by FTP/File Manager, configured in one `config.php`, and created automatically on first load.
- **Bundled third-party PHP libraries:** PHPMailer 6.9.3 (SMTP) and Parsedown 1.7.4 (safe Markdown), both committed under `lib/` with their licences.

The information architecture, tone and service range were inspired by [healingpath.care](https://healingpath.care/). The Caring Doc name, logo, visual identity and copy are original.

![Caring Doc logo](assets/img/logo.png)

---

## 1. Scope of this phase

### Delivered

| Suggested next-phase item | What was built |
| --- | --- |
| Booking backend with real availability, automated confirmation, secure storage | Availability engine based on each doctor's weekly hours, time off, lead time and existing appointments, stored in MySQL. Transactional, row-locked inserts prevent double booking. Confirmed instantly with a reference, `.ics` calendar invite and confirmation email. |
| Contact/booking delivery to inbox or practice-management system, spam protection | Notification outbox with retries; SMTP delivery via PHPMailer to the patient + clinic inbox; optional signed webhook. Layered spam protection: honeypot, signed time-trap tokens, IP + email rate limits, link-spam checks, optional Cloudflare Turnstile. |
| Individual service detail pages + health journal/CMS | Server-rendered `/services/{slug}` pages from the database and a Markdown Health Journal (`/journal`, `/journal/{slug}`) with admin editor, preview, draft/publish and sanitisation. |
| Team credentials and verified patient stories | Doctors, credentials, languages, services, hours and time off are managed in the admin. Patient stories are **hidden by default** and only published when verified with a written-consent reference. |
| Legal/clinical review, cookie/analytics consent, SEO, sitemap, deployment | Consent banner + first-party analytics (nothing tracked before opt-in; GPC/DNT respected), canonical/OG/Twitter tags, JSON-LD (`MedicalClinic`, `FAQPage`, `Service`, `MedicalWebPage`, `Article`, `CollectionPage`, `BreadcrumbList`), dynamic `sitemap.xml`/`robots.txt`, cPanel-ready files and `.htaccess`. Legal/clinical sign-off itself remains a human action (see section 12). |
| Arabic language toggle / RTL | **Not included** (intentionally out of scope). |
| Real clinic photography | **Not included** (intentionally out of scope). Existing licensed stock photography is retained. |

### Not included

- Arabic/RTL, real clinic photography, media upload UI (put files in `assets/img/` and reference their path in the admin), payments, insurance verification, actual legal/clinical sign-off.

---

## 2. Deploying on Namecheap / cPanel shared hosting

**Hosting requirements:** PHP **8.1+** (8.2/8.3 recommended), MySQL or MariaDB, Apache or LiteSpeed with `mod_rewrite` (`.htaccess` support), PHP extensions `pdo_mysql`, `openssl`, `curl`, `mbstring` (all standard on cPanel). No SSH, Composer or Node is required.

### Step 1 — Create the MySQL database

1. In cPanel open **MySQL® Databases**.
2. Create a database (e.g. `cpuser_caringdoc`) and a user with a strong password; add the user to the database with **All Privileges**.
3. Note the full database name, username and password (cPanel prefixes them with your account name).

### Step 2 — Upload the files

Upload the contents of this project into `public_html` (or a subfolder / addon domain's document root) using **File Manager** (zip → upload → extract) or FTP.

The web root must contain:

```text
public_html/
├── index.php
├── .htaccess
├── config.php               ← you create this from config.example.php
├── admin/                   ← /admin/ SPA
├── assets/                  ← CSS, JS, fonts, images, jQuery
├── app/                     ← PHP application code (blocked from web by .htaccess)
├── views/                   ← PHP page templates (blocked)
├── templates/               ← static HTML shells with server-rendered regions (blocked)
├── lib/                     ← bundled PHPMailer + Parsedown (blocked)
├── cron/outbox.php          ← queue worker for cPanel cron
├── database/schema.mysql.sql ← optional manual schema reference
└── tools/create-admin.php   ← optional CLI admin tool
```

Do **not** upload local-only files such as `.env`, `data/` or `router.php` (they are ignored/blocked anyway).

> `.htaccess` blocks direct web access to `app/`, `views/`, `templates/`, `lib/`, `database/`, `tools/`, `data/`, dotfiles and `config.php`. `assets/`, `admin/` and `cron/outbox.php` remain web-accessible.

### Step 3 — Create `config.php`

In cPanel File Manager, copy `config.example.php` to `config.php` and edit it:

- **`db`** — MySQL host (usually `localhost`), database name, user, password.
- **`public_base_url`** — `https://yourdomain.com` (no trailing slash).
- **`clinic` / `clinic_inbox`** — first-run defaults for phone, WhatsApp, email, address and clinic inbox. After launch these are edited in **Admin → Clinic settings** (stored in MySQL), so no further code edits are needed.
- **`security`** — set `form_token_secret` and `cron_key` to separate long random strings, and set `admin_email` + a strong `admin_password` (12+ characters with letters and numbers).
- **`smtp`** — your mailbox/SMTP provider credentials (see section 5). You can leave `host` empty at first; emails simply queue.
- **`turnstile` / `webhook`** — optional (section 5).

Generate random secrets locally with PHP:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

or with any password manager/random generator (64 hex characters is ideal).

### Step 4 — First load (automatic installation)

Visit `https://yourdomain.com`. On the first request the app:

1. Creates all MySQL tables automatically (if they do not exist).
2. Seeds the 10 services, 4 sample doctors, schedules, 5 health-journal articles and 3 unverified sample stories.
3. Creates the first admin account from `admin_email` / `admin_password` if no admin exists.

Then sign in at **`https://yourdomain.com/admin/`**. That's it — no installer to delete.

> If your database user cannot create tables, import `database/schema.mysql.sql` in phpMyAdmin first, then load the site; seeding still happens automatically.
>
> After the admin exists you may blank `admin_password` in `config.php` if you prefer. To reset a password later, see section 13.

### Step 5 — SSL & HTTPS

Enable AutoSSL / Let's Encrypt in cPanel, set `public_base_url` to `https://…`, and optionally uncomment the “force HTTPS” rules near the top of `.htaccess`. Session cookies, HSTS and CSP upgrade automatically when `public_base_url` is https.

### Step 6 — Cron job (outbox retries)

Bookings/contact submissions attempt delivery immediately, and an admin can press **Process queue now**. For automatic retries (and to deliver items queued while SMTP was not configured), add a cPanel **Cron Job** every 5 minutes:

```bash
wget -q -O - "https://yourdomain.com/cron/outbox.php?key=YOUR_CRON_KEY"
```

Replace `YOUR_CRON_KEY` with the `security.cron_key` value from `config.php`. (A PHP CLI cron command also works if your host provides one, e.g. `/usr/local/bin/php /home/USERNAME/public_html/cron/outbox.php`.)

### Step 7 — Configure integrations & test

In the admin dashboard, configure SMTP, Turnstile and webhook as needed (section 5), click **Send test email**, and run a test booking/contact from the live site.

---

## 3. Local development (optional)

You only need **PHP 8.1+** (no Node, npm, Composer or MySQL installer required beyond a MySQL server you already use). One command starts everything:

```powershell
cd C:\Users\eokun\apps\caring-doc
.\dev.cmd                 # Windows (double-click also works)
# or: .\dev.ps1           # PowerShell
# or: ./dev.sh            # macOS / Linux / Git Bash
```

`dev.cmd` finds PHP automatically (XAMPP at `C:\xampp\php\php.exe`, then `PATH`, or set `PHP_BIN`), starts PHP's built-in server on port 8000 using `router.php` (which mirrors the Apache `.htaccess` rules) and prints the website/admin/health URLs. Pass another port if needed: `.\dev.cmd 8080`. It does **not** start MySQL — it simply connects to the MySQL server configured in `config.php`.

### Local MySQL setup (uses your existing MySQL server)

1. Create a database (e.g. `caring_doc`) with collation `utf8mb4_unicode_ci`.
2. Copy `config.example.php` → `config.php` and set at least:
   - `db` — `host` (usually `127.0.0.1` or `localhost`), `port` (e.g. `3306`), `name`, `user`, `pass`
   - `public_base_url` — `http://127.0.0.1:8000` (must match the dev URL/port)
   - `security.form_token_secret` — any 32+ character random string
   - `security.admin_email`, `security.admin_password` — your local admin login (12+ chars, letters + numbers)
   - `security.cron_key` — any random string
3. Run `.\dev.cmd`, open `http://127.0.0.1:8000`, then sign in at `http://127.0.0.1:8000/admin/`.

`config.php` takes precedence over environment variables on any key it defines, so once it exists edit its values for local use (keep production values in a separate copy when you deploy). The first request auto-creates all MySQL tables, seeds content and creates the admin.

### Quick preview without MySQL

If you want to skip MySQL entirely for a quick UI preview, rename/remove `config.php` and use `.env` (SQLite):

```bash
cp .env.example .env
# set ADMIN_PASSWORD and FORM_TOKEN_SECRET in .env
./dev.sh   # or .\dev.cmd
```

`.env.example` defaults to `DB_DRIVER=sqlite` (`data/caring-doc.sqlite`). Production/shared hosting uses `config.php` + MySQL.

The production path (`config.php` + MySQL + Apache `.htaccess`) is the supported shared-hosting configuration; local `.env`/SQLite support exists only for development and QA.

---

## 4. Admin panel (`/admin/`)

Sign in with your admin account:

| Section | What you can do |
| --- | --- |
| **Dashboard** | Today's schedule, upcoming confirmed bookings, unread messages, published articles, launch checklist, SMTP/webhook/Turnstile/analytics status, test email/webhook buttons, recent bookings and messages. |
| **Appointments** | Filter/search; view details + patient notes; mark completed/no-show; cancel (releases the slot instantly and emails patient + clinic, with optional webhook). |
| **Home page** | Manage the public home page section **layout and content**: **↑ Up / ↓ Down** repositions sections, **Remove** takes one off the page, the **Add a section** library adds built-in sections back (or duplicates them) or adds a custom **Text & button section**, and **Edit content** opens a grouped form for every section’s headings, paragraphs, buttons/links, list items, statistics and **pictures** (upload a JPG/PNG/WebP/GIF up to 5 MB with the **Upload image** button, or paste an existing path/URL; live preview + suggestions from existing site images). Rich-text fields support `*italic*` and `[link label](page.html)`; FAQs include editable question/answer pairs. **Reset to default** restores original copy/images and the nine default sections. Changes save and go live immediately; layout + content are stored in `meta.home_sections`, so no code editing or redeploy is needed. Service cards still come from Services, doctor names/photos from Doctors & availability, and published stories from Patient stories (each edit modal explains this). When **Show doctors** is off, the **Meet the team** section is skipped (row marked Hidden) and cannot be added until doctors are shown again. |
| **Clinic settings** | Edit the public phone number, WhatsApp number, public email, notification inbox, emergency number, street address/area/city/country, optional Google Maps link, opening hours (open/closed per weekday, with open/close times) and **Show doctors on the website** (on by default). Click **Save clinic details** and the public site updates immediately everywhere: header, footer, contact page, booking page, legal pages, map links, emails, `.ics` invites, page metadata and JSON-LD structured data. Stored in the `meta` table (`clinic_settings`), so no code editing and no re-deploy. These opening hours are informational; bookable times are controlled per doctor under **Doctors & availability**. **Doctor visibility off** hides the homepage team section, About page team + doctor signature, doctor profiles/names on service detail pages, the footer “Our doctors” link, doctor selection/names in booking and confirmations, public API doctor data, and doctor names in patient emails/`.ics`; patients book a service/time and the system auto-assigns an available doctor behind the scenes (or uses the clinic-level fallback if none is assigned). Admin doctor tools, appointments, staff notifications and webhooks still show the real assigned doctor. |
| **Doctors & availability** | Add/edit doctors (role, focus, credentials, languages, bio, photo path, services with in-clinic/telehealth modes, active/sample flags); edit weekly hours per weekday; add/remove time-off blocks. Changes affect live availability immediately. |
| **Services** | Create/edit/delete services (title, slug, category, icon, colour, duration, summary, description, inclusions, notes, featured/active, order, SEO fields). Featured → home page; active → public detail page and booking. **Every active service is bookable even if no doctor is assigned yet:** patients choose any available doctor or a specific doctor, or — when none is assigned for that service/visit type — book from clinic opening hours and the appointment is labelled “Clinic will assign a doctor” for staff. Services with appointments cannot be deleted, only deactivated. |
| **Health journal** | Write Markdown articles with preview, cover image path, author, category, excerpt, publish date, SEO fields; draft/publish/unpublish/delete. |
| **Patient stories** | Add/edit/delete testimonials. Only stories marked verified **with a written-consent reference** are published. Seeded stories are unverified and hidden. |
| **Messages** | Read, search, mark read/unread, archive/restore contact enquiries, reply via email link. |
| **Analytics** | Consent-based page views, unique sessions, booking starts/confirmations, contact submissions, daily chart and top pages for 7/30/90 days. |
| **Notifications** | Delivery queue with status, attempts, last error, per-item Retry and Process queue now. |

### Password reset without email

- **If you have cPanel Terminal/SSH:** `php tools/create-admin.php --email you@example.com --password "NewStrongPassw0rd!123" --name "Your Name"` (creates or updates that admin).
- **Using phpMyAdmin only:** delete your row in the `admins` table (and `admin_sessions`), set `admin_email` / `admin_password` in `config.php` to the new values, then load the site once — the admin is recreated automatically.

---

## 5. Email, webhook & spam protection

### Email (SMTP via PHPMailer)

Fill the `smtp` block in `config.php`:

| Key | Example | Notes |
| --- | --- | --- |
| `host` | `mail.yourdomain.com` or provider host | Empty = queue only, nothing is falsely marked sent. |
| `port` | `587` (TLS) / `465` (SSL) | Most cPanel mailboxes support both. |
| `secure` | `tls`, `ssl` or `none` | `tls` = STARTTLS, `ssl` = implicit TLS. |
| `user` / `pass` | full mailbox email + password | Leave user empty only for an unauthenticated local relay. |
| `from_email` / `from_name` | `no-reply@yourdomain.com` / `Caring Doc` | Use a domain you control with SPF/DKIM set up. |
| `reply_to` | clinic inbox | Default Reply-To for system emails. |

- On booking: **patient confirmation** (HTML + text + `.ics` invitation) and **clinic booking notice** (Reply-To = patient email) are queued and sent; an optional webhook fires too.
- On contact: **clinic message notice** and a **patient acknowledgement** are queued and sent.
- On cancellation: **patient cancellation email** + **clinic notice** (+ webhook).
- Failed deliveries retry up to `outbox.max_attempts` (default 5); after that they show as Failed and can be retried from **Notifications**. Pending items are retried by the cron worker (and whenever a new form triggers the queue).
- Configure **SPF, DKIM and DMARC** for your sending domain for reliable inbox delivery.

### Practice-management webhook (optional)

Set `webhook.url` and `webhook.secret`. The app POSTs JSON with:

- `X-CaringDoc-Event`: `appointment.created`, `appointment.cancelled` or `message.created`
- `X-CaringDoc-Signature`: `sha256=<hex HMAC-SHA256 of the raw body using webhook.secret>`

Example `appointment.created` payload:

```json
{
  "event": "appointment.created",
  "createdAt": "2026-12-26T10:00:00Z",
  "appointment": {
    "reference": "CD-7KQ2MX",
    "status": "confirmed",
    "date": "2026-12-29",
    "startTime": "09:00",
    "endTime": "09:45",
    "startsAtUtc": "2026-12-29T05:00:00Z",
    "mode": "in_clinic",
    "service": { "slug": "menopause-hormone-health", "title": "Menopause & Hormone Health", "durationMin": 45 },
    "doctor": { "slug": "emma-hartley", "name": "Dr. Emma Hartley" },
    "patient": { "name": "Layla Hassan", "email": "layla@example.com", "phone": "+971 50 123 4567", "contactMethod": "whatsapp", "notes": "…" }
  }
}
```

Webhook payloads include patient contact details — send only to an HTTPS endpoint you control and verify the signature before trusting the data.

### Spam protection (layered)

1. **Honeypot** hidden field on both forms — filled submissions get a fake success and are never stored.
2. **Signed time-trap token** (`/api/forms/token`, purpose-bound HMAC, default min 2.5s / max 2h).
3. **DB-backed IP rate limits** per 10 minutes (`rate_limits` table): forms 10, tokens 60, analytics 120, admin 900, login 10 (adjustable in `config.php`).
4. **Email throttles:** max 5 booking requests / 10 min and max 3 contact messages / 10 min per email address.
5. **Link-spam heuristic:** contact messages with more than 3 links are rejected.
6. **Cloudflare Turnstile (optional but recommended):** set `site_key` and `secret_key`; the frontend widget is rendered and verified server-side via cURL. Without keys the other layers stay active.
7. **Strict validation:** hand-written validators reject unknown fields, enforce lengths/formats, allow-list enums and positive integers; all output is escaped.
8. **Behind Cloudflare/proxy:** set `trust_proxy = true` so rate limits use the visitor IP, not the proxy IP.

---

## 6. Configuration reference (`config.php`)

| Group | Keys | Notes |
| --- | --- | --- |
| Database | `db.driver`, `host`, `port`, `name`, `user`, `pass`, `charset` | Always `mysql` in production. `sqlite` is only for local dev/tests. |
| Site | `public_base_url`, `trust_proxy`, `clinic.*`, `clinic_inbox` | `public_base_url` drives canonical URLs, sitemap, OG images, links in emails, cookie security. |
| Clinic | `clinic.name`, `phone`, `whatsapp`, `email`, `address_line1`, `area`, `city`, `country`, `maps_url`, `emergency_phone`, `clinic_inbox` | **First-run defaults only.** After launch, staff edit phone, WhatsApp, email, notification inbox, emergency number, address, Google Maps link and opening hours in **Admin → Clinic settings**. Saved settings live in the `meta` table and override these defaults everywhere (public pages, emails, `.ics`, JSON-LD, SEO copy). `clinic.name` is not user-editable. |
| SMTP | `smtp.*` | See section 5. |
| Webhook | `webhook.url`, `webhook.secret` | Optional. |
| Turnstile | `turnstile.site_key`, `secret_key` | Optional. |
| Security | `security.form_token_secret`, `session_ttl_hours`, `admin_email`, `admin_password`, `admin_name`, `cron_key`, optional `cookie_secure` | Omit `cookie_secure` to derive it from `public_base_url`. Weak/default form secret is refused on non-local domains. |
| Booking | `booking.lead_minutes`, `window_days`, `display_days`, `slot_step_minutes` | Defaults 120 / 30 / 14 / 15. |
| Forms | `forms.min_seconds`, `token_max_seconds` | Defaults 2.5s / 7200s. |
| Rate limits | `rate_limits.*` | `enabled`, `window_seconds`, per-action maxima. |
| Outbox | `outbox.max_attempts`, `webhook_timeout_seconds` | Defaults 5 / 10. |
| Analytics | `analytics.enabled` | Default true. |

Environment variables (`DB_*`, `SMTP_*`, etc.) override the defaults and are what `.env` uses for local dev; values in `config.php` are merged on top. Never commit `config.php` or `.env`.

---

## 7. Booking & availability engine

- **Rules:** each doctor has recurring weekly windows (one window per weekday, Dubai local time GMT+4, no DST) plus optional full-day time-off blocks. Confirmed/completed appointments block overlapping time for that doctor.
- **Slots:** slot length = service `duration_min`; start times step through each window by `slot_step_minutes` (default 15). Slots that overlap existing appointments, fall in time off, or are earlier than `lead_minutes` from now are omitted. Sundays have no seeded hours.
- **Window:** booking from today up to `window_days`; the booking page requests `display_days` at a time, capped server-side at 31.
- **Modes:** `in_clinic` and `telehealth` per doctor-service assignment. If the selected service is only available in the other mode, the booking UI switches automatically and explains why. Services with no doctor assigned yet support both modes through the clinic fallback.
- **With or without a doctor:** all active services appear in booking. Patients can choose a specific eligible doctor, or choose “Any available doctor (no preference)”, which merges openings across eligible doctors by start time and assigns the first available doctor (by sort order). If no active doctor is assigned to the service/mode, the service still shows real times from **Clinic settings → Opening hours** and books as “Clinic will assign a doctor”; the hidden system placeholder never appears in doctor lists or availability management. The public API also accepts `doctor=clinic` / `doctorId: 0` to book without a doctor for any service, and unassigned bookings share one clinic-level diary so the same slot cannot be double-booked. The clinic-level transaction locks the seeded meta row for update in MySQL.
- **Atomic confirmation:** the server re-validates everything, then (MySQL) starts a transaction and locks the doctor row (`SELECT … FOR UPDATE`), re-checks overlaps, inserts the appointment, and commits. Two simultaneous requests for the same slot yield one `201` and one `409 SLOT_UNAVAILABLE` — verified in tests.
- **Instant confirmation:** confirmed appointments receive a reference like `CD-7KQ2MX`; the patient gets an email with `.ics`; the clinic gets a notice; optional webhook. If patient email delivery fails, the appointment stays confirmed and the email stays queued for retry.
- **Cancellation:** cancelling a confirmed appointment frees the slot immediately and queues cancellation emails/webhook.
- **Public endpoints:** `GET /api/availability`, `GET /api/doctors`, `GET /api/services`, `POST /api/bookings`, `POST /api/contact`, `POST /api/forms/token`, `POST /api/analytics/events`, `GET /api/health`; admin endpoints live under `/api/admin/*`.

---

## 8. Content & SEO

- **Static shells with server-rendered regions:** `index.html`, `services.html`, `about.html`, `contact.html`, `booking.html`, `faq.html`, etc. live in `templates/` and are rendered by PHP. Marked regions (`<!-- @featured-services:start -->`, `@all-services`, `@team-featured`, `@team-all`, `@stories`, `@service-count`, `@service-total`, `@footer-services`, `@booking-services`, `@site-header`, `@site-footer`, `@site-wa`, `@contact-address`, `@contact-hours`, `@clinic-json-ld`, `@home-sections`) are filled on every request. Header and footer now come from the shared partials in `views/partials/`, and contact details/hours come from **Admin → Clinic settings**.
- **Doctor visibility setting:** `clinic.show_doctors` (Clinic settings → Website display; stored as `showDoctors` in `clinic_settings`, default true) controls whether individual doctors are public. When off: `cd_render_home_sections` skips `team` and the home “difference” signature is hidden; About page `@about-team`/`@about-signature` regions are removed; service detail pages set `$doctors = []` after computing visit modes and show generic clinic-team copy; the footer hides “Our doctors”; `/api/doctors` and `/api/services/{slug}` return no names and only mode-availability metadata; `/api/availability` returns slots with `doctorId: 0` and generic names (`doctorsHidden: true`), rejects named-doctor selection; booking hides/removes doctor fields, slot names, review/summary rows and confirmation doctor text, sends `doctorId: 0` + `autoAssign: true`, and `api_create_booking` auto-assigns an available eligible doctor under a doctor-row lock (falling back to clinic assignment if none is eligible); patient emails/ICS say “Assigned by clinic” while clinic notifications/webhooks/admin keep the real doctor. The hidden `clinic-assignment` placeholder still powers no-doctor service fallback. Meta tag `clinic-doctors-visible` drives booking.js.
- **Homepage layout & content CMS:** `templates/index.html` is a shell whose `<main>` receives `@home-sections` from `app/home.php`. The nine built-in section partials live in `views/home/` (`hero`, `trust`, `services`, `difference`, `promise`, `team`, `stories`, `faq`, `cta`) and a `custom` renderer builds admin-authored sections (optional two-column image). Every section’s editable fields (keys, labels, types, groups, defaults, max lengths, hints) are defined once in `cd_home_section_schema()`; `cd_home_sections()` merges saved overrides with defaults so built-in partials read `$fields[...]`. `GET/PUT /api/admin/home` also returns the schema for the admin **Edit content** modal. Content is stored in each item’s `fields` object inside `meta.home_sections` (legacy top-level custom fields are normalised automatically); an empty saved list stays empty (use **Reset to default** in admin to restore nine default sections). Rich text is escaped and supports `*emphasis*` plus safe `[label](url)` links; images/links are validated to reject `javascript:` and other unsafe schemes. Image uploads use authenticated, CSRF-protected `POST /api/admin/upload` (multipart field `image`), detect the real image type with `getimagesize`, allow only JPG/PNG/WebP/GIF up to 5 MB, generate a random filename and save to `assets/uploads/home/`; `assets/uploads/.htaccess` denies script execution and directory listing there. `assets/uploads/home/` must be writable by PHP on the host (created automatically if permissions allow; otherwise upload via cPanel to `assets/img/` and enter the path). Built-in dynamic regions (`featured-services`, `team-featured`, `stories`) are rendered per section during home layout assembly (so duplicates each work and Stories copy can differ per instance); `stories_section_html($pdo, $copy)` accepts the section’s editable copy and includes the note on both placeholder and verified states.
- **Service detail pages:** `/services/{slug}` from the database with doctors, modes, inclusions, notes, related services, JSON-LD and canonical metadata. Hidden/missing services return 404.
- **Health Journal:** `/journal` with category filters; `/journal/{slug}` renders sanitised Markdown (Parsedown safe mode + raw HTML escaped) with Article JSON-LD and related posts. Drafts are 404 and excluded from the sitemap.
- **Stories:** rendered only when `is_verified = 1`; seed stories are unverified and hidden. The home page shows a consent-respecting placeholder until a verified story exists.
- **Team:** seed doctors have `is_sample = 1`; edit each in the admin and untick “Sample profile” once credentials are verified. New doctors default to non-sample.
- **SEO:** canonical, Open Graph/Twitter tags, JSON-LD on home (`MedicalClinic`, `WebSite`) and FAQ (`FAQPage`), plus dynamic `Service`, `MedicalWebPage`, `Article`, `CollectionPage`, `BreadcrumbList`; `/sitemap.xml` and `/robots.txt` generated from the live database.
- **Pretty URLs:** handled by `.htaccess` on Apache/LiteSpeed; `router.php` mirrors this for the PHP dev server.

---

## 9. Privacy, consent & analytics

- First-visit consent banner on public pages (not admin): **Essential only** or **Allow analytics**, stored in `localStorage` (`cd_consent_v1`), re-opened via **Cookie settings** in the footer.
- Global Privacy Control and Do Not Track automatically keep optional analytics off (and hide “Allow analytics”).
- **No analytics load before opt-in.** After opt-in, a first-party script sends batched events to `/api/analytics/events`: `page_view`, `booking_started`, `booking_confirmed` (service/mode labels), `contact_submitted`, `journal_read`. Events hold a path, truncated referrer, anonymous session-scoped ID (`sessionStorage`) and an allow-listed non-personal `meta` object. Query strings and unapproved meta keys (e.g. email) are stripped server-side; no IP is stored with events.
- Confirmation/contact events flush immediately; page views flush in batches (1.8s timer or page hide).
- Admin Analytics shows only aggregates from consented sessions; the public Privacy Policy and Terms pages were updated to describe this and carry a “review required” notice pending UAE legal sign-off.

---

## 10. Security measures

- Helmet-style security headers are sent by PHP: strict CSP (`default-src 'self'`, no inline scripts, `frame-ancestors 'none'`, Turnstile domains allowed), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS, `X-Powered-By` removed.
- Admin: `password_hash()` (bcrypt/argon2 per PHP), hashed session tokens stored in DB, HttpOnly + SameSite=Strict + Secure-on-HTTPS cookie, per-session CSRF token required on every mutating admin request, login rate limiting, generic login errors, session expiry/cleanup.
- Public forms: strict validation, honeypot, signed purpose-bound time-trap tokens, DB-backed IP rate limits, email throttles, optional Turnstile, output escaping everywhere.
- PDO prepared statements throughout (no string-concatenated user input); dynamic table/column names are allow-listed constants; transactions with row locking for booking.
- XSS: `e()` escaping in all PHP templates/renderers and admin UI; Markdown raw HTML disabled/escaped in Parsedown safe mode; HTML escaping in emails.
- `.htaccess` blocks web access to `config.php`, `app/`, `views/`, `templates/`, `lib/`, `database/`, `tools/`, `data/`, `.git`, `.env`; directory listing disabled.
- No secrets in source; `config.php` and `.env` are git-ignored. Database credentials live only in `config.php` (blocked from HTTP).

---

## 11. Project structure

```text
caring-doc/  (web root / public_html)
├── index.php                 # front controller: pages, API, sitemap, robots, errors
├── .htaccess                 # rewrites, security blocks, HTTPS rule (commented)
├── router.php                # local dev router for `php -S` (not used on Apache)
├── dev.cmd / dev.ps1 / dev.sh # one-command local dev launchers (not used in production)
├── config.example.php        # shared-hosting configuration template → copy to config.php
├── .env.example              # optional local-dev env (SQLite by default)
├── app/
│   ├── bootstrap.php         # loads modules, opens DB, bootstraps admin
│   ├── config.php            # env/.env/config.php merge → config array
│   ├── helpers.php           # escaping, HTTP helpers, Dubai time utilities
│   ├── icons.php             # inline SVG icon set
│   ├── db.php                # PDO (MySQL/SQLite), schema, auto-migrate, seeding
│   ├── seed_data.json        # initial services, doctors, schedules, articles, stories
│   ├── availability.php      # slot computation + availability API logic
│   ├── auth.php              # password hashing, DB sessions, CSRF, signed form tokens
│   ├── validation.php        # validators for contact/booking/admin payloads
│   ├── settings.php          # CMS clinic settings (contact, address, hours) + display helpers
│   ├── home.php              # homepage section layout CMS (load/save/render sections)
│   ├── spam.php              # honeypot, link spam, Turnstile, throttles, rate limits
│   ├── mailer.php            # PHPMailer wrapper
│   ├── notifications.php     # email templates, .ics, webhook payloads, outbox worker
│   ├── markdown.php          # Parsedown safe rendering + reading time
│   ├── render.php            # DB → static-template regions and card/team/story HTML
│   ├── pages.php             # page renderers: services, journal, article, sitemap, errors
│   ├── api_public.php        # public JSON API
│   ├── api_admin.php         # admin JSON API
│   └── .htaccess             # deny all
├── views/                    # PHP views + partials (head, header, footer, cta), denied
│   └── home/                 # homepage section partials managed from Admin → Home page
├── templates/                # static HTML shells with server-rendered regions, denied
├── admin/                    # index.html, admin.css, admin.js (jQuery SPA)
├── assets/
│   ├── css/                  # fonts.css (embedded), styles.css, pages.css
│   ├── js/                   # main.js, booking.js, contact.js, security.js, privacy.js, faq.js
│   ├── vendor/jquery-3.7.1.min.js
│   ├── img/                  # logo, favicon, stock photography
│   ├── uploads/              # admin-uploaded homepage images (.htaccess blocks scripts); created/writable at runtime
│   └── fonts/                # original woff2 files
├── lib/
│   ├── PHPMailer/            # PHPMailer 6.9.3 + LICENSE (bundled, no Composer)
│   └── Parsedown/            # Parsedown 1.7.4 + LICENSE
├── cron/outbox.php           # cron worker (CLI or key-protected web request)
├── database/
│   ├── schema.mysql.sql      # reference schema for phpMyAdmin (auto-created at runtime)
│   └── .htaccess
├── tools/create-admin.php    # CLI create/reset admin (blocked from web)
├── data/.htaccess            # local SQLite files only (blocked)
└── README.md
```

---

## 12. Before launch — required clinic actions

1. **Replace placeholder contact details** (phone `+971 4 555 0142`, WhatsApp, `hello@caringdoc.ae`, Al Wasl Road/Jumeirah address) in **Admin → Clinic settings** — phone, WhatsApp, email, notification inbox, emergency number, street address/area/city/country, Google Maps link and opening hours. These values are illustrative; saving in the admin updates the public website, emails, `.ics` invites, legal-page contact lines, metadata and JSON-LD immediately. `config.php` only holds first-run defaults.
2. **Configure SMTP** and send a test email from the dashboard; set SPF/DKIM/DMARC. Until SMTP works, confirmations/notices stay queued (and the UI says so).
3. **Configure Cloudflare Turnstile** (recommended) and review rate limits behind Cloudflare/proxy (`trust_proxy`).
4. **Replace sample doctors and credentials.** The four seeded doctors, credentials and bios are sample data flagged `is_sample`; edit each under *Doctors & availability*, verify real credentials, untick “Sample profile”, use real consented photos. Existing doctor photos/names are illustrative stock.
5. **Add real, consented patient stories** (or delete the seeded unverified ones). Only stories with a written-consent reference can be verified and published. Seeded stories stay hidden.
6. **Legal/clinical review is still required.** UAE termination-law wording, service descriptions, FAQ answers, claims (licensing, response times, aftercare line) and the Privacy Policy/Terms are sample copy. A UAE healthcare lawyer and the clinic's clinical lead must verify current law, permitted circumstances, gestational limits, claims and policies before launch. The admin checklist keeps this item open.
7. **Stock photography remains** (no real clinic photography in this phase). Replace files in `assets/img/` or point admin image paths at new uploads; update photo credits when replaced.
8. **Set `public_base_url` to the real HTTPS domain**, enable SSL, verify secure admin cookies, use strong random `form_token_secret` + `cron_key` and a strong admin password; keep `config.php` out of git.
9. **Add the cPanel cron job** (section 2, step 6) and confirm `/cron/outbox.php?key=…` returns `{"ok":true,...}`.
10. **Decide on analytics** and have the privacy policy/cookie wording approved; setup is first-party, consent-gated and uses no analytics cookies, but still requires legal sign-off.
11. **Backups:** schedule cPanel backups for the MySQL database and files, and test restoring them. Losing the database loses appointments, content, messages and analytics.
12. **Out of scope for this phase:** Arabic/RTL, real clinic photography, payments, media upload management.

---

## 13. Cron, backups & maintenance

- **Outbox cron:** `wget -q -O - "https://yourdomain.com/cron/outbox.php?key=YOUR_CRON_KEY"` every 5 minutes. The endpoint is refused (403) without the matching key; rotate it in `config.php` if leaked. Without cron, delivery is still attempted immediately on each booking/contact and when clicking **Process queue now**, but automatic retries / later delivery after SMTP is fixed require cron or a manual process.
- **Backups (cPanel):** back up the MySQL database via *phpMyAdmin → Export* or cPanel backups, and back up `public_html` (especially `config.php` and any new images in `assets/img/`). Restore by importing the SQL and re-uploading files.
- **Logs:** PHP errors go to the hosting error log (`error_log`); the app prefixes entries with `[caring-doc]`. For UI issues, check the browser console and the admin Notifications page.
- **Admin password reset:** see section 4.

---

## 14. Testing & QA performed

The PHP/MySQL port was validated locally with **PHP 8.3.38**, **MariaDB 10.11.8** (MySQL-compatible; PDO MySQL), SQLite for the local dev fallback, a local PHPMailer SMTP sink and a local webhook sink:

- **PHP API suite — 101 / 101 checks passed on both SQLite and MySQL/MariaDB:**
  - Server-rendered pages, dynamic service/team/story regions, canonical/OG/CSP headers, service detail, journal + category filter, article, sitemap/robots/404, admin static page.
  - Availability rules (14-day window, 45-min durations, no Sundays, mode eligibility, specific/first doctor, no-doctors/invalid-doctor errors).
  - Booking happy path with **real PHPMailer SMTP delivery** to the sink (patient + clinic messages, calendar `text/calendar` attachment), signed webhook, outbox status, slot blocking/overlap removal.
  - Concurrent same-slot bookings: one `201`, one `409`, one row. Honeypot, bad token, strict-schema rejection, unsupported start time, validation fields.
  - Contact flow + clinic/ack emails + link-spam rejection + per-email throttle.
  - Admin auth (401/403/CSRF, hardened cookie flags), dashboard, appointments search/cancel/freed-slot transitions, doctor create/schedule/time-off/delete guards, live availability changes, service CRUD + deactivate guard, article preview sanitisation/publish/unpublish/sitemap/delete, story consent gate + XSS escaping, message status, analytics allow-listing/aggregation, outbox processing, test email/webhook integration, logout.
- **Browser E2E (headless Chrome + Playwright against the PHP built-in server):**
  - Public site: **37 / 37 checks passed** — consent (essential vs opt-in), analytics, dynamic home/services/team/stories, service detail & journal, filters/FAQ, contact form → API → DB + SMTP, full live-booking flow → confirmation screen + DB + SMTP, auto mode switch, validation, simulated 409 recovery, mobile overflow/errors.
  - Admin panel: **31 / 31 checks passed** — login, dashboard, test email through SMTP, doctor profile/hours/time off, services add/edit/delete, journal preview/publish/public page/delete, story consent validation + public appearance, appointment details/cancel, messages, analytics range, notifications queue, mobile sidebar, logout. Zero console errors.
- **Accessibility (axe-core, WCAG 2.1 A/AA + best-practice):** **0 violations** across 12 public page states at 1440 px and 390 px (including 404, service detail, journal, article, privacy/terms), and 0 on admin login, dashboard, availability and article modal.
- **Doctor visibility QA:** isolated SQLite copy + PHP 8.6.1 + Playwright. Default ON verified home team/Dr. names, About team + signature, service-page doctors, public doctor API names and booking doctor selector. Switching off via settings API and via the real settings checkbox verified: home has no team section, Dr. names, signature or footer “Our doctors” link; About has no team/signature and neutral meta/comment markers; service pages show generic “Our clinic team” with no `detail-doctor` profiles or team link; `/api/doctors` and `/api/services/{slug}` expose no names (mode metadata only); availability returns `doctorId: 0`/`doctorsHidden: true` with no real names and rejects named-doctor requests; booking UI hides doctor field, slots say “Available”, review/summary/success hide doctor rows/names; however DB confirms a real doctor (Dr. Emma Hartley) was auto-assigned internally, admin appointments shows her, clinic email names her, and patient email + ICS say “Assigned by clinic”. Admin Home page shows the hidden-doctors notice, Hidden tag and disabled team Add button; settings checkbox shows off. Toggling back on restored all doctor content/API names/booking selector. Zero console errors; all data in temp copy.
- **Homepage content editing QA:** isolated SQLite copy + PHP 8.6.1 + Playwright. Verified admin API exposes schema for all 10 section types and effective fields; validation rejects unsafe image paths, `javascript:` links, empty required headings and unknown fields; edited headings/paragraphs/buttons/lists/stats/FAQ items/image paths/alt text for all nine built-in sections and confirmed every value rendered on the public home page (including `*italic*` → `<em>`, `[link](url)` formatting, image src updates, FAQ clearing/removing blank items, and fallback to clinic WhatsApp when FAQ help link is blank). Tested old legacy custom-section payloads still validate; new custom section with optional image renders two-column layout; reordering preserves edited content. Browser E2E: every row has **Edit content**, grouped modal fields prefill, image preview updates live, save closes modal + toast + public update, reorder keeps edits, required-field inline error, FAQ UI edit with link, add/edit custom image section, Reset restores defaults/copy/images, mobile modal no-overflow, zero console errors. Existing homepage default copy/image parity checked.
- **Homepage image upload QA:** isolated SQLite copy: `POST /api/admin/upload` returned 401 unauthenticated, 403 without CSRF, rejected a PHP file masquerading as an image with 400 and saved nothing; browser UI **Upload image** uploaded an existing JPG, filled the field with `/assets/uploads/home/home-<timestamp>-<rand>.jpg`, updated the preview, saved the section and the public homepage served the uploaded image (file exists + HTTP 200), zero console errors.
- **Homepage layout CMS QA:** isolated SQLite copy + PHP 8.6.1 + Playwright: default layout returned nine sections in order; admin GET required auth, PUT rejected missing CSRF, unknown section types, `javascript:` button links and button links without labels (400); reordering saved and moved CTA above hero on the public page; removing FAQ hid it publicly; adding a custom section rendered escaped heading/text/button with chosen background; duplicating Services rendered 12 service cards (2 × 6); an empty layout saved and still returned a 200 shell; reset restored nine defaults. Browser E2E verified admin rows/library, disabled edge arrows, Up/Down reorder, remove-with-confirm, custom section Add/Edit modal, built-in section re-add, Reset to default, mobile no-overflow and zero console errors. Public home tested for no leftover template markers. All test data was in the temporary copy only; local clinic settings and layout were left untouched.
- **Booking with or without a doctor QA:** created a new active service with zero doctor assignments through the admin API and confirmed: service detail page renders with “Clinic will assign a doctor” and both visit types; `/api/doctors` returns an empty list without error; `/api/availability` returns clinic-hour slots with `doctorId: 0` and `clinicFallback: true`; the API books it (`201`, confirmed, doctor labelled “Clinic will assign a doctor”), and the booked clinic slot is removed from availability. Browser E2E selected the same unassigned service in the live booking UI, saw “Clinic will assign a doctor” enabled in Step 1, picked a slot in Step 2, confirmed in Step 3, and reached the success screen with zero console errors. Existing services with doctors still showed “Any available doctor (no preference)” plus named doctors, and explicit `doctor=clinic` / `doctorId: 0` bookings work for them too. On local MySQL, the placeholder row is hidden from the admin doctor list (still 4 real doctors) and the clinic-level row lock transaction succeeds. QA data lived in a temporary SQLite copy and was removed; local MySQL only verified the placeholder insert/list/lock and was cleaned up.
- **Clinic settings CMS QA (local XAMPP PHP 8.6.1 + MySQL 8.4.9):** admin GET/PUT `/api/admin/settings` validated (401 unauthenticated, 403 without CSRF, 400 field errors, save + reload persistence); save through the real admin UI (Playwright) with desktop + mobile layout checks; public pages checked after changing phone, WhatsApp, email, inbox, emergency number, address and hours — header, footer, contact page, booking page, about/FAQ/privacy/terms, services, journal, article, service detail, meta tags, JSON-LD, email layout and `.ics` all used the new values with no legacy defaults left behind; settings then removed from `meta` to confirm config fallback and fresh defaults.
- **Dev launcher smoke test:** `dev.cmd` was also tested with the local XAMPP **PHP 8.6.1** runtime against a temporary database (health, home, service detail, journal, availability API and `/admin/` all returned 200).
- **Not exercised locally:** live Apache/LiteSpeed `.htaccess` processing (QA used `router.php`, which mirrors the rewrites) and real external SMTP/Turnstile/webhook credentials. After uploading to cPanel, verify the homepage, a pretty URL (`/services/well-woman-exams`), admin login, and the cron URL.

---

## 15. Photography credits

All photography remains bundled locally as stock imagery (no real Caring Doc staff or premises are depicted).

**Pexels** — `https://www.pexels.com/photo/<id>/`

| File | Pexels photo ID |
| --- | --- |
| `hero-consultation.jpg` | 5215000 |
| `consultation-close.jpg` | 5215004 |
| `approach-doctor.jpg` | 5214959 |
| `team-emma.jpg` | 5215024 |
| `team-amara.jpg` | 5722166 |
| `team-mei.jpg` | 4173251 |
| `team-sofia.jpg` | 5998474 |

**Unsplash** — `https://unsplash.com/photos/<id>`

| File | Unsplash photo ID |
| --- | --- |
| `clinic-lounge.jpg` | `1600210492486-724fe5c67fb0` |
| `clinic-lounge-2.jpg` | `1616486338812-3dadae4b4ace` |

**PHP libraries (bundled):** PHPMailer 6.9.3 (LGPL-2.1, see `lib/PHPMailer/LICENSE`), Parsedown 1.7.4 (MIT, see `lib/Parsedown/LICENSE.txt`).

---

## 16. Recommended follow-ups

- Arabic language toggle and RTL layout (explicitly deferred).
- Real clinic/team photography and a media upload library in the admin.
- Real verified team credentials and consented patient stories.
- UAE legal/clinical sign-off and final Privacy/Terms/Cookie wording.
- SMS/WhatsApp Business reminders, calendar sync, reschedule flow and patient self-service cancellation links.
- More granular practice-management integration and multi-user admin roles/audit log.
- Offsite database backups, uptime monitoring and error tracking.
