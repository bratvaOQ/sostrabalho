<?php

use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;


it('creates a basic SOS Trabalho account on first verified Google sign in', function () {
    $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')->once()->with(str_repeat('g', 120), 'google')->andReturn([
        'email' => 'novo.usuario@example.com',
        'email_verified' => true,
        'name' => 'Novo Usuário',
    ]);
    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $response = $this->postJson('/api/v1/auth/firebase/exchange', [
        'id_token' => str_repeat('g', 120),
        'provider' => 'google',
    ]);

    $response->assertOk()->assertJsonPath('user.name', 'Novo Usuário')->assertJsonPath('user.tipo', 'pessoa');
    $this->assertDatabaseHas('users', [
        'email' => 'novo.usuario@example.com',
        'tipo' => 'pessoa',
    ]);
    expect(User::where('email', 'novo.usuario@example.com')->count())->toBe(1);
});

it('reuses an existing account on Google sign in instead of creating a duplicate', function () {
    $user = User::create([
        'tipo' => 'pessoa',
        'name' => 'Conta existente',
        'email' => 'existente@example.com',
        'password' => 'senha-temporaria',
    ]);

    $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')->once()->andReturn([
        'email' => 'EXISTENTE@example.com',
        'email_verified' => true,
        'name' => 'Nome Google',
    ]);
    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $response = $this->postJson('/api/v1/auth/firebase/exchange', [
        'id_token' => str_repeat('g', 120),
        'provider' => 'google',
    ]);

    $response->assertOk()->assertJsonPath('user.id', $user->id)->assertJsonPath('user.name', 'Conta existente');
    expect(User::whereRaw('LOWER(email) = ?', ['existente@example.com'])->count())->toBe(1);
});

it('asks for name and email before creating a first-time SMS account', function () {
    $claims = ['phone_number' => '+5511998765432'];
    $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')->twice()->andReturn($claims, $claims);
    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $first = $this->postJson('/api/v1/auth/firebase/exchange', [
        'id_token' => str_repeat('p', 120),
        'provider' => 'phone',
    ]);
    $first->assertStatus(409)->assertJsonPath('requires_profile', true);
    $this->assertDatabaseMissing('users', ['telefone' => '11998765432']);

    $second = $this->postJson('/api/v1/auth/firebase/exchange', [
        'id_token' => str_repeat('p', 120),
        'provider' => 'phone',
        'profile' => [
            'name' => 'Pessoa SMS',
            'email' => 'pessoa.sms@example.com',
        ],
    ]);

    $second->assertOk()->assertJsonPath('user.name', 'Pessoa SMS');
    $this->assertDatabaseHas('users', [
        'telefone' => '11998765432',
        'email' => 'pessoa.sms@example.com',
    ]);
});


it('does not expose internal Firebase verification errors to API clients', function () {
    $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')->once()->andThrow(new RuntimeException('PRIVATE_CERTIFICATE_FAILURE_DETAILS'));
    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $response = $this->postJson('/api/v1/auth/firebase/exchange', [
        'id_token' => str_repeat('x', 120),
        'provider' => 'google',
    ]);

    $response->assertStatus(503)
        ->assertJsonPath('message', 'Não foi possível validar o acesso Firebase. Tente novamente.')
        ->assertDontSee('PRIVATE_CERTIFICATE_FAILURE_DETAILS');
});
