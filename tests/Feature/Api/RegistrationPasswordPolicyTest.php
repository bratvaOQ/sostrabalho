<?php

it('requires at least eight characters for app registration', function () {
    $this->postJson('/api/v1/auth/register', [
        'tipo' => 'pessoa',
        'name' => 'Pessoa de teste',
        'email' => 'senha-curta@example.com',
        'password' => '1234567',
        'password_confirmation' => '1234567',
        'cpf' => '12345678901',
        'telefone' => '1199999999',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'senha-curta@example.com']);
});
