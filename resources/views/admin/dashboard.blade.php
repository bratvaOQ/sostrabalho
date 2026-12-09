@extends('admin.layout')
@section('title','Painel')
@section('content')
<h1>Visão geral</h1>
<div class="grid">
<div class="card"><div class="muted">Usuários cadastrados</div><div class="stat">{{ $usuarios }}</div></div>
<div class="card"><div class="muted">Vagas publicadas</div><div class="stat">{{ $vagas }}</div></div>
<div class="card"><div class="muted">Candidaturas</div><div class="stat">{{ $candidaturas }}</div></div>
<div class="card"><div class="muted">Denúncias pendentes</div><div class="stat">{{ $denunciasPendentes }}</div></div>
</div>
<div class="card"><h2>Atalhos de moderação</h2><div class="actions"><a class="btn" href="{{ route('admin.reports') }}">Analisar denúncias</a><a class="btn btn-light" href="{{ route('admin.users') }}">Gerenciar usuários</a><a class="btn btn-light" href="{{ route('admin.vacancies') }}">Revisar vagas</a></div></div>
<div class="card"><h2>Denúncias recentes</h2>
@if($ultimasDenuncias->isEmpty())<p class="muted">Nenhuma denúncia registrada.</p>@else
<table><thead><tr><th>ID</th><th>Motivo</th><th>Status</th><th>Recebida em</th></tr></thead><tbody>
@foreach($ultimasDenuncias as $d)<tr><td>#{{ $d->id }}</td><td>{{ $d->motivo }}</td><td><span class="badge">{{ $d->status }}</span></td><td>{{ $d->created_at }}</td></tr>@endforeach
</tbody></table>@endif</div>
@endsection
