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
        Schema::create('inquilinos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nome');
            $table->string('email'); // <-- Remove o ->unique() daqui
            $table->string('telefone')->nullable();
            $table->string('cpf');     // <-- Remove o ->unique() daqui
            $table->date('data_nascimento')->nullable();
            $table->timestamps();

            // Adiciona as chaves únicas compostas aqui
            $table->unique(['user_id', 'email']);
            $table->unique(['user_id', 'cpf']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inquilinos');
    }
};
