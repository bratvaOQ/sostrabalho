<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('usuario_bloqueios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bloqueador_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bloqueado_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['bloqueador_id', 'bloqueado_id']);
            $table->index(['bloqueado_id', 'bloqueador_id']);
        });

        Schema::create('denuncias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('denunciante_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('usuario_denunciado_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vaga_id')->nullable()->constrained('vagas')->nullOnDelete();
            $table->string('motivo', 60);
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('pendente');
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denuncias');
        Schema::dropIfExists('usuario_bloqueios');
    }
};
