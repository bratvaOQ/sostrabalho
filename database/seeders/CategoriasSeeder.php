<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriasSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['titulo' => 'Tecnologia', 'descricao' => 'Vagas em TI e desenvolvimento'],
            ['titulo' => 'Suporte Técnico', 'descricao' => 'Suporte a usuários e sistemas'],
            ['titulo' => 'Serviços Domésticos', 'descricao' => 'Diarista, babá, cuidador'],
            ['titulo' => 'Alimentação', 'descricao' => 'Garçom, cozinheiro, padeiro'],
            ['titulo' => 'Vendas', 'descricao' => 'Vendedor, promotor'],
            ['titulo' => 'Beleza', 'descricao' => 'Cabeleireiro, manicure'],
            ['titulo' => 'Construção Civil', 'descricao' => 'Pedreiro, eletricista, pintor'],
            ['titulo' => 'Transporte', 'descricao' => 'Motorista, entregador'],
            ['titulo' => 'Educação', 'descricao' => 'Professor, tutor'],
            ['titulo' => 'Administrativo', 'descricao' => 'Recepcionista, auxiliar'],
        ];

        foreach ($categorias as $categoria) {
            DB::table('categorias')->insert([
                'titulo' => $categoria['titulo'],
                'descricao' => $categoria['descricao'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
