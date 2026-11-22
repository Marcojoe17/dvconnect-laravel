# Free Render testing for DVConnect

This is a disposable online demo, not permanent storage. Free Render can sleep
and discard its SQLite database and uploads. Use fake people and fake receipts.
Never send money based on this demo. Your local app/database is not uploaded or
reset by this patch.

## 1. Apply locally and push

Put `install-free-hosting.php` inside `dvconnect-app`, beside `artisan`:

```powershell
cd "C:\Users\Jefferson Gallardo\Downloads\dvconnect-laravel\dvconnect-app"
php install-free-hosting.php
git add .
git commit -m "Add free Render demo hosting"
git push origin main
```

The installer adds Docker hosting files, a conditional demo provider and a demo
account-link panel. It does not change .env, passwords, unit listings, tenant
records, reservations or payments on your computer. ONLINE_DEMO is false locally
unless you explicitly enable it. Keep this setting off for real/local use.

## 2. Create a free Docker web service

Sign in to the Render account you want to use. Connect its GitHub integration to
`Marcojoe17` and allow `Marcojoe17/dvconnect-laravel`. Create a **Web Service**
from that repository with these settings:

- Branch: `main`
- Language/runtime: `Docker`
- Root directory: leave blank
- Dockerfile path: `./Dockerfile`
- Compute plan: **Free**
- Health check path: `/up`
- Do not add a disk, database, worker, paid workspace upgrade or paid compute.

Before deploying, add these two secret environment variables in Render:

1. **APP_KEY** — generate a new key locally with `php artisan key:generate --show`.
   Copy only the generated `base64:...` value into Render. Do not paste it in chat,
   commit it, or change the existing local .env APP_KEY.
2. **DEMO_ADMIN_PASSWORD** — choose a new password with at least 12 characters.
   This password is for the disposable online owner, not the local owner account.
   Do not paste it in chat or commit it.

Docker already sets production mode, disabled debugging, SQLite, secure/encrypted
sessions, synchronous jobs and log-only email. APP_URL is derived at startup from
the actual Render hostname, so links work on other Wi-Fi networks and mobile data.
If you later use a custom domain, set APP_URL to that complete HTTPS address.

Deploy only after the Render form shows **Free**. Read its final cost summary.
Choose the free Hobby workspace tier if needed, not a paid workspace upgrade.
Render may restrict/suspend services at free usage limits. Review billing/spend
limits if a payment method is attached. No paid resources are created by these files.

## 3. Test on the returned public HTTPS URL

Wait until Render says Live. Use the URL it actually returns; don't guess the
hostname and don't use 127.0.0.1 or the home Wi-Fi IP on other networks.

Owner email: `dvconnect@gmail.com`
Owner password: the **DEMO_ADMIN_PASSWORD** you privately set in Render.

The first cloud startup seeds sample vacant units and a ₱1,000 demo downpayment.
It never copies the computer's SQLite database, owner password, uploaded photos,
SMTP password or tenant records. The cloud owner uses the new password from
Render. Existing cloud owner passwords are not overwritten on ordinary restarts.
Data can disappear when the free instance is restarted/replaced or spins down.

## 4. Test tenant account setup without Gmail SMTP

Free Render blocks the standard SMTP ports used by Gmail. This demo therefore
sends no real email. Never enter your Gmail App Password in this free service.

1. Submit an individual/group application with fake details.
2. Submit a fake Cash downpayment and confirm it as the owner.
3. On Create Tenant Account(s), find **Free Demo: Test Tenant Accounts**.
4. Click **Create Demo Accounts & Setup Links**.
5. Copy each person's private setup URL. Open it on another device or in an
   incognito/private window where you are not logged in as the owner.
6. Set that fake tenant's password and log in to test the tenant portal.

Only the authenticated owner can generate/view these links. Each tenant has a
separate link and account. No email is marked sent. Generating demo links again
invalidates the earlier demo links for accounts that still await setup. Accounts
that finished setup keep their passwords and assignments. This panel and route
do not exist when ONLINE_DEMO is off.

## Verification limits

PHP application logic, conditional demo access, owner-only setup links and the
startup initialization are tested locally. Docker image building and a live
Render deployment need Render access; neither is proven by file preparation.
Do not call the website live until its deployment reports Live and its public
URL has been verified.
