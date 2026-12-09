<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title','Administração') · SOS Trabalho</title>
<style>
:root{--blue:#2e58a4;--navy:#1e3f7a;--bg:#f0f4ff;--ink:#17233b;--muted:#66738d;--line:#e2e8f4;--white:#fff;--red:#b42318;--green:#167647}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px Inter,system-ui,Segoe UI,sans-serif}
header{background:var(--navy);color:white;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
header strong{font-size:19px}nav{display:flex;gap:8px;flex-wrap:wrap}nav a,nav button{color:white;background:#ffffff18;border:1px solid #ffffff30;padding:9px 12px;border-radius:9px;text-decoration:none;font:inherit;cursor:pointer}
main{max-width:1180px;margin:28px auto;padding:0 18px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}
.card{background:white;border:1px solid var(--line);border-radius:16px;padding:18px;box-shadow:0 5px 18px #1e3f7a0a;margin-bottom:15px}
.stat{font-size:30px;font-weight:750;color:var(--blue);margin-top:6px}
h1{font-size:26px;margin:0 0 18px}h2{font-size:18px;margin:0 0 14px}
small,.muted{color:var(--muted)}label{display:block;font-weight:600;margin:12px 0 6px}
input,select,textarea{width:100%;padding:11px 12px;border:1px solid #cbd5e5;border-radius:9px;background:#fff;font:inherit}
button,.btn{display:inline-block;border:0;border-radius:9px;background:var(--blue);color:white;padding:10px 14px;font:inherit;text-decoration:none;cursor:pointer}
.btn-danger{background:var(--red)}.btn-light{background:#e8efff;color:var(--navy)}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:11px 9px;border-bottom:1px solid var(--line);vertical-align:top}th{color:var(--muted);font-size:13px}
.alert{padding:12px 14px;border-radius:10px;background:#e8f7ee;color:var(--green);margin-bottom:14px}.error{background:#fff0ef;color:var(--red)}
.badge{padding:4px 8px;border-radius:99px;background:#e8efff;color:var(--navy);font-size:12px}
.actions{display:flex;gap:8px;flex-wrap:wrap}.pagination{margin:16px 0}
@media(max-width:650px){header{padding:14px}main{margin:18px auto}table{font-size:13px}th,td{padding:8px 5px}}
</style>
</head>
<body>
<header>
<strong>SOS Trabalho <span style="font-weight:400;opacity:.8">/ Administração</span></strong>
<nav>
<a href="{{ route('admin.dashboard') }}">Painel</a>
<a href="{{ route('admin.users') }}">Usuários</a>
<a href="{{ route('admin.vacancies') }}">Vagas</a>
<a href="{{ route('admin.reports') }}">Denúncias</a>
<a href="{{ route('admin.audit') }}">Auditoria</a>
@if(auth()->user()->ehSuperAdmin())<a href="{{ route('admin.admins') }}">Administradores</a>@endif
<form method="POST" action="{{ route('admin.logout') }}">@csrf<button>Sair</button></form>
</nav>
</header>
<main>
@if(session('success'))<div class="alert">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@yield('content')
</main>
@include('partials.chatbot-widget')
</body>
</html>
