<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/perfil');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post('/perfil', [
            'name' => 'Test User',
            'cargo' => 'Analista',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('perfil'));

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('Analista', $user->cargo);
});

test('profile edits preserve the account email', function () {
    $user = User::factory()->create();
    $email = $user->email;

    $response = $this
        ->actingAs($user)
        ->post('/perfil', [
            'name' => 'Updated Name',
            'email' => 'attacker@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('perfil'));

    $this->assertSame('Updated Name', $user->refresh()->name);
    $this->assertSame($email, $user->email);
});

test('profile updates cannot promote the account or change private identifiers', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post('/perfil', [
            'name' => 'Test User',
            'role' => 'superadmin',
            'tipo' => 'empresa',
            'cpf' => '12345678901',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('perfil'));

    expect($user->fresh()->role)->toBe('user');
    expect($user->fresh()->tipo)->toBe('pessoa');
    expect($user->fresh()->cpf)->toBeNull();
});

test('guests cannot update a private profile', function () {
    $user = User::factory()->create();

    $response = $this->post('/perfil', ['name' => 'Unauthorized']);

    $response->assertRedirect(route('login'));

    expect($user->fresh()->name)->not->toBe('Unauthorized');
});
