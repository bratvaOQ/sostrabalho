<?php

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

function createWebAdmin(): User
{
    return User::factory()->create([
        'email' => 'superadmin@example.test',
        'password' => Hash::make('SenhaForte123!'),
        'role' => 'superadmin',
        'admin_totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
    ]);
}

it('sends administrators from regular login to the two-step admin login', function () {
    $admin = createWebAdmin();

    $response = $this->post('/login', [
        'email' => $admin->email,
        'password' => 'SenhaForte123!',
    ]);

    $response->assertRedirect(route('admin.login'))
        ->assertSessionHas('status');
    $this->assertGuest();
});

it('shows and accepts the static demo code only for the local admin website', function () {
    $this->app->detectEnvironment(fn () => 'local');
    $this->withoutMiddleware([
        Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ]);
    config(['services.sos_admin_demo_totp_code' => '246810']);
    $admin = createWebAdmin();

    $this->post('/admin/login', [
        'email' => $admin->email,
        'password' => 'SenhaForte123!',
    ])->assertRedirect(route('admin.otp'));

    $this->get(route('admin.otp'))->assertOk()->assertSee('246810');

    $this->post(route('admin.otp.verify'), ['code' => '246810'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.dashboard'))->assertOk();
});

it('does not accept the static demo code outside local environment', function () {
    config(['services.sos_admin_demo_totp_code' => '246810']);
    $admin = createWebAdmin();

    $this->post('/admin/login', [
        'email' => $admin->email,
        'password' => 'SenhaForte123!',
    ])->assertRedirect(route('admin.otp'));

    $this->post(route('admin.otp.verify'), ['code' => '246810'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});
