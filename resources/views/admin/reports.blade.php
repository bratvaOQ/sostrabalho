@extends('admin.layout')
@section('title', 'Denúncias')
@section('content')
<style>
    .report-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
    .report-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:15px 0}
    .report-meta>div{padding:12px;border-radius:11px;background:#f6f8fd;overflow-wrap:anywhere}
    .report-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:12px;margin-top:14px}
    .action-box{padding:14px;border:1px solid #e2e8f4;border-radius:12px;background:#fff}
    .action-box h3{font-size:15px;margin:0 0 8px;color:#1e3f7a}
    .action-box p{font-size:13px;line-height:1.45;color:#66738d;margin:0 0 8px}
    .action-box textarea{min-height:76px;resize:vertical;margin-bottom:8px}
    .danger-note{color:#b42318!important}
</style>

<h1>Central de denúncias</h1>
<div class="card">
    <p class="muted">Aqui você pode agir sobre a conta ou o anúncio denunciado. Avisos e mudanças de status são enviados aos envolvidos e registrados na auditoria. Suspensões podem ser revertidas.</p>
</div>

@forelse($denuncias as $d)
    <article class="card">
        <div class="report-head">
            <div>
                <h2>Denúncia #{{ $d->id }}</h2>
                <span class="badge">{{ str_replace('_', ' ', $d->status) }}</span>
                <p class="muted" style="margin:8px 0 0">{{ $d->motivo }} · {{ $d->created_at }}</p>
            </div>
            <div class="muted">Denunciante: <strong>{{ $d->denunciante ?? 'Conta removida' }}</strong><br>{{ $d->email_denunciante ?? '' }}</div>
        </div>

        <div class="report-meta">
            <div><small>Conta envolvida</small><br><strong>{{ $d->nome_alvo ?? 'Não identificada' }}</strong><br><small>{{ $d->email_alvo ?? '' }}</small>@if($d->alvo_usuario_id)<br><span class="badge">{{ $d->alvo_suspenso ? 'Conta suspensa' : 'Conta ativa' }}</span>@endif</div>
            <div><small>Anúncio relacionado</small><br><strong>{{ $d->titulo_vaga ?? 'Nenhum anúncio vinculado' }}</strong>@if($d->vaga_id)<br><small>#{{ $d->vaga_id }}</small>@endif</div>
            <div><small>Relato</small><br>{{ $d->descricao ?: 'Sem detalhes adicionais.' }}</div>
        </div>

        <div class="report-actions">
            <section class="action-box">
                <h3>Atualizar denúncia</h3>
                <form method="POST" action="{{ route('admin.reports.update', $d->id) }}">
                    @csrf @method('PATCH')
                    <label>Status</label>
                    <select name="status" required>
                        <option value="pendente" @selected($d->status === 'pendente')>Pendente</option>
                        <option value="em_analise" @selected($d->status === 'em_analise')>Em análise</option>
                        <option value="resolvida" @selected($d->status === 'resolvida')>Resolvida</option>
                        <option value="improcedente" @selected($d->status === 'improcedente')>Improcedente</option>
                    </select>
                    <label>Observação para o denunciante (opcional)</label>
                    <textarea name="observacao" maxlength="500" placeholder="Explique o resultado da análise"></textarea>
                    <button>Salvar e notificar</button>
                </form>
            </section>

            @if($d->alvo_usuario_id && !in_array($d->alvo_role, ['admin', 'superadmin'], true))
                <section class="action-box">
                    <h3>Enviar aviso à pessoa ou empresa</h3>
                    <p>O aviso aparecerá nas notificações da conta envolvida.</p>
                    <form method="POST" action="{{ route('admin.reports.warn', $d->id) }}">
                        @csrf
                        <textarea name="message" minlength="10" maxlength="500" required placeholder="Escreva o que precisa ser corrigido e as regras aplicáveis."></textarea>
                        <button>Enviar aviso</button>
                    </form>
                </section>

                <section class="action-box">
                    <h3>{{ $d->alvo_suspenso ? 'Reativar conta' : 'Suspender conta' }}</h3>
                    <p>{{ $d->alvo_suspenso ? 'Libera novamente o acesso da conta.' : 'Bloqueia o acesso e invalida sessões e tokens ativos. A ação pode ser revertida.' }}</p>
                    <form method="POST" action="{{ route('admin.reports.account', $d->id) }}" onsubmit="return confirm('{{ $d->alvo_suspenso ? 'Reativar esta conta?' : 'Suspender esta conta após análise?' }}')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="acao" value="{{ $d->alvo_suspenso ? 'reativar' : 'suspender' }}">
                        <textarea name="motivo" minlength="5" maxlength="500" required placeholder="Registre o motivo para o histórico e para notificar a conta."></textarea>
                        <button class="{{ $d->alvo_suspenso ? '' : 'btn-danger' }}">{{ $d->alvo_suspenso ? 'Reativar conta' : 'Suspender conta' }}</button>
                    </form>
                </section>
            @endif

            @if($d->vaga_id && $d->titulo_vaga)
                <section class="action-box">
                    <h3>Remover anúncio denunciado</h3>
                    <p class="danger-note">Remove a vaga e dados dependentes, avisa o anunciante e o denunciante e resolve esta denúncia. A remoção não pode ser desfeita.</p>
                    <form method="POST" action="{{ route('admin.reports.vacancy.remove', $d->id) }}" onsubmit="return confirm('Remover a vaga denunciada e notificar os envolvidos? Esta ação não pode ser desfeita.')">
                        @csrf @method('DELETE')
                        <button class="btn-danger">Remover vaga e concluir denúncia</button>
                    </form>
                </section>
            @endif
        </div>
    </article>
@empty
    <div class="card">Nenhuma denúncia recebida.</div>
@endforelse

<div class="pagination">{{ $denuncias->links() }}</div>
@endsection
