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
        Schema::create('imoveis', function (Blueprint $table) {
            $table->id(); // Identificador único para cada imóvel
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Chave para o usuário proprietário

            $table->string('titulo', 200); // Ex: "Casa de praia com piscina em Ubatuba"
            $table->text('descricao'); // Descrição detalhada do imóvel
            $table->string('endereco');
            $table->string('cidade');
            $table->string('estado', 2);
            $table->string('cep', 9);

            $table->enum('tipo', ['casa', 'apartamento', 'chale', 'kitnet']);
            $table->enum('status', ['disponivel', 'alugado', 'em_manutencao', 'desativado'])->default('disponivel');

            $table->integer('quartos');
            $table->integer('banheiros');
            $table->integer('hospedes'); // Capacidade máxima

            $table->decimal('preco_diaria', 10, 2)->nullable();
            $table->decimal('preco_mensal', 10, 2)->nullable();

            $table->timestamps(); // Campos created_at e updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('imovels');
    }
};
