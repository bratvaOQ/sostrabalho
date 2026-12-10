<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · SOS Trabalho</title><style>body{font:16px system-ui;background:#f0f4ff;display:grid;place-items:center;min-height:100vh;margin:0;color:#17233b}.box{background:white;padding:30px;border-radius:18px;width:min(420px,92vw);box-shadow:0 12px 40px #1e3f7a18}h1{color:#1e3f7a}label{display:block;margin:14px 0 6px}input{width:100%;padding:12px;border:1px solid #ccd6e8;border-radius:9px;box-sizing:border-box}button{margin-top:18px;background:#2e58a4;color:white;border:0;border-radius:9px;padding:12px;width:100%;font-weight:700}.err{color:#b42318}</style>
<div class="box"><h1>SOS Trabalho</h1><p>Acesso administrativo</p>
@if(session('status'))<p>{{ session('status') }}</p>@endif
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('admin.login.password') }}">@csrf
<label>E-mail administrativo</label><input name="email" type="email" required autocomplete="username" value="{{ old('email') }}">
<label>Senha</label><input name="password" type="password" required autocomplete="current-password">
<button>Continuar para verificação</button></form></div></html>
