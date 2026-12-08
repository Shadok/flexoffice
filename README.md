<!-- code: language=markdown -->
# Flex Office Application – PHP/MySQL Architecture

## 1. Overview

This web application manages shared workspaces in a building, dvelopped for SNCF.  
It lets users organize the building into floors and zones, view floor plans, manage assigned and flexible desks, and book desks or meeting rooms.

Access requires Active Directory authentication.  
It can be restricted to specific AD groups, such as groups for people based in the building.

---

## 2. Features

### Users

- Sign in with an Active Directory account.
- Browse floors, zones, and interactive floor plans.
- See which desks are available, booked, assigned, or closed.
- Check availability for a full day, a morning, or an afternoon.
- Book a flexible desk.
- Book on behalf of someone else, within the configured limit.
- Book a meeting room for a specific time slot.
- Find a person or team on the floor plans.
- Use the interface and receive emails in French or English, with the language selectable in the user profile.
- View and cancel bookings from the dashboard.
- Receive confirmation, cancellation, and reminder emails.
- If you have an assigned desk, mark your remote-working days and leave so the desk becomes available for flexible booking during those periods.

### Administrators

- Manage floors and their display order.
- Manage zones and their orientation.
- Create floor plans for each zone using a visual editor.
- Place horizontal or vertical desks and meeting rooms on floor plans.
- Manage desks, their capacity, and their status.
- Assign one or more people to a desk on a permanent basis.
- Make a desk available for flexible booking on specific days and time slots.
- Manage teams linked to AD groups.
- Restrict desks to specific teams, regardless of desk status.
- Manage meeting rooms.
- View and cancel bookings.
- Manage authorized AD groups and their roles.

---

## 3. Workspace Layout

Each floor is divided into zones, typically based on their orientation.  
Each zone has its own floor plan.  
A desk has a number, a capacity, a position on the floor plan, and a horizontal or vertical layout.  
A meeting room has a name, a capacity, and a position on the floor plan.

---

## 4. Desk Statuses

| Status | Description |
|---|---|
| `closed` | The desk is closed and cannot be booked. |
| `fixed` | The desk is permanently assigned to one or more people. |
| `flex_full` | The desk is fully available for flexible booking. |
| `flex_partial` | The desk is assigned during some time slots and available for flexible booking during configured slots. |

Bookings can be made for a full day, a morning, or an afternoon.  
In the full-day view, hatching indicates that a desk is occupied for only half the day.

### Booking Rules

| # | Rule | Error Message |
|---|---|---|
| 1 | The requested slot must not be in the past | "You cannot book a slot in the past." |
| 2 | The user must not have an assigned desk | "You have an assigned desk (desk X). Flexible desk booking is not allowed." |
| 3 | The requested slot must not overlap an existing booking | See the table below |
| 4 | The desk must be in flexible booking mode | "This desk is not available for flexible booking." |
| 5 | The requested slot must be open for booking (partial flex) | "This desk is not available on this day or during this time slot." |
| 6 | The user must belong to an authorized AD group if restrictions apply | "Reserved for the following teams: X, Y" |
| 7 | The desk must not already be booked | "This desk is already booked for this time slot." |

### Time Slot Conflicts (Rule #3)

| Existing \ Requested | full | morning | afternoon |
|---|---|---|---|
| **full** (full day) | ❌ | ❌ | ❌ |
| **morning** | ❌ | ❌ | ✅ |
| **afternoon** | ❌ | ✅ | ❌ |
| **morning + afternoon** | ❌ | ❌ | ❌ |

### Partial Flex Availability

| Day | Partial Flex Desk Status | Color | Clickable | Information Displayed |
|---|---|---|---|---|
| Flex day, available | Available | 🟢 Green | ✅ Book the desk | "Available" |
| Flex day, booked | Booked | 🔴 Red | ✅ View details | Occupant for the day |
| Non-flex day | Assigned | 🟠 Orange | ✅ View details | Assigned occupant (via `assignments`) |

---

## 5. Authentication and Permissions

The application uses LDAP/Active Directory:

- A service account looks up the user in the directory.
- A second authentication step validates the user's password.
- Access can be controlled through `required_group` in `config/ldap.php`, the `app_access_rules` table, or both.
- The `app_access_rules` table can grant access to AD groups or users with the `user` or `admin` role.
- Teams are linked to AD groups in the `teams` table so users can be automatically associated with their teams.

---

## 6. Technical Architecture

- PHP 8.1 or later;
- MariaDB / MySQL 8 or later;
- PDO MySQL;
- LDAP/LDAPS;
- Apache or Nginx web server with `public/` as the web root;
- PHP templates and vanilla JavaScript;
- Composer classmap autoloading for the `src/` directory.

```text
config/      *.dist configuration templates
cron/        Scheduled reminder delivery
lang/        Language files
public/      Web root, front controller, and assets
src/         Authentication, controllers, middleware, and services
templates/   User, administration, and email views
INSTALL/     Installation guide and SQL schema
```

---

## 7. Documentation

### Installation

See [INSTALL/INSTALL.md](INSTALL/INSTALL.md).

### User Guide

See [index.en.html](public/docs/index.en.html).

### Administration Guide

See [admin.en.html](public/docs/admin.en.html).

The guides follow the `<name>.<language>.html` naming convention. The **Help** link in the footer
automatically points to the version for the active language, falling back to English.

### Languages

Interface translations are stored in `lang/fr.php` (the reference language) and `lang/en.php`.

The application selects the language as follows:

- **Before sign-in** (the sign-in page and cancellation pages opened from an email): the application
  uses the browser's language preferences (the `Accept-Language` header). If none of the requested
  languages is supported, it falls back to English (`Language::DEFAULT_LOCALE`).
- **After sign-in**: the application uses the language selected in the user's profile. This preference
  is stored in the `user_preferences` table (keyed by `user_sam`) and loaded into the session at every
  sign-in. On the first sign-in, the language detected from the browser is saved as the initial preference.

Users select a language in the **Language** card on the `/profile` page, which calls
`POST /api/profile/locale` (`ProfileController::updateLocale()`).

JavaScript strings are passed through `window.FLEX_I18N` so that scripts use the same language as the
PHP templates. Inline scripts use the global `window.flexT(cle, valeurs)` helper exposed by
`templates/layout.php` and `templates/admin/layout.php`. Dates are formatted using
`Language::intlLocale()` in PHP (`IntlDateFormatter`) and `window.FLEX_INTL_LOCALE` in
JavaScript (`Intl`).

`lang/en.php` overrides `lang/fr.php`: any missing key automatically falls back to French.

Emails (`templates/emails/`) are sent in the recipient's language. `MailService` looks up the stored
preference using the recipient's `sam`, falls back to `Language::DEFAULT_LOCALE` if needed, and passes
the `$locale` variable and a language-specific translator
`$t('cle', ['placeholder' => 'valeur'])` to the templates.

#### Adding a Language

Example: Spanish (`es`).

1. Create `lang/es.php` using `lang/en.php` as a model, so that keys that have not yet been translated
   fall back to French:

   ```php
   <?php

   $translations = require __DIR__ . '/fr.php';

   return array_replace($translations, [
       'app.intl_locale' => 'es_ES',
       'app.language' => 'Idioma',
       // ... other translated keys
   ]);
   ```

   The `app.intl_locale` key is required: it controls date formatting in both PHP and JavaScript.

2. Add the language code to `locales` in `config/app.php`:

   ```php
   'locales'                   => ['fr', 'en', 'es'], // Available languages in display order (a lang/<code>.php file must exist)
   ```

   The order of this array determines both the display order in the profile dropdown and the order
   of preference when detecting the language from the browser.

3. Add the language's native name to `lang/fr.php`:

   ```php
   'app.locale.es' => 'Español',
   ```

   This label is intentionally not translated in the other catalogs: each language is displayed in
   its own language.

4. Check that the PHP `intl` extension recognizes the locale specified in `app.intl_locale`.

5. Optional: translate the HTML guides by creating `public/docs/index.es.html` and
   `public/docs/admin.es.html`. If these files are absent, the **Help** link in the footer points
   to the English version.

No other changes are required. The profile language selector, browser language detection, emails,
JavaScript translation catalog, and fallback to French all work automatically.

> Scheduled tasks (`cron/send_reminders.php`) use the Composer autoloader. After adding a class
> to `src/`, regenerate the classmap with `composer dump-autoload`.

---

## 8. Files to Customize

Configuration files and favicons are distributed as `.dist` templates. Copy them without the
`.dist` extension, then customize the copies:

```shell
cp config/app.php.dist config/app.php
cp config/database.php.dist config/database.php
cp config/ldap.php.dist config/ldap.php
cp config/mail.php.dist config/mail.php
cp public/assets/img/favicon.svg.dist public/assets/img/favicon.svg
cp public/assets/img/favicon.ico.dist public/assets/img/favicon.ico
```
