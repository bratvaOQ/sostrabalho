<?php

use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Support\Facades\Crypt;
test('superadmin can create an admin with an individual authenticator secret', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $response = $this->actingAs($superadmin)->post(route('admin.admins.create'), [
        'name' => 'Admin de Demonstração',
        'email' => 'admin.demo@example.com',
        'password' => 'SenhaForte12345',
        'password_confirmation' => 'SenhaForte12345',
        'role' => 'admin',
    ]);

    $admin = User::where('email', 'admin.demo@example.com')->firstOrFail();
    $this->assertSame('admin', $admin->role);
    $this->assertNotEmpty($admin->admin_totp_secret);
    $this->assertNotSame($admin->admin_totp_secret, Crypt::decryptString($admin->admin_totp_secret));
    $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', Crypt::decryptString($admin->admin_totp_secret));

    $response->assertRedirect(route('admin.admins'))
        ->assertSessionHas('new_admin_setup.email', 'admin.demo@example.com')
        ->assertSessionHas('new_admin_setup.secret')
        ->assertSessionHas('new_admin_setup.uri');

    $this->assertDatabaseHas('admin_audit_logs', [
        'admin_id' => $superadmin->id,
        'action' => 'criou_conta_administrativa',
        'target_type' => 'user',
        'target_id' => $admin->id,
    ]);
});

test('ordinary admin cannot create another administrative account', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('admin.admins.create'), [
        'name' => 'Não autorizado',
        'email' => 'not.allowed@example.com',
        'password' => 'SenhaForte12345',
        'password_confirmation' => 'SenhaForte12345',
        'role' => 'superadmin',
    ])->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'not.allowed@example.com']);
});
