<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} – DesaininAja</title>
    <style>
        body{margin:0;font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f3f4f6;color:#111827}
        header{background:#0f1f3d;color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px}
        header a{color:#a5f3fc;font-size:14px;text-decoration:none;margin-right:12px}
        main{max-width:720px;margin:32px auto;padding:0 16px}
        .box{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
        .tag{display:inline-block;background:#cffafe;color:#155e75;padding:2px 10px;border-radius:999px;font-size:13px}
        .ok{background:#ecfdf5;color:#065f46;padding:9px 12px;border-radius:8px;font-size:14px;margin-bottom:12px}
        button{padding:8px 14px;border:0;border-radius:8px;background:#06b6d4;color:#fff;cursor:pointer}
    </style>
</head>
<body>
<header>
    <strong>DesaininAja</strong>
    <div style="display:flex;align-items:center">
        <a href="{{ route('password.edit') }}">Ganti kata sandi</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
    </div>
</header>
<main>
    <div class="box">
        @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
        <h2>{{ $title }}</h2>
        <p>Halo, <strong>{{ auth()->user()->name }}</strong>
           <span class="tag">{{ auth()->user()->role->label }}</span></p>
        <p>Login berhasil. Halaman ini hanya placeholder; isi dashboard dibangun di tahap berikutnya.</p>
    </div>
</main>
</body>
</html>
