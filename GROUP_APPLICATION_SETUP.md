# Individual and group rental applications

## Install on your current Windows app

Keep a backup of your application and database. Stop the server with Ctrl+C,
then place `install-group-applications.php` inside `dvconnect-app`, beside `artisan`.
In PowerShell:

```powershell
cd "C:\Users\Jefferson Gallardo\Downloads\dvconnect-laravel\dvconnect-app"
php install-group-applications.php
$env:PHP_CLI_SERVER_WORKERS="1"
php artisan serve --no-reload
```

Refresh the site with Ctrl+F5. Use this installer for this update. Do not run
older account/reset/design installers afterward. Existing records, owner login,
reservation payments and valid account setup tokens are retained. This update
adds database structures; it never resets or seeds your database. SQLite gets
an automatic consistent database snapshot; export MySQL/MariaDB yourself first.

## Application form

Choose Individual for one person, or Group and the total number of occupants,
including the representative. One person card appears for every occupant.
Person 1 is the Primary Applicant; all others are Group Members. Each card has:

- Full Name
- Contact Number
- Email Address (a separate email for each person)
- Emergency Contact

The move-in date and optional message apply to the entire group. Changing the
count hides unused cards and excludes them from submission, while retaining
what you typed if you increase the count again. JavaScript is needed for the
interactive person cards. Validation errors restore the submitted member details.

The count cannot exceed the unit's remaining capacity. Both the browser and the
server check the count; changing hidden/request values cannot exceed capacity.
Duplicate member emails and emails belonging to existing accounts are rejected
rather than overwriting another tenant's account.

## One reservation and one downpayment

Only the representative completes and submits the application and downpayment.
The owner's configured reservation downpayment amount is charged once for the
reservation, not multiplied by the number of people. Cash/GCash verification,
reference, private proof and Pending/Completed/Cancelled statuses still use the
existing reservation flow. All saved members appear in the owner's Reservation
Details page. Confirmation holds enough places for the whole group.

## Separate tenant accounts and rent shares

After confirming the downpayment, the owner opens Create Tenant Accounts. Every
member's details are prefilled. Send as an Email creates one tenant account and
one unit assignment per person, and sends an individual setup link to each own
email. A group of four results in four accounts in the same unit, not one shared
login. Everyone chooses a separate password using their own one-use setup link.

As requested, the total unit rent is split equally among the members in centavos.
For example, ₱4,000 split four ways is ₱1,000 each. If a centavo cannot be divided
equally, the first members receive one extra centavo so all shares still add up
to exactly the total unit rent. Existing tenants' agreed rent is not recalculated.
Future bills still use your existing owner billing flow; this update does not
create monthly bills or apply the reservation downpayment as a rent credit.

No member is created until the entire group passes validation. A failed group
creation rolls back the whole group's new accounts/assignments. If an email
fails after the group was created, retrying reuses the accounts and assignments
and sends only missing/expired group invitations. Successful links stay valid.
The owner can also resend one person's setup email; this replaces only that
person's link and has a one-minute resend interval. Activated accounts are not
reset when another group member retries setup.

The previous SMTP configuration requirement is unchanged. This update does not
fix Gmail credentials or send real emails during automated tests. Existing
reservation/invitation pages remain compatible for individual applicants.

## Verification and limits

67 automated tests passed with 773 assertions. Tests cover the four-person application/payment/account flow, independent
password setup and tenant access, precise rent shares, invalid member counts,
duplicate emails, full-group capacity holds, cancellation, email failure/retry,
legacy record migration and preserving valid old setup links. DOM checks use the
actual Blade output to verify card count changes, form submission fields and
preservation of entered values. Browser visual rendering and external SMTP
message delivery are not verified in this environment.
