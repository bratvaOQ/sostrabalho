@extends('admin.layout')
@section('title','Auditoria administrativa')
@section('content')
<h1>Histórico de ações</h1>
<div class="card" style="overflow:auto">
<table><thead><tr><th>Data</th><th>Administrador</th><th>Ação</th><th>Alvo</th><th>Detalhes</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $log)
<tr><td>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') }}</td><td>{{ $log->admin_name ?? 'Conta removida' }}<br><small>{{ $log->admin_email }}</small></td><td>{{ str_replace('_',' ',$log->action) }}</td><td>{{ $log->target_type }} #{{ $log->target_id }}</td><td>{{ $log->details ?? '—' }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
@empty<tr><td colspan="6">Nenhuma ação registrada.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $logs->links() }}</div>
@endsection
