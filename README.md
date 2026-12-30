# Recover Cart Sales v4.1.0 — combined zenX update

An update to the original **Recover Cart Sales** (JM Ivler / Aalst /
willross / Lane Roathe / iChoze / swguy, GPL) that combines it with the
zenX Abandoned Cart automatic reminders into **one encapsulated plugin**
for Zen Cart 2.0.0–2.2.3.

Admin: **Customers > Recover Cart Sales**, with three tabs:

- **Abandoned Carts** — the original manual tool: abandoned-cart list for
  the last N days, contacted / matched-order / current-customer
  highlighting, product attributes, cart and grand totals, bulk manual
  email with subject + HTML/text PS message, Set Contacted, Delete cart.
  Configuration remains **Configuration > Configure RCS** (`RCS_*`).
- **Automatic Reminders** — reminder sequence (first delay, second/third
  intervals, maximum reminders 1–3, maximum cart age, maximum per run,
  daily send time/timezone), editable subject/body templates with
  placeholders `{first_name} {last_name} {store_name} {items} {cart_url}
  {coupon_code} {coupon_text} {store_address} {unsubscribe_url}`,
  optional existing coupon, sender/reply-to, test send, **dry-run
  recipient list**, and an **owner approval gate**: automatic sending
  stays off until a dry run with the exact current settings is reviewed
  and approved; changing sending settings turns it off again.
- **Results** — the original Recovered Sales Results report
  (**Reports > Recovered Sales Results** opens this tab).

Shared behavior:

- Registered customers only (`customers_basket`); guest carts have no
  saved email and are not covered.
- Opt-outs (signed unsubscribe link, STOP replies added in admin) are
  honored by **both** manual and automatic sends.
- Manual sends mark the customer contacted (`scart`) and are recorded in
  the shared send history; automatic sends also update `scart`, so the
  manual list and Results report stay in sync.
- Automatic reminders skip guests/POS guest, invalid emails, opt-outs,
  and anyone who ordered since the basket date.
- Delete / Set Contacted / manual send are POST + security token;
  customer/product output is escaped.
- `RCS_SKIP_MATCHED_CARTS`, `RCS_CHECK_SESSIONS`, and
  `RCS_CARTS_MATCH_ALL_DATES` are honored as documented in Configure RCS.

## Install (fresh store)

1. Copy `JnsRecoverCartSales/v4.1.0/` into
   `zc_plugins/JnsRecoverCartSales/v4.1.0/` (encapsulated plugin; do not
   copy its trees into the webroot).
2. Copy `email/email_template_recover_cart_sales.html` from this package
   into your store's `email/` folder (manual-email HTML template).
3. Admin > Modules > Plugin Manager > install **Recover Cart Sales**.
4. Customers > Recover Cart Sales: review the cart list; on the
   Automatic Reminders tab review settings, send a test, dry-run, and
   approve only when the recipient list looks right. Automatic sending
   starts **off and unapproved**.
5. Schedule the hourly cron (adjust user, PHP path, store path, log):

   ```cron
   5 * * * * www-data /usr/bin/php /path/to/store/zc_plugins/JnsRecoverCartSales/v4.1.3/cron/recover_cart_sales_cron.php --auto >> /path/to/private/recover-cart-sales.log 2>&1
   ```

   The runner only sends when the plugin is enabled, automatic sending
   is enabled + approved for the exact current settings, and the store's
   global `SEND_EMAILS` is `true`. No flag = dry run (sends nothing);
   `--send` sends now with all gates applied.

## Upgrade from classic Recover Cart Sales (≤ v4.0.10)

Existing `RCS_*` settings, the `scart` contacted history, and the
Configure RCS group are preserved — the installer only adds missing
settings and never wipes configuration. After installing this plugin,
**remove the classic webroot files** so the encapsulated pages load:

- `YOUR_ADMIN/recover_cart_sales.php`
- `YOUR_ADMIN/stats_recover_cart_sales.php`
- `YOUR_ADMIN/includes/extra_datafiles/recover_cart_filenames.php`
- `YOUR_ADMIN/includes/functions/extra_functions/install_rcs.php`
- `YOUR_ADMIN/includes/languages/english/lang.recover_cart_sales.php`
- `YOUR_ADMIN/includes/languages/english/lang.stats_recover_cart_sales.php`
- `YOUR_ADMIN/includes/languages/english/extra_definitions/lang.recover_cart.php`

Keep `email/email_template_recover_cart_sales.html` in the store `email/`
folder (or copy the one from this package).

## Upgrade / migration from zenX Abandoned Cart v1.0.0

Do **not** uninstall zenX Abandoned Cart first — uninstalling deletes its
settings. Instead:

1. Install this plugin (Plugin Manager). Settings, reminder tracking,
   opt-outs, history, and approval state carry over; its menu entry and
   plugin registration are retired automatically, and its settings move
   into the single Recover Cart Sales configuration group.
2. Delete the old `zc_plugins/JnsAbandonedCart/` folder.
3. Update the cron path to
   `zc_plugins/JnsRecoverCartSales/v4.1.1/cron/recover_cart_sales_cron.php`.

## Upgrade this plugin

Replace `zc_plugins/JnsRecoverCartSales/` with the new version folder,
run the Plugin Manager upgrade, and update the cron path if the version
changed. Settings, tracking, opt-outs, and history are preserved.

## Uninstall

Plugin Manager > uninstall **Recover Cart Sales**, and remove the cron
entry. This removes the menu entries and all `RCS_*` /
`ZENX_ABANDONED_CART_*` settings. Tables are **kept** so a reinstall does
not re-email people or lose opt-outs/contacted history.

## Purge (delete all plugin data)

After uninstalling, run (adjust `DB_PREFIX` if your store uses one):

```sql
DROP TABLE IF EXISTS scart;
DROP TABLE IF EXISTS zenx_abandoned_cart_reminders;
DROP TABLE IF EXISTS zenx_abandoned_cart_optouts;
DROP TABLE IF EXISTS zenx_abandoned_cart_history;
DELETE FROM configuration_group WHERE configuration_group_title = 'Recover Cart Sales';
```

## External services

None. Email is sent through the store (manual: Zen Cart `zen_mail`;
automatic: PHP `mail()` with the configured sender/reply-to). No data
leaves the store except the reminder emails themselves.

## License

GPL-2.0. See `LICENSE`. Original Recover Cart Sales copyright JM Ivler
and contributors; zenX update by JNS Flooring and Supplies.


## Send-history auto-delete

Settings include **Auto-delete send history older than (days)**, default 14; set 0 to turn it off. Cleanup runs when the admin page loads and on the hourly cron, deletes only send-history/email-log rows older than that many days (never customer carts, reminder tracking, or opt-outs), and records the last cleanup time and deleted count in settings.


## v4.1.3 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
