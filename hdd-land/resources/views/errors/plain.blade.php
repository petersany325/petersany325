<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>پیام سیستم</title>
  <style>
    body{font-family:Tahoma,sans-serif;background:#0b1220;color:#e8eefc;margin:0;display:grid;min-height:100vh;place-items:center}
    .box{max-width:36rem;padding:1.5rem;border:1px solid rgba(255,255,255,.12);border-radius:16px;background:#121a2b}
    a{color:#9ec1ff}
  </style>
</head>
<body>
  <div class="box">
    <p>{{ $message ?? 'مشکلی پیش آمد.' }}</p>
    <p><a href="{{ url('/auth/customer') }}">ورود کاربر</a> · <a href="{{ url('/') }}">صفحه اول</a></p>
  </div>
</body>
</html>
