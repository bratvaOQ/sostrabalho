<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VagasSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('vagas')->insert([
            [
                'titulo' => 'Desenvolvedor de Front-End',
                'empresa' => 'Tech Solutions',
                'descricao_completa' => 'Responsável pelo desenvolvimento de interfaces web modernas.',
                'requisito' => 'HTML, CSS, JavaScript e React.',
                'beneficio' => 'Vale alimentação, plano de saúde e home office.',
                'salario' => 4500.00,
                'categorias_id' => 1,
                'empresas_id' => 1,
                'usuario_id' => 1,
                'cidade' => 'São Paulo',
                'estado' => 'São Paulo',
                'sigla' => 'SP',
                'descricao_resumida' => 'Vaga para desenvolvedor Front-End com experiência em React.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'titulo' => 'Analista de Suporte',
                'empresa' => 'InfoTech',
                'descricao_completa' => 'Atendimento a usuários e resolução de problemas técnicos.',
                'requisito' => 'Conhecimentos em redes e sistemas operacionais.',
                'beneficio' => 'Vale transporte e assistência médica.',
                'salario' => 2800.00,
                'categorias_id' => 2,
                'empresas_id' => 2,
                'usuario_id' => 2,
                'cidade' => 'Campinas',
                'estado' => 'São Paulo',
                'sigla' => 'SP',
                'descricao_resumida' => 'Suporte técnico para usuários internos.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'titulo' => 'Ajudante de Pedreiro (Bico)',
                'empresa' => null,
                'descricao_completa' => 'Preciso de alguém pra ajudar a erguer um muro no fundo de casa. Serviço de 2 dias.',
                'requisito' => 'Ter disposição e experiência básica com massa e tijolo.',
                'beneficio' => 'Almoço no local.',
                'salario' => 200.00,
                'categorias_id' => 7,
                'empresas_id' => null,
                'usuario_id' => 3,
                'cidade' => 'Marília',
                'estado' => 'São Paulo',
                'sigla' => 'SP',
                'descricao_resumida' => 'Ajudante para erguer muro - 2 dias de trabalho.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
