<?php

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('returns only public profile data in the job candidate list', function () {
    $employer = User::factory()->create([
        'tipo' => 'empresa',
        'name' => 'Empresa contratante',
    ]);
    $candidate = User::factory()->create([
        'name' => 'Candidato protegido',
        'email' => 'private.candidate@example.com',
        'cpf' => '12345678901',
        'cnpj' => '12345678000195',
        'telefone' => '11987654321',
    ]);
    $categoryId = DB::table('categorias')->insertGetId([
        'titulo' => 'Serviços',
        'descricao' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $jobId = DB::table('vagas')->insertGetId([
        'titulo' => 'Vaga protegida',
        'empresa' => 'Empresa contratante',
        'descricao_completa' => 'Descrição da vaga',
        'categorias_id' => $categoryId,
        'usuario_id' => $employer->id,
        'cidade' => 'São Paulo',
        'estado' => 'São Paulo',
        'sigla' => 'SP',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('candidaturas')->insert([
        'vaga_id' => $jobId,
        'usuario_id' => $candidate->id,
        'mensagem' => 'Tenho experiência.',
        'status' => 'pendente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withToken(ApiToken::emitir($employer))
        ->getJson("/api/v1/minhas-vagas/{$jobId}/candidatos")
        ->assertOk()
        ->assertJsonPath('data.0.candidato.id', $candidate->id)
        ->assertJsonPath('data.0.candidato.name', 'Candidato protegido')
        ->assertJsonMissingPath('data.0.candidato.email')
        ->assertJsonMissingPath('data.0.candidato.cpf')
        ->assertJsonMissingPath('data.0.candidato.cnpj')
        ->assertJsonMissingPath('data.0.candidato.telefone');
});

it('does not allow an employer to inspect another employer candidate list', function () {
    $owner = User::factory()->create(['tipo' => 'empresa']);
    $other = User::factory()->create(['tipo' => 'empresa']);
    $categoryId = DB::table('categorias')->insertGetId([
        'titulo' => 'Serviços',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $jobId = DB::table('vagas')->insertGetId([
        'titulo' => 'Vaga privada',
        'descricao_completa' => 'Descrição',
        'categorias_id' => $categoryId,
        'usuario_id' => $owner->id,
        'cidade' => 'São Paulo',
        'estado' => 'São Paulo',
        'sigla' => 'SP',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withToken(ApiToken::emitir($other))
        ->getJson("/api/v1/minhas-vagas/{$jobId}/candidatos")
        ->assertNotFound();
});

it('does not serialize private identifiers in public API profiles', function () {
    $viewer = User::factory()->create();
    $profile = User::factory()->create([
        'email' => 'private.public.profile@example.com',
        'cpf' => '12345678901',
        'cnpj' => '12345678000195',
        'telefone' => '11987654321',
    ]);

    $this->withToken(ApiToken::emitir($viewer))
        ->getJson("/api/v1/usuarios/{$profile->id}")
        ->assertOk()
        ->assertJsonPath('usuario.id', $profile->id)
        ->assertJsonMissingPath('usuario.email')
        ->assertJsonMissingPath('usuario.cpf')
        ->assertJsonMissingPath('usuario.cnpj')
        ->assertJsonMissingPath('usuario.telefone');
});
