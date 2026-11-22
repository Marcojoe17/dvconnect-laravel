# DVConnect reservation and account setup update

## Update your existing Windows app

1. Back up the project folder and database. Stop `php artisan serve` with Ctrl+C.
2. Download `install-reservation-workflow.php` and put it inside `dvconnect-app`, beside `artisan`.
3. Open Command Prompt and run:

```cmd
cd /d "C:\Users\Jefferson Gallardo\Downloads\dvconnect-laravel\dvconnect-app"
php install-reservation-workflow.php
set PHP_CLI_SERVER_WORKERS=1
php artisan serve --no-reload
```

4. Open http://127.0.0.1:8000 and refresh with Ctrl+F5.
5. Sign in with your current owner account. In **Account Settings**, save the owner GCash number, GCash name and reservation downpayment amount. Do this before taking reservations.

The installer adds tables/columns and keeps existing users, units, bills, payments,
files and historical applications. It backs up overwritten code and an SQLite
database automatically. For MySQL/MariaDB, make a database export first. It runs
`migrate` only; it never resets or seeds your database and never changes owner credentials.
Do not run older design/account installers after this update; they contain earlier workflows.

## Email setup (required before sending tenant invitations)

Edit your existing `.env` with your SMTP provider's real credentials. Example fields:

```dotenv
APP_URL=https://your-accessible-dvconnect-address
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=your-verified-sender-address
MAIL_FROM_NAME=DVConnect
```

Use your provider's required encryption/scheme settings. Do not copy placeholder
values as real credentials. Then run `php artisan config:clear`.
`APP_URL` must be reachable by the email recipient. A link using 127.0.0.1 works
only on the computer running the app. A real external mailbox delivery test needs
your SMTP configuration; automated tests use a fake mail service.

The development `log` and `array` mailers do not send emails. The Send as an Email
action refuses these mailers instead of claiming a delivery. SMTP failures retain
one pending tenant account and its assignment; fix SMTP and retry from the same
reservation. Successful confirmation means the configured mail service accepted
the message; inbox delivery still depends on that service.

## Guest flow

Top navigation: Home · Units · About Us · Contact Us · Message Owner.
Login is a separate page. Public registration is removed.

Unit Details → Reserve Unit → Rental Application → Downpayment (Cash/GCash) →
Reservation Status (Pending/Completed/Cancelled).

GCash shows the configured receiving number and requires a reference number and
JPG/PNG screenshot. Cash does not require a screenshot. Submitted payments remain
Pending until checked by the owner. The amount and unit come from the server,
not submitted hidden fields. Guests can cancel a pending reservation; discuss
any transferred payment or refund directly with the owner.

Reservations and conversations are private to the browser session that created
them. Keep that browser session and bookmark the status/conversation page.
They do not currently provide guest access across devices or recovery after
clearing browser cookies. Payment screenshots are accessible only to the owner.

Message Owner opens a conversation with message bubbles and automatic refresh
every five seconds while the page is visible. Both sides can reply; this is an
in-app conversation, not Facebook Messenger integration.

## Owner flow

Sidebar: Dashboard · Unit Management · Tenant Management · Rental Payments ·
Maintenance · Announcements · Utilities & Expenses · Reports · Inquiries & Messages ·
Reservation Management · Notifications · Account Settings · Log Out.

**Upload Unit** appears above the sidebar navigation. Upload up to ten JPG/PNG
photos (4 MB each), a unit/room number, total monthly rent, unit size, number of
rooms, number of pax, amenities and description. New photo uploads replace the
old gallery. No uploaded photos means the built-in placeholder remains visible.

Reservation Management lists submitted reservations and has status filters.
Reservation Details shows the applicant, unit, amount, method, reference and
private screenshot. After checking actual receipt of the payment, choose
**Confirm Downpayment**. This completes the reservation, holds unit capacity and
automatically opens **Create Tenant Account**. Details are prefilled from the
confirmed reservation. Click **Send as an Email** to create the account, assign
the unit and send the setup link. New tenant creation is through this workflow;
existing tenant profiles and manual assignments remain available.

The link expires after 48 hours, works once and lets the tenant choose a password.
Before setup, the account cannot log in. After submission they see
**ACCOUNT SETUP SUCCESSFUL!** and **Proceed to Login**. Sending again invalidates
the old invitation and does not create a second tenant or assignment.

Historical rental applications remain available through a link in Reservation
Management. They are preserved as historical records; they are not automatically
converted into payment-backed reservations.

## Tenant flow

Sidebar: Dashboard · My Unit · Rental Payments · Maintenance Requests ·
Announcements · Notifications · My Profile · Log Out.

Rental Payments → Choose Payment Method → Cash/GCash details → Send → Payment
Submitted. GCash displays the owner's configured number and requires reference
and proof. Balances change only after owner confirmation. Payment History remains
available within Rental Payments, without a separate sidebar entry. A future
move-in assignment is displayed in My Unit as scheduled.

Reservation downpayments are recorded separately from monthly rent bills. This
update does not automatically apply them as a rent credit, create a bill, transfer
funds, verify GCash with an API or issue refunds. The owner controls rent bills and
any agreed credit to avoid counting the same payment twice.

## Validation

58 automated tests passed with 579 assertions. The feature suite covers new reservation and invitation flows along
with existing portal behavior, private record access, form validation, capacity
holds, no duplicate assignments, expired/used setup links, SMTP failure/retry,
GCash proofs and owner-only payment confirmation. Browser layout rendering and
real SMTP/GCash service delivery are not verified in this environment.
