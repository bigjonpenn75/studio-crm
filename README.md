# Studio CRM

Booking, CRM and artist portal for a tattoo studio. Laravel 13, Livewire, Tailwind, MySQL.

Deployment: push to `main`, GitHub Actions builds, cPanel pulls and runs `.cpanel.yml`.

## First install on the server

After the first deploy, create the first admin login:

    /opt/cpanel/ea-php85/root/usr/bin/php artisan db:seed --force

Set `ADMIN_EMAIL=` in `.env` first to choose the address. The command prints a one-time password; change it under Users.

Add the scheduler cron in cPanel → Cron Jobs (every minute) so unpaid slot holds are tidied up:

    /opt/cpanel/ea-php85/root/usr/bin/php ~/repositories/studio-crm/artisan schedule:run >/dev/null 2>&1

## Built so far

- Logins by email with three roles (studio admin, front desk, artist) and optional SMS verification.
- Artists: profile, booking link name, per-artist consultation length / deposit / buffer, weekly working hours, archive and restore.
- Settings: studio-wide booking rules and studio closures.
- Availability engine with slot holds (`app/Services/Availability.php`).
- Artist app: my diary (read-only).
