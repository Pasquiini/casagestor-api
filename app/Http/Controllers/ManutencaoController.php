<?php

namespace App\Http\Controllers;

use App\Models\Manutencao;
use App\Http\Controllers\Controller;
use App\Models\Lancamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManutencaoController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $manutencoes = Manutencao::with(['imovel:id,titulo', 'inquilino:id,nome'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($manutencoes);
    }

    /**
     * Cria um novo chamado de manutenção.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'imovel_id' => 'required|exists:imoveis,id',
            'titulo' => 'required|string|max:255',
            'descricao' => 'required|string',
            'prioridade' => 'required|in:baixa,media,alta',
            'categoria' => 'nullable|string',
            'custo_real' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $manutencao = new Manutencao($validatedData);
            $manutencao->user_id = Auth::id();
            $manutencao->data_abertura = now();

            $hasCost = isset($validatedData['custo_real']) && $validatedData['custo_real'] > 0;
            $manutencao->status = $hasCost ? 'aprovado' : 'aberto';

            $manutencao->save();

            if ($hasCost) {
                Lancamento::create([
                    'imovel_id' => $manutencao->imovel_id, // **CORREÇÃO: ENVIANDO O IMOVEL_ID**
                    'user_id' => $manutencao->user_id,
                    'tipo' => 'despesa',
                    'descricao' => "Manutenção de Imóvel: " . $manutencao->titulo,
                    'valor' => $validatedData['custo_real'],
                    'status' => 'pago',
                    'data_vencimento' => now(),
                    'data_pagamento' => now(),
                    'referencia_id' => $manutencao->id, // **CORREÇÃO: SALVANDO O ID DA MANUTENÇÃO**
                    'tipo_referencia' => 'App\\Models\\Manutencao', // **CORREÇÃO: SALVANDO O TIPO DA REFERÊNCIA**
                ]);
            }

            DB::commit();

            return response()->json($manutencao, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erro ao criar a manutenção e a despesa.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Exibe os detalhes de uma manutenção.
     */
    public function show(Manutencao $manutencao)
    {

        $manutencao->load(['imovel', 'inquilino']);
        return response()->json($manutencao);
    }
}
