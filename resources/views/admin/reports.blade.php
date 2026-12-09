@extends('admin.layout')
@section('title','Denúncias')
@section('content')
<h1>Central de denúncias</h1><div class="card"><p class="muted">Analise o contexto antes de tomar uma medida. Toda alteração de status fica registrada no histórico administrativo.</p>
<table><thead><tr><th>Denúncia</th><th>Envolvidos</th><th>Descrição</th><th>Atualizar</th></tr></thead><tbody>
@forelse($denuncias as $d)<tr><td>#{{ $d->id }}<br><span class="badge">{{ $d->status }}</span><br><small>{{ $d->motivo }} · {{ $d->created_at }}</small></td><td>Denunciante: {{ $d->denunciante ?? '—' }}<br>Denunciado: {{ $d->denunciado ?? '—' }}<br>Vaga: {{ $d->vaga_id ?? '—' }}</td><td>{{ $d->descricao ?: 'Sem detalhes adicionais.' }}</td><td><form method="POST" action="{{ route('admin.reports.update',$d->id) }}">@csrf @method('PATCH')<select name="status"><option value="em_analise" @selected($d->status==='em_analise')>Em análise</option><option value="resolvida" @selected($d->status==='resolvida')>Resolvida</option><option value="improcedente" @selected($d->status==='improcedente')>Improcedente</option></select><button style="margin-top:7px">Salvar</button></form></td></tr>
@empty<tr><td colspan="4">Nenhuma denúncia.</td></tr>@endforelse
</tbody></table><div class="pagination">{{ $denuncias->links() }}</div></div>
@endsection
