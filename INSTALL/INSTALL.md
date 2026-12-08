<!-- code: language=markdown -->
# Installing the Flex Office Application

## 1. Prerequisites

### Operating System

A Linux operating system with network access to SNCF's AD and SMTP services. The requirements below apply to Ubuntu 24 or later. This connectivity is available by default on FAST master images.

### Packages

- `Web server`: nginx (or apache2)
- `Database`: mariadb-server or mysql-server (8 or later)
- `PHP` (8.1 or later): php-fpm php-mysql php-curl php-gd php-mbstring php-xml php-zip php-ldap php-intl
- `Composer`: composer

---

## 2. Getting the Source Code

### Via Git

### From a Release

---

## 3. Configuration

Configure your web server to serve a virtual host on the fully qualified domain name (FQDN) of your choice (HTTPS recommended). Set its document root to the `public/` directory within the source tree you downloaded.

Create a database and a dedicated user with permissions on it, then load the database structure from [SCHEMA.sql](SCHEMA.sql).
In the `app_access_rules` table, add the CN of one of your AD groups or your SNCF employee ID (CP) with the `admin` role so that you can access the administration interface after signing in (or set the `required_group` variable in the `ldap.php` configuration file).

Copy each `.php.dist` file in `config` to its corresponding `.php` file and fill in the settings. Do the same for the `favicon.*.dist` files in `public/assets/img`, or supply your own favicon files.

Set the owner and group of all files for the virtual host to `www-data` (or to the account and group used by your web server).

For nginx, use the configuration below. For Apache, this is handled by `.htaccess`. The rest of the configuration is standard.

```text
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### Reverse Proxy

If the application runs behind a reverse proxy or load balancer, `REMOTE_ADDR` contains the proxy's IP address rather than the client's. This affects login rate limiting (all users share the same counter and may be blocked together), IP addresses in logs, and HTTPS detection (the session cookie's `Secure` flag).

In `config/app.php`, set `trusted_proxies` to the IP addresses or CIDR ranges (IPv4 or IPv6) of your proxies:

```php
'trusted_proxies' => ['10.0.0.5', '192.168.1.0/24'],
```

- By default, the list is empty: the application relies on `REMOTE_ADDR` and ignores all `X-Forwarded-*` headers.
- The application reads `X-Forwarded-For` and `X-Forwarded-Proto` only when the request comes from a listed proxy. This prevents clients from spoofing their IP addresses to bypass login rate limiting.
- List only proxies you control, never an entire client network.
- Your proxy must forward these headers. For example, with nginx:

```text
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

- If the proxy terminates HTTPS, `X-Forwarded-Proto: https` enables the `Secure` flag on the session cookie.
- Alternatively, if your web server already rewrites `REMOTE_ADDR` (using nginx's `real_ip` module or Apache's `mod_remoteip`), the client IP address is already correct and `trusted_proxies` can remain empty. In that case, pass the HTTPS status to PHP (`fastcgi_param HTTPS on;` on nginx) so that the session cookie is marked `Secure`.

### Meeting Room Display API

The `GET /api/room-display` endpoint provides the status of a meeting room, for example for a screen outside the room. It does not use a user session. Instead, it is protected by an API key set in `config/app.php`. The API is disabled while the key is empty:

```php
'room_display_api_key' => 'a-long-random-value',
```

Pass the room ID (`id`) or name (`name`), and include the key in the `X-API-Key` header (or use `Authorization: Bearer <key>`):

```text
curl -H "X-API-Key: <key>" "https://flexoffice.example.com/api/room-display?id=3"
```

Response:

```json
{
  "success": true,
  "generated_at": "2026-12-03T16:47:39+01:00",
  "room": { "label": "Room A", "capacity": 8, "status": "open" },
  "current_booking": { "user_display_name": "Alice", "booking_date": "2026-12-03", "start_time": "16:00:00", "end_time": "17:00:00", "subject": "Project update" },
  "next_booking": { "user_display_name": "Bob", "booking_date": "2026-12-04", "start_time": "09:00:00", "end_time": "10:00:00", "subject": null }
}
```

- `current_booking`: the booking in progress at the time of the request, or `null`.
- `next_booking`: the next booking that has not yet started (today or on a later day), or `null`.
- Error codes: `400` (missing parameter), `401` (invalid key), `403` (API disabled), `404` (unknown room), `409` (multiple rooms match this `name`; use `id` instead).
- Keep the key secret: use HTTPS and do not expose it on a publicly accessible web page.

---

## 4. Setting Up Composer

From the root of the application's source tree, run:

```shell
composer install --no-dev --optimize-autoloader
```

If you update `composer.json` or add directories under `src/`, update the Composer autoloader by running the following command from the same directory:

```shell
composer dump-autoload --optimize
```

---

## 5. Scheduled Reminders

The `cron/send_reminders.php` script sends reminders. The example below runs it every five minutes in `imminent` mode during the configured hours and at 5 p.m. Monday through Friday in `daily` mode.

Run these jobs as the web application user (recommended) or as root, and configure `logrotate` for `/var/log/flexoffice-reminders.log`.

```cron
# Day-before reminders (desks and rooms) — 5 p.m., Mon–Fri
0 17 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php daily >> /var/log/flexoffice-reminders.log 2>&1
# Room reminders 30 minutes in advance — every 5 minutes, Mon–Fri, during the 08:00–19:59 hourly window
*/5 8-19 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php imminent >> /var/log/flexoffice-reminders.log 2>&1
```

These jobs use `ReminderService` to prepare reminders for the relevant bookings.

---

## 6. Log Cleanup

The `cron/purge_logs.php` script removes change logs older than the number of days configured in `config/app.php` (60 by default). Run it as the web application user (recommended) or as root.

```cron
# Purge database logs
0 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_logs.php >/dev/null 2>&1
```

---

## 7. Login Attempt Cleanup

The `cron/purge_login_attempts.php` script cleans up the `login_attempts` table, keeping one day of failed login attempts. These records are used to rate-limit brute-force attacks on `/login`. Run the script as the web application user (recommended) or as root.

```cron
# Purge failed login attempts
30 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_login_attempts.php >/dev/null 2>&1
```

---

## 8. Recommended Configuration Order

After installation, configure the application in this order:

1. Access groups
2. Floors
3. Zones
4. Zone floor plans
5. Desks and meeting rooms
6. Teams
7. Desk assignments and partial flex time slots
8. Team restrictions
9. Booking tests
