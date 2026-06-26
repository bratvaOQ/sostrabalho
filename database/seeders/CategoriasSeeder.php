<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('categorias')->insert([
            [
                'titulo' => 'Tecnologia'
            ],
            [
                'titulo' => 'Administração'
            ],
            [
                'titulo' => 'Marketing'
            ],
            [
                'titulo' => 'Design'
            ],
            [
                'titulo' => 'Recursos Humanos'
            ],
            [
                'titulo' => 'Financeiro'
            ],
            [
                'titulo' => 'Engenharia'
            ],
            [
                'titulo' => 'Saúde'
            ],
            [
                'titulo' => 'Educação'
            ],
            [
                'titulo' => 'Logistíca'
            ],
            [
                'titulo' => 'Vendas'
            ],
            [
                'titulo' => 'Atendimento'
            ]
        ]);
    }
}
