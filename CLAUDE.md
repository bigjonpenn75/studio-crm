# studio-crm — working notes for Claude

- Laravel 13 / PHP 8.5 / Livewire booking + CRM platform for a tattoo studio (joint venture, Jon + the studio owner). Scope and phases are in the project outline (kept in the Claude Project, not in this repo). Live at bookings.alaise.co.uk (cPanel, `~/repositories/studio-crm`).
- Packagist is not reachable from the Claude cloud workspace: never run `composer update/install` there. Push to `main` and let the Build workflow resolve dependencies; fetch `vendor.tar.gz` from the `vendor-build` branch for local test runs.
- One codebase, three audiences: studio CRM (admin + front desk), `/portal` artist app (mobile-first, an artist only ever sees their own diary and clients), and the public per-artist booking form (embeddable, no login).
- All availability questions go through `App\Services\Availability`. Never query bookings directly to decide whether a slot is free, and never create a booking without `hold()` or `isFree()` under the artist row lock: no double-bookings is the core promise.
- The studio has not settled its booking rules. Keep deposits, lengths, notice, buffers etc. as settings (`App\Models\Setting::DEFAULTS`, per-artist overrides on `artists`), never hard-coded.
- Money is integer pence. Dates/times are studio-local (app timezone Europe/London).
- Card payments go through Stripe only; never store card details. Secrets live in the server `.env` only.
