<?php

use App\Models\User;

test('public profile can be viewed without exposing contact and tax identifiers', function () {
    $user = User::factory()->create([
        'email' => 'private.profile@example.com',
        'cpf' => '12345678901',
        'cnpj' => '12345678000195',
        'telefone' => '11987654321',
    ]);

    $response = $this->get('/usuario/'.$user->id);

    $response->assertOk()
        ->assertSee($user->name)
        ->assertDontSee($user->email)
        ->assertDontSee($user->cpf)
        ->assertDontSee($user->cnpj)
        ->assertDontSee($user->telefone);
});

test('public profile shows only its allowed profile fields', function () {
    $user = User::factory()->create(['cargo' => 'Eletricista']);

    $this->get('/usuario/'.$user->id)
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee('Eletricista');
});

test('public profile handles missing users safely', function () {
    $this->get('/usuario/999999')->assertRedirect(route('home'));
});
