<?php

namespace App\Services;

use App\Models\Notificacao;
use App\Models\Vaga;
use Illuminate\Support\Facades\DB;

class ExpirationService
{
    /**
     * Verifica e marca anúncios expirados.
     *
     * Também cria uma notificação para o anunciante.
     */
    public static function checkExpiredListings()
    {
        // Guarda o horário atual para usar na consulta.
        $agora = now();

        // Busca vagas que já passaram da data de vencimento
        // e que ainda não foram marcadas como expiradas.
        $vagasExpiradas = Vaga::whereNotNull('expires_at')
            ->where('expires_at', '<=', $agora)
            ->where('is_expired', false)
            ->get();

        // Conta quantas vagas foram efetivamente processadas.
        $totalExpiradas = 0;

        foreach ($vagasExpiradas as $vaga) {

            // A transação garante que a alteração da vaga
            // e a criação da notificação aconteçam juntas.
            $processada = DB::transaction(function () use ($vaga, $agora) {

                // Busca novamente a vaga e bloqueia sua linha
                // durante a operação, evitando processamento duplicado.
                $vagaAtual = Vaga::whereKey($vaga->id)
                    ->where('expires_at', '<=', $agora)
                    ->where('is_expired', false)
                    ->lockForUpdate()
                    ->first();

                // Se ela já foi renovada ou processada, não faz nada.
                if (!$vagaAtual) {
                    return false;
                }

                // Marca a vaga como expirada.
                $vagaAtual->is_expired = true;
                $vagaAtual->save();

                // Cria a notificação para o dono da vaga.
                Notificacao::create([
                    'usuario_id' => $vagaAtual->usuario_id,
                    'tipo' => 'job_expired',
                    'mensagem' => "Seu anúncio '{$vagaAtual->titulo}' expirou",
                    'icone' => 'clock',
                    'vaga_id' => $vagaAtual->id,
                    'lida' => false,
                ]);

                return true;
            });

            // Só conta quando a vaga foi realmente processada.
            if ($processada) {
                $totalExpiradas++;
            }
        }

        // Retorna a quantidade de vagas que foram expiradas.
        return $totalExpiradas;
    }

    /**
     * Avisa o anunciante quando faltam até 3 dias
     * para a vaga expirar.
     */
    public static function checkSoonToExpire()
    {
        // Define o intervalo de tempo da consulta.
        $agora = now();
        $limite = $agora->copy()->addDays(3);

        // Busca vagas que vencem nos próximos 3 dias.
        $vagasProximasDeExpirar = Vaga::whereNotNull('expires_at')
            ->where('expires_at', '>', $agora)
            ->where('expires_at', '<=', $limite)
            ->where('is_expired', false)
            ->get();

        // Conta quantas notificações novas foram criadas.
        $totalNotificacoes = 0;

        foreach ($vagasProximasDeExpirar as $vaga) {

            // Verifica se essa vaga já recebeu uma notificação
            // de aviso de vencimento para o mesmo anunciante.
            $jaFoiNotificado = Notificacao::where('vaga_id', $vaga->id)
                ->where('usuario_id', $vaga->usuario_id)
                ->where('tipo', 'job_expiring_soon')
                ->exists();

            // Evita criar a mesma notificação novamente.
            if ($jaFoiNotificado) {
                continue;
            }

            // Calcula quantos dias faltam para o vencimento.
            $diasRestantes = (int) ceil(
                $agora->diffInSeconds($vaga->expires_at) / 86400
            );

            // Cria a notificação de aviso.
            Notificacao::create([
                'usuario_id' => $vaga->usuario_id,
                'tipo' => 'job_expiring_soon',
                'mensagem' => "Seu anúncio '{$vaga->titulo}' vence em {$diasRestantes} dia(s)",
                'icone' => 'alert-circle',
                'vaga_id' => $vaga->id,
                'lida' => false,
            ]);

            $totalNotificacoes++;
        }

        // Retorna a quantidade de notificações criadas.
        return $totalNotificacoes;
    }
}
