# Admin unit capacity dropdown (1-12 tenants)

Number of Pax in Upload Unit and Edit Unit is now a Number of Pax (Maximum Tenants)
dropdown: 1 Tenant, 2 Tenants, through 12 Tenants. The saved capacity controls
how many occupants guests can choose in the rental application. Existing active
occupants and confirmed reservations still reduce the available places.

## Apply and publish

Put install-unit-capacity.php in the complete dvconnect-app folder beside artisan:

```powershell
cd "C:\Users\Jefferson Gallardo\Downloads\dvconnect-laravel\dvconnect-app"
php install-unit-capacity.php
git add .
git commit -m "Add 1-12 tenant capacity dropdown"
git push origin main
```

Wait for Render to show Live for that commit and reload the page. If no deployment
starts, choose Manual Deploy > Deploy latest commit.

## Use it

Owner: Upload Unit > Number of Pax (Maximum Tenants) > select 1-12 > Upload Unit.
For an existing unit, go to Unit Management > Edit, choose a capacity and Save
Changes. A saved 12-person vacant unit lets the guest choose up to 12 occupants;
a 2-person unit still offers only 1-2. No existing unit is automatically enlarged.
The dropdown sets capacity; it does not create or assign tenant accounts.

No database migration or reset is needed. The installer backs up the two changed
files privately and preserves local .env, database, account passwords and photos.
Existing units over 12 retain their current capacity option so unrelated edits
do not force a capacity reduction. Occupancy/reservation checks still prevent
reducing capacity below existing assignments/confirmed reservations. Render Free
may lose its disposable online data on redeploy, as with other deployments.

Verified: create/save capacity 1 and 12, edit selection, guest choices up to 12,
invalid new capacities rejected, legacy values preserved; existing 76 Laravel
tests pass. Live behavior still needs checking after the user pushes/deploys.
