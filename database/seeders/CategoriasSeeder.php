<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriasSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categorias')->insert([
            ['titulo' => 'Tecnologia', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Administração', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Marketing', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Design', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Recursos Humanos', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Financeiro', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Engenharia', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Saúde', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Educação', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Logística', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Vendas', 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Atendimento', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
