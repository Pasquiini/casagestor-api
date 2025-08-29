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
        Schema::create('contratos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // 1. Apenas crie as colunas com o tipo correto
            $table->unsignedBigInteger('imovel_id');
            $table->unsignedBigInteger('inquilino_id');

            // Detalhes do Contrato
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->decimal('valor_aluguel', 10, 2);
            $table->integer('dia_vencimento');
            $table->string('status')->default('ativo');
            $table->timestamps();

            // 2. Defina as chaves estrangeiras explicitamente com o nome correto da tabela
            $table->foreign('imovel_id')->references('id')->on('imoveis')->onDelete('cascade');
            $table->foreign('inquilino_id')->references('id')->on('inquilinos')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contratos');
    }
};
