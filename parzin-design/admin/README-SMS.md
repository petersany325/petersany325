# درگاه نیازپرداز

کلید را در `admin/sms.html` بگذارید یا در فرم امن Cursor برای `NIAZPARDAZ_API_KEY` و `NIAZPARDAZ_FROM_NUMBER`.

فایل سرور: `server/sms-config.json` (در git نیست). نمونه: `server/sms-config.example.json`.

ارسال لینک نصب: `POST server/sms.php?action=send-install` با `{ "phone": "09…", "url": "https://…" }`.
