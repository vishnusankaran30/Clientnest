# ClientNest security checklist

Last reviewed: 3 December 2026.

"Test" means an automated test in `tests/` covers it. "Browser" means it was checked once in headless Edge,
with both built assets and the Vite dev server. "Review" means the code was read or searched.

## Verified

| Area | What is in place | How verified |
|---|---|---|
| CSRF | Every state-changing web form and AJAX call sends the token. The API uses tokens or HMAC, not cookies. | Review; live request without a token returned 419; Browser |
| XSS | Blade escapes output. The only raw output is the locally generated 2FA QR code. | Test; Review |
| Content-Security-Policy | Scripts only from our origin, no inline script, no `eval`. | Test; Browser (no violations) |
| Other headers | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `no-store` for signed-in pages. | Test |
| Email injection | Typed text is stripped of Markdown and URL syntax before it goes into an email. | Test |
| CSV injection | Exported cells that look like formulas are neutralised. | Test |
| Mass assignment | Company, role, owner, source and status flags are never fillable from requests. | Test; Review |
| IDOR | Records are scoped by company and checked by policies. Other companies get 404. | Test (leads, notes, follow-ups, invitations, users, avatars, imports, API) |
| Route protection | Every route outside an explicit public list requires authentication. | Test |
| SQL injection | Eloquent bindings only. The one raw expression contains no user input. | Review |
| Passwords | Strong rules, breach check, hashed with the `Hash` facade. | Test; Review |
| Brute force | Rate limits, lockout, generic login errors; the API login applies the same rules. | Test |
| Tokens | Reset, invitation and recovery codes are stored hashed; reset and invitation links are single use and expire. | Test |
| Sessions | Regenerated on login, invalidated on logout, encrypted, HTTP-only, SameSite=Lax. | Test; Review |
| 2FA | Enabling and disabling need the current password. | Test |
| Uploads | Avatars are redrawn and stored privately under random names; CSV files are size, type and row limited. | Test |
| Webhook | HMAC-SHA256 over key and body, constant-time compare, idempotency enforced by the database. | Test |
| Audit log | Sensitive actions go to a separate log channel without passwords, tokens or secrets. | Test (channel); Review (events) |
| Dependencies | `composer audit` and `npm audit` reported no known vulnerabilities. | Run on review date |
| Secrets | `.env` is not tracked by git. | Review |

## Implemented, not yet verified (check after deployment)

- `APP_DEBUG` is forced off when `APP_ENV=production`.
- HTTPS URLs and the `Strict-Transport-Security` header in production.
- Session cookie marked `Secure` in production.
- Requests with a forged `Host` header are rejected (based on `APP_URL`).

## To do before going live

- Set `TRUSTED_PROXIES` (see `config/trustedproxy.php`), or rate limits and logs will see the proxy's IP address. After deploying, check that the login history shows your real IP.
- Set `APP_URL` to the real HTTPS address.
- Start from `.env.production.example`.

## Accepted risks

- Signup and invitations reveal that an email address already has an account.
- Someone who knows an email address can trigger its 15 minute login lockout.
- The breached-password check is skipped if the checking service cannot be reached.
- Duplicate leads are prevented by the application, not by a database constraint.
- Creating leads, notes and follow-ups from the web pages is not rate limited (signed-in users only).
- The API accepts cross-origin requests; it never uses cookies.
