@extends('admin.layout')
@section('title','Usuários')
@section('content')
<h1>Usuários</h1>
<div class="card"><form method="GET"><label>Buscar por nome ou e-mail</label><input name="q" value="{{ request('q') }}"><button style="margin-top:10px">Buscar</button></form></div>
<div class="card"><table><thead><tr><th>Usuário</th><th>Tipo / função</th><th>Status</th><th>Ação</th></tr></thead><tbody>
@foreach($users as $u)<tr><td><strong>{{ $u->name }}</strong><br><small>{{ $u->email }}</small></td><td>{{ $u->tipo }} · {{ $u->role }}</td><td><span class="badge">{{ $u->is_suspended ? 'Suspenso' : 'Ativo' }}</span></td><td>
@if(!$u->ehAdmin())<form method="POST" action="{{ route('admin.users.suspension',$u) }}">@csrf @method('PATCH')<button class="{{ $u->is_suspended ? 'btn-light' : 'btn-danger' }}">{{ $u->is_suspended ? 'Reativar' : 'Suspender' }}</button></form>@else<span class="muted">Conta administrativa</span>@endif
</td></tr>@endforeach
</tbody></table><div class="pagination">{{ $users->links() }}</div></div>
@endsection
