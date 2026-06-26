<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VagasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('vagas')->insert([
            [
                'titulo' => 'Desenvolvedor de Front-End',
                'empresa' => 'Tech Solutions',
                'descricao_completa' => 'Responsável pelo desenvolvimento de interface web modernas',
                'requisisto' => 'HTML, CSS, Javascript e React.',
                'beneficio' => 'Vale alimentação, plano de saúde e home office.',
                'salario'=> '4500.00',
                'categoria_id' => '1',
                'empresas_id' => '1', 
                'localidade' => 'São Paulo - SP',
                'descricao_resumida' => 'Vaga para desenvolvedor FRont-End com experiência em React.'
            ],
            [
                'titulo' => 'Analista de Suporte',
                'empresa' => 'InfoTech',
                'descricao_completa' => 'Atendimento a usuários e resolução de problemas.',
                'requisisto' => 'Conhecimentos em redes e sistemas operacionais.',
                'beneficio' => 'Vale transporte e assitência médica.',
                'salario'=> '2800.00',
                'categoria_id' => '2',
                'empresas_id' => '2', 
                'localidade' => 'Campinas - SP',
                'descricao_resumida' => 'Suporte técnico para usuários internos.'
            ],
            [
                'titulo' => 'Banco de Talentos',
                'empresa' => 'Inova Corp',
                'descricao_completa' => 'Cadastro para futuras oportunidades na empresa.',
                'requisisto' => 'Ensino Médio completo.',
                'beneficio' => 'Benefícios conforme a vaga.',
                'salario'=> '2000.00',
                'categoria_id' => '3',
                'empresas_id' => '3', 
                'localidade' => 'Remoto',
                'descricao_resumida' => 'Cadastro de currículo para futuras vagas.'
            ]
        ]);
    }
}
