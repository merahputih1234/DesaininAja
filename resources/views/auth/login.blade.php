<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk – DesaininAja</title>
    <style>
        *{box-sizing:border-box} body{margin:0;font-family:system-ui,Segoe UI,Arial,sans-serif;background:#0f1f3d;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px}
        .card{background:#fff;width:100%;max-width:380px;border-radius:14px;padding:28px;box-shadow:0 10px 30px rgba(0,0,0,.3)}
        h1{margin:0 0 4px;color:#0f1f3d;font-size:22px} p{margin:0 0 20px;color:#6b7280;font-size:14px}
        label{display:block;font-size:13px;color:#374151;margin:12px 0 4px}
        input[type=email],input[type=password]{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px}
        input:focus{outline:2px solid #06b6d4;border-color:#06b6d4}
        button{width:100%;margin-top:18px;padding:11px;border:0;border-radius:8px;background:#06b6d4;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
        .err{background:#fef2f2;color:#b91c1c;padding:9px 12px;border-radius:8px;font-size:13px;margin-bottom:6px}
        .chk{display:flex;gap:8px;align-items:center;margin-top:12px;font-size:13px;color:#374151}
    </style>
</head>
<body>
<div class="card">
    <h1>DesaininAja</h1>
    <p>Masuk ke sistem internal</p>
    @if ($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required>
        <label class="chk"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button type="submit">Masuk</button>
    </form>
</div>
</body>
</html>
