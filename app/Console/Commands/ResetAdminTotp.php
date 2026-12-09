<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class ResetAdminTotp extends Command
{
    protected $signature = 'sos:admin-totp-reset {email}';

    protected $description = 'Renova o autenticador TOTP de um superadministrador.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));

        $user = User::where('email', $email)->first();

        if (!$user || !$user->ehSuperAdmin()) {
            $this->error('Superadministrador não encontrado.');
            return self::FAILURE;
        }

        if (!$this->confirm('Deseja realmente substituir o autenticador atual?')) {
            $this->info('Operação cancelada.');
            return self::SUCCESS;
        }

        $secret = AdminTotp::generateSecret();

        $user->admin_totp_secret = Crypt::encryptString($secret);
        $user->save();

        $this->newLine();
        $this->info('Novo autenticador gerado.');
        $this->warn('Cadastre a chave abaixo no seu aplicativo autenticador:');
        $this->line($secret);
        $this->line(AdminTotp::provisioningUri($user->email, $secret));
        $this->newLine();

        return self::SUCCESS;
    }
}
