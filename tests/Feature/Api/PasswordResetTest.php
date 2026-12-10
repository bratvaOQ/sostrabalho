<?php

use App\Models\ApiToken;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('returns the same API response for known and unknown reset emails', function () {
    Notification::fake();
    $user = User::factory()->create();
    $expected = [
        'message' => 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.',
    ];

    $this->postJson('/api/v1/auth/forgot-password', ['email' => strtoupper($user->email)])
        ->assertOk()->assertExactJson($expected);
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@example.com'])
        ->assertOk()->assertExactJson($expected);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('resets the account password through the shared broker and revokes old app tokens', function () {
    Notification::fake();
    $user = User::factory()->create();
    $oldToken = ApiToken::emitir($user, 'app antigo');

    $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user, $oldToken) {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => $notification->token,
            'email' => strtoupper($user->email),
            'password' => 'nova-senha-forte',
            'password_confirmation' => 'nova-senha-forte',
        ]);

        $response->assertOk()->assertJsonPath('message', 'Senha redefinida. Faça login novamente.');
        $this->withToken($oldToken)->getJson('/api/v1/me')->assertUnauthorized();

        return true;
    });

    expect(Hash::check('nova-senha-forte', $user->fresh()->password))->toBeTrue();
    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'nova-senha-forte',
    ])->assertOk()->assertJsonStructure(['token', 'user']);
});

it('does not disclose whether an account exists when an API reset token is invalid', function () {
    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => 'unknown@example.com',
        'password' => 'nova-senha-forte',
        'password_confirmation' => 'nova-senha-forte',
    ]);

    $response->assertUnprocessable()->assertExactJson([
        'message' => 'Não foi possível redefinir a senha. Confira o link ou solicite outro.',
    ]);
});
