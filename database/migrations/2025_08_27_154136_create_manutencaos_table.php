<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('manutencaos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imovel_id')->constrained('imoveis');
            $table->foreignId('inquilino_id')->nullable()->constrained('inquilinos'); // Opcional, para chamados do gestor
            $table->foreignId('user_id')->constrained('users'); // Usuário que gerencia (proprietário/gestor)
            $table->string('titulo');
            $table->text('descricao');
            $table->enum('status', ['aberto', 'em_analise', 'aprovado', 'em_andamento', 'concluido', 'cancelado'])->default('aberto');
            $table->enum('prioridade', ['baixa', 'media', 'alta'])->default('media');
            $table->string('categoria')->nullable(); // Ex: Elétrica, Hidráulica, Estrutural
            $table->decimal('custo_estimado', 8, 2)->nullable();
            $table->decimal('custo_real', 8, 2)->nullable();
            $table->date('data_abertura');
            $table->date('data_fechamento')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manutencaos');
    }
};
