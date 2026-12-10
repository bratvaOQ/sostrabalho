<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $response = $this->post('/forgot-password', ['email' => strtoupper($user->email)]);

    $response->assertRedirect()
        ->assertSessionHas('status', 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.');
    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('password reset request does not disclose whether an email exists', function () {
    Notification::fake();

    $known = User::factory()->create();
    $message = 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.';

    $this->from('/forgot-password')->post('/forgot-password', ['email' => $known->email])
        ->assertRedirect()->assertSessionHas('status', $message);
    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.com'])
        ->assertRedirect()->assertSessionHas('status', $message);

    Notification::assertSentTo($known, ResetPasswordNotification::class);
    expect(Notification::sent($known, ResetPasswordNotification::class))->toHaveCount(1);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->fresh()->password));

        return true;
    });
});
