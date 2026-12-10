<?php

use App\Models\ApiToken;
use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

it('requests the authenticator only after valid administrative credentials', function () {
    User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'superadmin',
        'admin_totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@example.test',
        'password' => 'SenhaForte123!',
    ])->assertForbidden()
        ->assertJsonPath('requires_admin_totp', true)
        ->assertJsonMissingPath('token');

    expect(ApiToken::query()->count())->toBe(0);
});

it('does not reveal the authenticator step for invalid credentials', function () {
    User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'admin',
        'admin_totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@example.test',
        'password' => 'senha-incorreta',
    ])->assertUnprocessable()
        ->assertJsonMissingPath('requires_admin_totp');
});

it('does not offer an authenticator step when an admin has no authenticator configured', function () {
    User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'admin',
        'admin_totp_secret' => null,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@example.test',
        'password' => 'SenhaForte123!',
    ])->assertForbidden()
        ->assertJsonMissingPath('requires_admin_totp');
});

it('accepts the configured presentation code only in the local environment', function () {
    $secret = 'JBSWY3DPEHPK3PXP';
    expect(AdminTotp::verify($secret, '246810'))->toBeFalse();

    $this->app->detectEnvironment(fn () => 'local');
    config(['services.sos_admin_demo_totp_code' => '246810']);

    User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'admin',
        'admin_totp_secret' => Crypt::encryptString($secret),
    ]);

    $this->postJson('/api/v1/auth/admin-login', [
        'email' => 'admin@example.test',
        'password' => 'SenhaForte123!',
        'code' => '246810',
    ])->assertOk()
        ->assertJsonStructure(['token', 'user'])
        ->assertJsonPath('user.is_admin', true);

    expect(ApiToken::query()->count())->toBe(1);
});

it('rejects the presentation code outside the local environment', function () {
    $secret = 'JBSWY3DPEHPK3PXP';
    expect(AdminTotp::verify($secret, '246810'))->toBeFalse();
    config(['services.sos_admin_demo_totp_code' => '246810']);

    User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'admin',
        'admin_totp_secret' => Crypt::encryptString($secret),
    ]);

    $this->postJson('/api/v1/auth/admin-login', [
        'email' => 'admin@example.test',
        'password' => 'SenhaForte123!',
        'code' => '246810',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Código autenticador inválido ou expirado.');

    expect(ApiToken::query()->count())->toBe(0);
});
