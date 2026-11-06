<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('kode') · Prima Presence</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #F4F7FB; color: #182536; font: 14px/20px system-ui, sans-serif; padding: 16px; box-sizing: border-box; }
        main { max-width: 400px; background: #fff; border: 1px solid #E0E7F0; border-radius: 12px; padding: 24px; text-align: center; }
        h1 { margin: 0 0 8px; color: #09264B; font-size: 24px; line-height: 32px; }
        p { margin: 0 0 16px; color: #5B6B80; }
        a { display: inline-block; padding: 12px 16px; background: #1457A6; color: #fff; border-radius: 8px; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <a href="{{ url('/') }}">Kembali ke halaman awal</a>
    </main>
</body>
</html>
