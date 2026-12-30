# Recover Cart Sales — Instructions

**Compatibility:** Zen Cart 2.0.0–2.2.3 (v4.1.2, 2026-12-23). Zen Cart 2.0.0-2.2.3 compatibility: executeUpgrade signature compatible with 2.0.0/2.0.1 installer base; configuration key helpers wrapped for 2.0.0.

## Where

Admin > **Customers > Recover Cart Sales** (three tabs).
Settings: **Configuration > Configure RCS** plus the Automatic Reminders tab.
Report: **Reports > Recovered Sales Results**.

## Abandoned Carts tab (manual)

1. Set "Show for last N days" and click Go.
2. Rows are color-coded: uncontacted, contacted (pink), matched order
   (green). "Safe" carts are pre-checked per Configure RCS settings;
   opted-out customers cannot be checked and are always skipped.
3. Edit the subject and PS message if wanted, then **Send Email** to the
   checked customers. They are marked contacted and the send is recorded
   in Send history.
4. **Set Contacted** marks a customer without emailing; **Delete**
   removes that customer's saved cart.

## Automatic Reminders tab

Automatic sending starts **OFF**. Nothing emails customers until you
dry-run, review the recipient list, and approve.

1. **Settings** — sequence delays, maximum reminders, ignore carts older
   than, maximum per run, send time + timezone, sender/reply-to, store
   address, optional existing coupon, email templates 1–3.
2. **Test email** — send reminder 1/2/3 to yourself first.
3. **Dry run** — shows exactly who would be emailed, their items, and a
   preview. Nobody is emailed.
4. **Approve & enable** — tick the box and enable. Reminders then send
   once a day at/after the send time via the hourly cron.
5. **Pause** stops automatic sending anytime. Changing any sending
   setting turns it off until a new dry run is approved — on purpose.
6. **Opt-outs** — every email has an unsubscribe link; add STOP replies
   here. Opt-outs also block manual sends.
7. **Send history** — automatic, manual, test, and failed sends.

## Results tab

Recovered-sales report: customers contacted in the date range who then
ordered, with order date/status/amount and recovery percentage.

## Install / upgrade / migration / uninstall / purge

See `README.md` in this package, including migrating from classic
Recover Cart Sales and from zenX Abandoned Cart (do not uninstall the
latter first), the hourly cron line, and purge SQL. External services:
none.


## Send-history auto-delete

Settings include **Auto-delete send history older than (days)**, default 14; set 0 to turn it off. Cleanup runs when the admin page loads and on the hourly cron, deletes only send-history/email-log rows older than that many days (never customer carts, reminder tracking, or opt-outs), and records the last cleanup time and deleted count in settings.


## v4.1.3 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
