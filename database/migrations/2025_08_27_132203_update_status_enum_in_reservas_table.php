<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reservas', function (Blueprint $table) {
            // Define a lista completa e correta de todos os status permitidos
            $allowed = ['pendente', 'confirmada', 'hospedado', 'finalizada', 'cancelada'];

            // Usa o método change() para modificar a coluna 'status'
            $table->enum('status', $allowed)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reservas', function (Blueprint $table) {
            // Define a lista antiga de status para o caso de rollback
            $oldAllowed = ['pendente', 'confirmada', 'cancelada'];

            // Reverte a coluna 'status' para a definição anterior
            $table->enum('status', $oldAllowed)->change();
        });
    }
};
