<?php

namespace Database\Seeders;

use App\Models\empresas;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        empresas::create([ 
            "nome" => "Padaria do seu Zé", 
            "descricao" => "Melhor padaria da zona sul de marília", 
            "logo" => "padaria_do_seu_ze.png"]);

            empresas::create([ 
                "nome" => "TudoTech em Marília", 
                "descricao" => "Tudo sobre tecnologia você encontra aqui", 
                "logo" => "padaria_do_seu_ze.png"]);

                empresas::create([ 
                    "nome" => "Xerox-Tudo", 
                    "descricao" => "Copia pefeita de ducumentos sem erro", 
                    "logo" => "\Xerox-tudo.png"]);

                    empresas::create([ 
                        "nome" => "Madalê Doces e Sobremesas", 
                        "descricao" => "Doces e sobremesas so aqui", 
                        "logo" => "Madalê Doces e Sobremesas.png"]);

                        empresas::create([ 
                            "nome" => "Danilo Barbearia", 
                            "descricao" => "Melhor barbearia de marilia", 
                            "logo" => "Danilo Barbearia.png"]);

                            empresas::create([ 
                                "nome" => "'Confiança Supermercado", 
                                "descricao" => "Produtos de qualidade so aqui", 
                                "logo" => "Confiança Supermercado.png"]);

                                empresas::create([
                                    "nome" => "Confiança Supermercado",
                                    "descricao" => "Produtos de qualidade só aqui",
                                    "logo" => "Confiança Supermercado.png"
                                ]);
                                
                                empresas::create([
                                    "nome" => "TechNova Soluções",
                                    "descricao" => "Tecnologia e inovação para o seu negócio",
                                    "logo" => "TechNova Soluções.png"
                                ]);
                                
                                empresas::create([
                                    "nome" => "Bella Moda",
                                    "descricao" => "Estilo, elegância e tendências para você",
                                    "logo" => "Bella Moda.png"
                                ]);
                                
                                empresas::create([
                                    "nome" => "Auto Center Prime",
                                    "descricao" => "Serviços automotivos com qualidade e confiança",
                                    "logo" => "Auto Center Prime.png"
                                ]);
                                
                                
    }
}
