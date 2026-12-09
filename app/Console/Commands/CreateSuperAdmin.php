<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'sos:admin-create {name} {email} {--password=}';
    protected $description = 'Cria a primeira conta superadministradora com TOTP individual.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        if (User::where('email', $email)->exists()) {
            $this->error('Já existe uma conta com esse e-mail. Use outro e-mail.');
            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Defina uma senha forte (mínimo 12 caracteres)');
        if (strlen($password) < 12) {
            $this->error('A senha precisa ter pelo menos 12 caracteres.');
            return self::FAILURE;
        }

        $secret = AdminTotp::generateSecret();
        $user = User::create([
            'tipo' => 'pessoa', 'name' => $this->argument('name'), 'email' => $email,
            'password' => Hash::make($password), 'role' => 'superadmin',
            'admin_totp_secret' => Crypt::encryptString($secret),
        ]);

        $this->newLine();
        $this->info('Superadministrador criado: ' . $user->email);
        $this->warn('CADASTRE AGORA NO GOOGLE/MICROSOFT AUTHENTICATOR. O SEGREDO SÓ É EXIBIDO NESTA EXECUÇÃO:');
        $this->line($secret);
        $this->line(AdminTotp::provisioningUri($user->email, $secret));
        $this->newLine();
        $this->comment('Guarde o segredo em local seguro. Não o envie por mensagens nem o coloque no código.');
        return self::SUCCESS;
    }
}
