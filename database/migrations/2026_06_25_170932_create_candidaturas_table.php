<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidaturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vagas_id')->constrained('vagas')->onDelete('cascade');
            $table->foreignId('usuarios_id')->constrained('users')->onDelete('cascade');
            $table->text('mensagem')->nullable();
            $table->enum('status', ['pendente', 'aprovado', 'rejeitado'])->default('pendente');

            // SNAPSHOT da vaga no momento da candidatura
            $table->string('vaga_titulo', 100);
            $table->string('vaga_categoria', 150)->nullable();
            $table->decimal('vaga_salario', 8, 2)->nullable();
            $table->string('vaga_cidade', 100);
            $table->string('vaga_sigla', 2);
            $table->string('vaga_descricao_resumida', 260)->nullable();
            $table->string('vaga_descricao_completa', 5500);
            $table->string('vaga_requisito', 600)->nullable();
            $table->string('vaga_beneficio', 1000)->nullable();

            $table->timestamps();

            $table->unique(['vagas_id', 'usuarios_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidaturas');
    }
};
