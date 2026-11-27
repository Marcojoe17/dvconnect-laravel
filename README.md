# DVConnect (Laravel)

Laravel source overlay for your DVConnect boarding-house application. Use the
existing Laravel 12 project and database, or `setup.sh` for a new installation.
PHP 8.2+, Composer and Laravel's normal extensions are required.

## Individual and group applications

Use `install-group-applications.php` for the latest individual/group application
update. See `GROUP_APPLICATION_SETUP.md` for PowerShell commands, person cards,
one downpayment, separate accounts and precise rent sharing.

## Latest update: reservations and tenant invitations

Read **RESERVATION_WORKFLOW_SETUP.md** for the Windows update, exact navigation,
GCash settings, email setup and guest/tenant/owner flows.

Existing Windows app: put `install-reservation-workflow.php` inside
`dvconnect-app`, beside `artisan`, stop the server and run:

```cmd
php install-reservation-workflow.php
set PHP_CLI_SERVER_WORKERS=1
php artisan serve --no-reload
```

Refresh the browser with Ctrl+F5. Your current owner login and existing records
are retained. This update adds database structures without resetting or seeding.
Configure GCash/downpayment in Account Settings and SMTP in `.env` before using
reservations and email invitations.

## Pages

| Area | Entry point |
| --- | --- |
| Guest website | `/`, `/units`, `/about`, `/contact`, `/message-owner` |
| Separate login | `/login` |
| Tenant | `/tenant` |
| Owner | `/admin` |

Public registration is removed. Guests reserve first; after the owner confirms
the downpayment, the owner creates a tenant account and emails a one-use setup
link. The tenant chooses their password and proceeds to login. Existing users
keep their current credentials.

## New installation

Run `./setup.sh` on a supported shell, then open the created `dvconnect-app`.
For manual setup, create a Laravel 12 project, copy `app`, `routes`, `database`,
`resources`, `public` and `tests` into it, then run `php artisan migrate --seed`
and `php artisan storage:link`. Seeding is for new installations only.
The fixed admin identity remains `dvconnect@gmail.com`; its existing seed hash
is unchanged. A new installation has vacant units and no demo tenants.

## Included UI

Navy/sand branding, larger controls, icon buttons, hover and press effects,
reduced-motion support, mobile sidebar navigation, public room-photo placeholders,
multiple-photo galleries and Back buttons inside edit/detail pages. Unit URLs
use `/units`; old `/rooms` links still work.

## Payments and privacy

Cash and GCash submissions await owner verification. Submitted receipts do not
mark bills Paid automatically. The application records and reviews payment
information; it does not initiate transfers or integrate a payment gateway.
Guest reservations and conversations are scoped to the originating browser
session. Payment proofs stay private behind owner/tenant authorization. Unit
photos are public. See the workflow guide for invitation expiry, email failure
recovery and reservation downpayment accounting.

## Older setup guides

The older account, design and standalone button installers describe previous
versions. They are kept for reference; use the reservation workflow installer
for this version and do not run the older installers afterward.


## Optional free online demo

For disposable Render testing, apply `install-free-hosting.php` inside your complete Laravel app. Follow `FREE_HOSTING_SETUP.md`. This option keeps local data unchanged, uses fresh demo data online, disables real email and offers owner-only tenant setup links. Free hosting does not preserve SQLite/uploads reliably. Docker building and live deployment still need verification on Render.


## Online Message Owner fix

Apply `install-message-owner-fix.php` beside artisan and follow `MESSAGE_OWNER_FIX_SETUP.md` to publish and test guest/owner chat. This patch preserves local data and adds sending feedback, error recovery, and resumed mobile polling.


## Admin capacity dropdown

Apply `install-unit-capacity.php` beside artisan to select a unit capacity of 1–12 tenants. See `UNIT_CAPACITY_SETUP.md` for applying and publishing the update.


## November review revisions

Apply `install-review-update.php` beside artisan and follow `REVIEW_UPDATE_SETUP.md`. It includes numeric unit numbers, amenities checklists, slots, combined utilities, revised cash recording, maintenance actions, announcements, private tenant messaging, daily collections and report export. Apply the additive migration; do not reset the database.
