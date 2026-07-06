<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            CategoriasSeeder::class,
            EmpresaSeeder::class,
            VagasSeeder::class,
            CandidaturaSeeder::class,
        ]);
    }
}
