@extends('admin.layout')
@section('title','Administradores')
@section('content')
<h1>Administradores</h1>
@if(session('new_admin_setup'))
<div class="alert"><strong>Conta criada. Configure o autenticador agora.</strong><br>
E-mail: {{ session('new_admin_setup.email') }}<br>
Segredo TOTP (exibido uma única vez): <code>{{ session('new_admin_setup.secret') }}</code><br>
URI de configuração: <code style="overflow-wrap:anywhere">{{ session('new_admin_setup.uri') }}</code><br>
Adicione esse segredo manualmente no Google Authenticator ou Microsoft Authenticator. Depois de sair desta página, ele não será exibido novamente.
</div>
@endif
<div class="card"><h2>Criar administrador</h2><form method="POST" action="{{ route('admin.admins.create') }}">@csrf
<label>Nome</label><input name="name" required maxlength="1000">
<label>E-mail</label><input name="email" type="email" required>
<label>Senha inicial (mínimo 12 caracteres)</label><input name="password" type="password" required minlength="12">
<label>Confirme a senha</label><input name="password_confirmation" type="password" required minlength="12">
<label>Nível de acesso</label><select name="role"><option value="admin">Administrador</option><option value="superadmin">Superadministrador</option></select>
<button style="margin-top:14px">Criar conta e gerar código individual</button></form></div>
<div class="card"><h2>Contas administrativas</h2><table><thead><tr><th>Nome</th><th>E-mail</th><th>Nível</th><th>Status</th><th>Ação</th></tr></thead><tbody>
@foreach($admins as $a)<tr><td>{{ $a->name }}</td><td>{{ $a->email }}</td><td>{{ $a->role }}</td><td>{{ $a->is_suspended ? 'Suspenso' : 'Ativo' }}</td><td>@if($a->id !== auth()->id())<form method="POST" action="{{ route('admin.admins.revoke',$a) }}" onsubmit="return confirm('Remover a permissão administrativa desta conta?')">@csrf @method('DELETE')<button class="btn-danger">Revogar acesso</button></form>@else<span class="muted">Sua conta</span>@endif</td></tr>@endforeach
</tbody></table></div>
@endsection
