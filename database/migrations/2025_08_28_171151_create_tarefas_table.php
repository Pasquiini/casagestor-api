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
        Schema::create('tarefas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imovel_id')->constrained('imoveis')->onDelete('cascade');
            $table->foreignId('tipo_tarefa_id')->constrained('tipos_tarefa');
            $table->foreignId('responsavel_id')->nullable()->constrained('inquilinos');
            $table->foreignId('criado_por_id')->constrained('users');
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('status')->default('pendente');
            $table->string('prioridade')->default('media');
            $table->dateTime('data_prazo')->nullable();
            $table->dateTime('concluida_em')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarefas');
    }
};
