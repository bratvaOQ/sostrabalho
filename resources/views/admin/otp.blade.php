<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verificação · SOS Trabalho</title><style>body{font:16px system-ui;background:#f0f4ff;display:grid;place-items:center;min-height:100vh;margin:0;color:#17233b}.box{background:white;padding:30px;border-radius:18px;width:min(420px,92vw)}h1{color:#1e3f7a}label{display:block;margin:14px 0 6px}input{width:100%;padding:14px;border:1px solid #ccd6e8;border-radius:9px;box-sizing:border-box;letter-spacing:8px;font-size:24px;text-align:center}button{margin-top:18px;background:#2e58a4;color:white;border:0;border-radius:9px;padding:12px;width:100%;font-weight:700}.err{color:#b42318}</style>
<div class="box"><h1>Verificação em duas etapas</h1><p>Abra seu aplicativo autenticador e informe o código de 6 dígitos. O código muda a cada 30 segundos.</p>
@if(app()->environment('local') && is_string(config('services.sos_admin_demo_totp_code')) && preg_match('/^\d{6}$/', config('services.sos_admin_demo_totp_code')) === 1)<p><strong>Código local de apresentação: {{ config('services.sos_admin_demo_totp_code') }}</strong></p>@endif
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('admin.otp.verify') }}">@csrf
<label>Código de segurança</label><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
<button>Verificar e entrar</button></form></div></html>
