<?php

use App\Http\Controllers\Api\ContratoController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InquilinoController;
use App\Http\Controllers\Api\LancamentoController;
use App\Http\Controllers\Api\TarefaController;
use App\Http\Controllers\Api\TipoTarefaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ImovelController;
use App\Http\Controllers\ManutencaoController;
use App\Http\Controllers\ReservaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisterController::class, 'store']);
Route::post('/login', [LoginController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::get('/dashboard/summary', [DashboardController::class, 'getSummary']);
    Route::get('/dashboard/stats', [DashboardController::class, 'index']);

    Route::apiResource('imoveis', ImovelController::class);
    Route::post('/imoveis/{imovel}/reservas', [ReservaController::class, 'store']);
    Route::get('/reservas', [ReservaController::class, 'index']);
    Route::get('/reservas/{reserva}', [ReservaController::class, 'show']);
    Route::patch('contratos/{contrato}/encerrar', [ContratoController::class, 'encerrar']);

    // Rota para ATUALIZAR os dados de uma reserva
    Route::put('/reservas/{reserva}', [ReservaController::class, 'update']);

    // Rota para DELETAR uma reserva
    Route::delete('/reservas/{reserva}', [ReservaController::class, 'destroy']);

    // Rota específica para mudar APENAS o status (mais simples que um update completo)
    Route::patch('/reservas/{reserva}/status', [ReservaController::class, 'updateStatus']);
    Route::apiResource('inquilinos', InquilinoController::class);
    Route::apiResource('contratos', ContratoController::class);
    Route::apiResource('lancamentos', LancamentoController::class);
    Route::apiResource('manutencoes', ManutencaoController::class);
     Route::apiResource('tarefas', TarefaController::class);

    // Cria apenas a rota de listagem (index) para os tipos de tarefa.
    Route::apiResource('tipos-tarefa', TipoTarefaController::class)->only(['index']);
    Route::patch('tarefas/{tarefa}/status', [TarefaController::class, 'updateStatus']);

});
