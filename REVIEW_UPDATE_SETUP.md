# DVConnect review update

## Install and publish

This update contains all website revisions requested on November 27, including
tenant messaging enabled as confirmed and utilities split among active tenants.
It adds a migration; it never runs migrate:fresh, resets data, reseeds accounts,
or changes .env or existing passwords. A consistent SQLite backup and backups
of changed files are saved privately before installation.

Stop the local artisan server with Ctrl+C before installing. Place
install-review-update.php inside the complete dvconnect-app beside artisan:

```powershell
cd "C:\Users\Jefferson Gallardo\Downloads\dvconnect-laravel\dvconnect-app"
php install-review-update.php
git add .
git commit -m "Apply unit billing and management revisions"
git push origin main
```

Do not push if the installer reports an error. Keep its backup and send the
error text without .env values or passwords. No database reset is needed.
Wait for Render to show Live for the latest commit, then reload the website.
The existing Docker startup runs the added migration online. No paid services
or new environment secrets are needed. Free Render storage remains disposable:
online records and photos may reset when redeployed. Test with fake data.

This combined update replaces the need to rerun old design, group, capacity or
message installers. Those old installers are guarded after this revision so
they do not undo the newer forms/controllers. Use this latest installer again
when applying this revision to another copy of the same Laravel app.

## Unit changes

- Add Unit rather than Upload Unit; visible labels use Unit, not Room.
- Unit number is a positive whole number (1-999999) and must be unique. Existing
  recognizable numbers are backfilled without deleting or renumbering records.
  If a legacy unit has no valid number, assign one through Edit Unit.
- Amenities are checkboxes: Bed, Drawers, Chairs, Tables, Aircon, Electric Fan,
  Closet, Private Bathroom, Kitchen, Wi-Fi and Parking. Existing legacy amenities
  remain available in that unit's edit form.
- Capacity remains 1-12. A larger existing legacy capacity may be retained.
- Available slots are remaining / capacity, such as 3/8 when five places are
  assigned or held by completed reservations. Pending applications do not hold
  slots. Manual occupied/unavailable unit status still controls reservations.

## Billing and payment workflow

Open Utilities & Expenses > Unit Utility Charges > Issue Unit Utilities (also
available in Rental Payments). Choose the unit, month and due date, then input
water and electricity amounts based on actual consumption. The preview totals
them; the server calculates the saved amounts and exact centavo allocations.
Only tenants active at issuance receive a share; future/ended assignments are
excluded. One unit/month can be issued once, so check the amounts before saving.
Use the utility list to review what was issued. Unit pages show the latest
recorded total/month; each tenant bill shows their water/electricity share.

Owner utility expenses are recorded separately with one Water & Electricity
expense form. Enter the two components; their total is calculated server-side.
Issuing tenant utility bills does not automatically duplicate an owner expense.
Historical separate water/electricity records remain visible for audit.

Record Cash Payment now requires a unit first, then shows only eligible bills
for that unit. Choosing a bill fills its outstanding balance; partial cash is
allowed. The server rejects mismatched units, pending payment conflicts and
amounts exceeding the balance. The old received-cash checkbox is removed.
A Payment Coverage / Notes field captures the agreed purpose. Deposit bills
require this note; describe damages/maintenance coverage and exclusions rather
than assuming a universal contract. Reservation confirmation also accepts a
coverage note and no longer displays the reference number. GCash payment proof
and reference capture remain part of the payment submission workflow.

## Operations and communication

- New maintenance requests omit Wi-Fi Issue; historical records remain.
- Pending requests offer In Progress and Resolved. In Progress offers Resolved.
  Resolved offers Reopen Request, returning it to Pending and clearing its date.
  Legacy Scheduled requests can progress or resolve. Invalid state changes are
  blocked server-side, even if someone submits a forged form.
- Announcements use dated cards with audience information and readable layouts.
- Guest Message Owner asks for a name and message, not an email address.
- Tenant Message Owner is enabled in the sidebar. Messages belong to the tenant
  account and can be reopened after signing in on another session. Other tenants
  cannot read them. Guest conversations stay private to the original browser.

## Daily records and report generation

Today’s Sales & Collections is available on the owner Dashboard. Rental Payments
and Reports also link to Daily Collections. Receipts are obtained automatically
from confirmed records, so there is no second sales entry to double count.
Filter by dates, unit and category; click Generate Report, Download CSV or
Print / Save PDF. The annual rental report links to detailed rental receipts.

Only confirmed cash/GCash bill payments are counted by paid date. Completed
reservation downpayments are counted by confirmation date and listed separately.
Pending/rejected payments are excluded. Deposits and downpayments are separate
categories, not rental income. Totals describe receipts, not full accrual accounts.

## Verification and acceptance

Automated checks cover unit numbers/amenities, exact shared utilities and unique
unit/month issuance, matched-unit cash recording and deposit notes, maintenance
transitions, private tenant chat, combined expenses and report/CSV totals. The
existing reservation, account and payment tests remain in the full suite.
Finance JavaScript previews and the 10-page documentation were checked locally.
A real browser executable was unavailable in the work environment, so test the
updated pages after Render deployment. No live owner messages or real payments
were sent by this update.

For the next review: add a numeric unit, choose amenities and capacity; confirm
remaining slots; assign active test tenants; issue one combined utility month;
review each share; record cash against the correct unit; generate daily/rental
reports and CSV; check each maintenance state; publish an announcement; send a
guest message without email and a tenant message after signing in.

The documentation is supplied separately as Word and printable PDF, from cover
page through ERD. Fill in the blank school/course/member/adviser fields and apply
any required school template before submitting the hard copy.
