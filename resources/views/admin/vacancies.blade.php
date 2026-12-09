@extends('admin.layout')
@section('title','Vagas')
@section('content')
<h1>Vagas publicadas</h1><div class="card"><form method="GET"><label>Buscar título</label><input name="q" value="{{ request('q') }}"><button style="margin-top:10px">Buscar</button></form></div>
<div class="card"><table><thead><tr><th>Vaga</th><th>Anunciante</th><th>Local</th><th>Ação</th></tr></thead><tbody>
@forelse($vagas as $v)<tr><td><strong>{{ $v->titulo }}</strong><br><small>#{{ $v->id }}</small></td><td>{{ $v->anunciante ?? 'Conta removida' }}<br><small>{{ $v->email_anunciante }}</small></td><td>{{ $v->cidade ?? '—' }}</td><td><form method="POST" action="{{ route('admin.vacancies.delete',$v->id) }}" onsubmit="return confirm('Remover esta vaga? Esta ação não pode ser desfeita.')">@csrf @method('DELETE')<button class="btn-danger">Remover</button></form></td></tr>
@empty<tr><td colspan="4">Nenhuma vaga encontrada.</td></tr>@endforelse
</tbody></table><div class="pagination">{{ $vagas->links() }}</div></div>
@endsection
