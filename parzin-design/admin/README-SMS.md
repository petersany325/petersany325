# Niazpardaz SMS setup

Live secrets must stay **outside** the web tree.

1. Copy `server/sms-config.example.json` to `~/parzin-sms-data/sms-config.json`
   (or set `PARZIN_SMS_DATA_DIR` to another offline directory and put `sms-config.json` there).
2. Set `admin_token` in that file (or set `PARZIN_SMS_ADMIN_TOKEN` in the environment).
3. Open `admin/sms.html`, enter the admin token, then save API key / sender / staff code.

Do **not** keep a live `server/sms-config.json` or `server/data/sms-config.json`.
Those paths are ignored for loading; any leftover copy is migrated out and removed when `sms.php` runs.
