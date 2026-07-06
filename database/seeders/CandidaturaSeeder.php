<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CandidaturaSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = DB::table('users')->pluck('id')->toArray();
        $vagas = DB::table('vagas')
            ->join('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->select('vagas.*', 'categorias.titulo as categoria_nome')
            ->get();

        if (empty($usuarios) || $vagas->isEmpty()) {
            return;
        }

        $mensagens = [
            'Tenho experiência na área e gostaria muito da oportunidade!',
            'Estou disponível para começar imediatamente. Aguardo retorno.',
            'Trabalho com isso há alguns anos, posso enviar meu currículo.',
            'Tenho referências e experiência comprovada.',
            'Interessado(a) na vaga, tenho disponibilidade total.',
        ];

        $statusPossiveis = ['pendente', 'aprovado', 'rejeitado'];

        $candidaturas = [];
        $usados = [];

        for ($i = 0; $i < 15; $i++) {
            $vaga = $vagas->random();
            $user = $usuarios[array_rand($usuarios)];

            $chave = "{$vaga->id}-{$user}";
            if (in_array($chave, $usados)) continue;
            $usados[] = $chave;

            $candidaturas[] = [
                'vagas_id' => $vaga->id,
                'usuarios_id' => $user,
                'mensagem' => $mensagens[array_rand($mensagens)],
                'status' => $statusPossiveis[array_rand($statusPossiveis)],
                'vaga_titulo' => $vaga->titulo,
                'vaga_categoria' => $vaga->categoria_nome,
                'vaga_salario' => $vaga->salario,
                'vaga_cidade' => $vaga->cidade,
                'vaga_sigla' => $vaga->sigla,
                'vaga_descricao_resumida' => $vaga->descricao_resumida,
                'vaga_descricao_completa' => $vaga->descricao_completa,
                'vaga_requisito' => $vaga->requisito,
                'vaga_beneficio' => $vaga->beneficio,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('candidaturas')->insert($candidaturas);
    }
}
