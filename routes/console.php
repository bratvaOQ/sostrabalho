
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\ExpirationService;

// Mantém o comando original do Laravel.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Verifica diariamente as vagas que já expiraram.
Schedule::call(function () {
    ExpirationService::checkExpiredListings();
})
    ->name('verificar-vagas-expiradas')
    ->dailyAt('00:05')
    ->withoutOverlapping();

// Verifica diariamente as vagas próximas do vencimento.
Schedule::call(function () {
    ExpirationService::checkSoonToExpire();
})
    ->name('verificar-vagas-proximas-do-vencimento')
    ->dailyAt('08:00')
    ->withoutOverlapping();
