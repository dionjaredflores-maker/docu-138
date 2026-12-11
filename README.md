# DOCU - 138 — Barangay Document Request, Automated Generation, and Tracking System

Web-based document request, automated print-ready PDF generation, anti-bot protection, and real-time status tracking system for **Barangay 138, Zone 12, District 1, Balut, Tondo, Manila**.

Built with **Laravel 12 (PHP 8.2+)**, **HTML/CSS/JavaScript**, **FPDF**, **Supabase PostgreSQL / Storage**, and **Vercel** serverless PHP hosting.

---

## Supported Barangay 138 Document Types

1. **Barangay Clearance** (`barangay-clearance`)
2. **Barangay Indigency** (`barangay-indigency`)
3. **First Time Job Seeker** (`first-time-job-seeker` — 2-page RA 11261 Certification + Oath of Undertaking)
4. **Barangay Certificate** (`barangay-certificate`)
5. **Business Permit** (`business-permit` — RA 7160 Art. IV Sec. 152, includes auto-generated Control No.)
6. **Building Permit** (`building-permit` — Barangay Building Permit Certification)

---

## Security & Anti-Bot Features (No Resident Account Required)

- **Anti-Bot CAPTCHA**: Built-in cryptographic single-use SVG CAPTCHA with AJAX refresh (`GET /captcha/refresh`), plus automatic **Cloudflare Turnstile** support when `TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY` are configured.
- **Honeypot & Timing Guard**: Hidden honeypot field (`website_hp`) and HMAC-signed form render timestamp (`_form_token`, rejecting `< 2s` scripted submissions).
- **Payload & File Signature Inspection**: Blocks XSS/SQLi patterns (`suspicious_payload`) and validates uploaded file magic bytes (`%PDF-`, JPEG `\xFF\xD8\xFF`, PNG `\x89PNG`) while rejecting double extensions (e.g. `.php.jpg`).
- **Non-Blocking Malicious/Anomaly Flagging**: Flags high-frequency burst IPs (`rate_burst`), 24-hour duplicate resident+document submissions (`duplicate_request`), and repeated tracking PIN failures (`track_bruteforce`) in `security_flags` for staff review in `/admin/security`—without auto-rejecting legitimate household members.
- **Privacy-Preserving Credentials**: Resident tracking uses a unique Reference Number (`B138-YYMMDD-XXXXX`) and a 6-digit PIN stored as a bcrypt hash (`pin_hash`), plus HMAC-SHA256 IP hashing per RA 10173.

---

## Local Development Setup

```bash
cd docu-138
php artisan migrate --seed
php artisan serve
```

Default seeded accounts (change passwords immediately in production):
- **Super Admin**: `admin@docu138.test` / `ChangeMe!138`
- **Barangay Secretary (Staff)**: `staff@docu138.test` / `ChangeMe!138`

---

## Connecting Supabase (Database + Private Storage)

1. In your Supabase project, copy your **Transaction/Session Pooler** connection details from **Settings → Database**.
2. Set in `.env` (or Vercel Environment Variables):
   - `DB_CONNECTION=pgsql`
   - `DB_HOST=aws-0-<region>.pooler.supabase.com`
   - `DB_PORT=6543` (or `5432` for direct/session pooler)
   - `DB_DATABASE=postgres`
   - `DB_USERNAME=postgres.<project-ref>`
   - `DB_PASSWORD=<your-password>`
   - `DB_SSLMODE=require`
3. Run `php artisan migrate --seed` (or review `supabase/schema.sql`).
4. In **Supabase Storage**, create a **private** bucket named `docu138-private` and set `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, and `SUPABASE_STORAGE_BUCKET=docu138-private` so uploaded IDs and generated PDFs persist across Vercel serverless invocations.

---

## Deploying to Vercel

This repository includes `vercel.json` and `api/index.php` configured for `vercel-php@0.7.3`.

1. Push the `docu-138` project to GitHub/GitLab/Bitbucket (or run `vercel` CLI inside `docu-138`).
2. Add your Environment Variables in Vercel Project Settings (`APP_KEY`, `APP_URL`, `DB_*`, `SUPABASE_*`, and optional `TURNSTILE_*`).
3. Deploy! Static assets in `/public/css`, `/public/js`, and `/public/images` are served directly, and all application routes pass through `/api/index.php`.
