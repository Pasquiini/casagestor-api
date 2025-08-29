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
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // O dono do imóvel (gestor)
            $table->foreignId('imovel_id')->constrained('imoveis')->onDelete('cascade'); // O imóvel que foi reservado
            $table->foreignId('inquilino_id')->constrained('inquilinos')->onDelete('cascade'); // O hóspede

            $table->date('data_checkin');
            $table->date('data_checkout');
            $table->integer('numero_hospedes')->default(1);
            $table->decimal('valor_total_reserva', 10, 2); // O valor final calculado para a estadia

            $table->enum('status', ['pendente', 'confirmada', 'cancelada', 'concluida'])->default('pendente');

            $table->text('observacoes')->nullable(); // Um campo para notas adicionais

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
