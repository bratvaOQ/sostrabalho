<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('empresas')->insert([
            [
                'nome' => 'Padaria do seu Zé',
                'descricao' => 'Melhor padaria da zona sul de Marília',
                'logo' => 'padaria_do_seu_ze.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'TudoTech em Marília',
                'descricao' => 'Tudo sobre tecnologia você encontra aqui',
                'logo' => 'tudotech.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Xerox-Tudo',
                'descricao' => 'Cópia perfeita de documentos sem erro',
                'logo' => 'xerox_tudo.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Madalê Doces e Sobremesas',
                'descricao' => 'Doces e sobremesas só aqui',
                'logo' => 'madale_doces.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Danilo Barbearia',
                'descricao' => 'Melhor barbearia de Marília',
                'logo' => 'danilo_barbearia.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Confiança Supermercado',
                'descricao' => 'Produtos de qualidade só aqui',
                'logo' => 'confianca_supermercado.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'TechNova Soluções',
                'descricao' => 'Tecnologia e inovação para o seu negócio',
                'logo' => 'technova.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Bella Moda',
                'descricao' => 'Estilo, elegância e tendências para você',
                'logo' => 'bella_moda.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Auto Center Prime',
                'descricao' => 'Serviços automotivos com qualidade e confiança',
                'logo' => 'auto_center_prime.png',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
