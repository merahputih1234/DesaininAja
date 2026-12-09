<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ganti kata sandi – DesaininAja</title>
    <style>
        *{box-sizing:border-box} body{margin:0;font-family:system-ui,Segoe UI,Arial,sans-serif;background:#0f1f3d;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px}
        .card{background:#fff;width:100%;max-width:400px;border-radius:14px;padding:28px}
        h1{margin:0 0 4px;color:#0f1f3d;font-size:20px} p{margin:0 0 14px;color:#6b7280;font-size:13px}
        label{display:block;font-size:13px;color:#374151;margin:12px 0 4px}
        input{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px}
        button{width:100%;margin-top:18px;padding:11px;border:0;border-radius:8px;background:#06b6d4;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
        .err{background:#fef2f2;color:#b91c1c;padding:9px 12px;border-radius:8px;font-size:13px;margin-bottom:6px}
        a{color:#0e7490;font-size:13px;display:inline-block;margin-top:14px}
    </style>
</head>
<body>
<div class="card">
    <h1>Ganti kata sandi</h1>
    <p>Minimal 10 karakter, mengandung huruf dan angka.</p>
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <label for="current_password">Kata sandi saat ini</label>
        <input id="current_password" type="password" name="current_password" required>
        <label for="password">Kata sandi baru</label>
        <input id="password" type="password" name="password" required>
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>
        <button type="submit">Simpan</button>
    </form>
    <a href="{{ route(auth()->user()->homeRoute()) }}">&larr; Kembali</a>
</div>
</body>
</html>
