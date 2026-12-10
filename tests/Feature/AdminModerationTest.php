<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function createModerationReport(User $reporter, ?User $target = null, ?int $vacancyId = null): int
{
    return DB::table('denuncias')->insertGetId([
        'denunciante_id' => $reporter->id,
        'usuario_denunciado_id' => $target?->id,
        'vaga_id' => $vacancyId,
        'motivo' => 'informação falsa',
        'descricao' => 'Descrição para análise da equipe.',
        'status' => 'pendente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function createModerationVacancy(User $owner): int
{
    $categoryId = DB::table('categorias')->insertGetId([
        'titulo' => 'Serviços',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('vagas')->insertGetId([
        'usuario_id' => $owner->id,
        'titulo' => 'Serviço de demonstração',
        'empresa' => 'Empresa de demonstração',
        'descricao_completa' => 'Descrição suficiente para demonstrar a moderação administrativa.',
        'categorias_id' => $categoryId,
        'cidade' => 'Marília',
        'estado' => 'São Paulo',
        'sigla' => 'SP',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function moderationAdmin(): User
{
    return User::factory()->create([
        'role' => 'superadmin',
        'email' => 'moderator@example.test',
    ]);
}

it('shows the advertiser as the target of a vacancy report', function () {
    $admin = moderationAdmin();
    $reporter = User::factory()->create();
    $owner = User::factory()->create(['tipo' => 'empresa', 'name' => 'Empresa denunciada']);
    $vacancyId = createModerationVacancy($owner);
    createModerationReport($reporter, vacancyId: $vacancyId);

    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Empresa denunciada')
        ->assertSee($owner->email)
        ->assertSee('Serviço de demonstração')
        ->assertSee('Enviar aviso')
        ->assertSee('Suspender conta')
        ->assertSee('Remover vaga e concluir denúncia');
});

it('sends and audits a moderation warning to the reported account', function () {
    $admin = moderationAdmin();
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $reportId = createModerationReport($reporter, $target);

    $this->actingAs($admin)->post(route('admin.reports.warn', $reportId), [
        'message' => 'Revise as informações publicadas e corrija os dados sinalizados.',
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('notificacoes', [
        'usuario_id' => $target->id,
        'tipo' => 'aviso_moderacao',
    ]);
    $this->assertDatabaseHas('admin_audit_logs', [
        'admin_id' => $admin->id,
        'action' => 'enviou_aviso_moderacao',
        'target_type' => 'user',
        'target_id' => $target->id,
    ]);
});

it('suspends the reported account and sends it a notice', function () {
    $admin = moderationAdmin();
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $reportId = createModerationReport($reporter, $target);

    $this->actingAs($admin)->patch(route('admin.reports.account', $reportId), [
        'acao' => 'suspender',
        'motivo' => 'Reincidência confirmada após análise da equipe.',
    ])->assertSessionHas('success');

    expect($target->fresh()->is_suspended)->toBeTrue();
    $this->assertDatabaseHas('notificacoes', [
        'usuario_id' => $target->id,
        'tipo' => 'aviso_moderacao',
    ]);
    $this->assertDatabaseHas('admin_audit_logs', [
        'action' => 'suspendeu_usuario_por_denuncia',
        'target_id' => $target->id,
    ]);
});

it('removes a reported vacancy and notifies both parties', function () {
    $admin = moderationAdmin();
    $reporter = User::factory()->create();
    $owner = User::factory()->create(['tipo' => 'empresa']);
    $vacancyId = createModerationVacancy($owner);
    $reportId = createModerationReport($reporter, vacancyId: $vacancyId);

    $this->actingAs($admin)->delete(route('admin.reports.vacancy.remove', $reportId))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('vagas', ['id' => $vacancyId]);
    $this->assertDatabaseHas('denuncias', ['id' => $reportId, 'status' => 'resolvida']);
    $this->assertDatabaseHas('notificacoes', ['usuario_id' => $owner->id, 'tipo' => 'aviso_moderacao']);
    $this->assertDatabaseHas('notificacoes', ['usuario_id' => $reporter->id, 'tipo' => 'aviso_moderacao']);
    $this->assertDatabaseHas('admin_audit_logs', ['action' => 'removeu_vaga_por_denuncia']);
});

it('notifies the reporter when a report status changes', function () {
    $admin = moderationAdmin();
    $reporter = User::factory()->create();
    $reportId = createModerationReport($reporter);

    $this->actingAs($admin)->patch(route('admin.reports.update', $reportId), [
        'status' => 'improcedente',
        'observacao' => 'Não encontramos evidências que confirmem o relato.',
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('notificacoes', [
        'usuario_id' => $reporter->id,
        'tipo' => 'aviso_moderacao',
    ]);
});
