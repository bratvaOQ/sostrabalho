<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/cadastro');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/cadastro', [
        'tipo' => 'pessoa',
        'name' => 'Test User',
        'email' => 'TEST@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = App\Models\User::where('email', 'test@example.com')->first();
    $this->assertNotNull($user);
    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('vagas'));
});

test('companies can register with a valid CNPJ', function () {
    $response = $this->post('/cadastro', [
        'tipo' => 'empresa',
        'name' => 'Empresa de Demonstração',
        'cnpj' => '11.222.333/0001-81',
        'email' => 'empresa@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'cidade' => 'Marília',
        'estado' => 'São Paulo',
        'sigla' => 'sp',
    ]);

    $company = App\Models\User::where('email', 'empresa@example.com')->first();
    $this->assertNotNull($company);
    $this->assertSame('empresa', $company->tipo);
    $this->assertSame('11.222.333/0001-81', $company->cnpj);
    $this->assertSame('SP', $company->sigla);
    $this->assertAuthenticatedAs($company);
    $response->assertRedirect(route('vagas'));
});

test('registration rejects passwords shorter than eight characters', function () {
    $response = $this->from('/cadastro')->post('/cadastro', [
        'tipo' => 'pessoa',
        'name' => 'Test User',
        'email' => 'short-password@example.com',
        'password' => '1234567',
        'password_confirmation' => '1234567',
    ]);

    $response->assertRedirect('/cadastro')->assertSessionHasErrors('password');
    $this->assertDatabaseMissing('users', ['email' => 'short-password@example.com']);
});
