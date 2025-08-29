<?php

namespace App\Http\Controllers\Api;

use App\Models\Lancamento;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LancamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Auth::user()
            ->lancamentos()
            ->with(['contrato.imovel', 'contrato.inquilino', 'imovel'])
            ->latest('data_vencimento')
            ->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'contrato_id' => 'nullable|exists:contratos,id',
            'imovel_id' => 'nullable|exists:imoveis,id',
            'descricao' => 'required|string|max:255',
            'valor' => 'required|numeric|min:0',
            'data_vencimento' => 'required|date',
        ]);

        $validated['data_vencimento'] = Carbon::parse($validated['data_vencimento'])->format('Y-m-d');

        // --- LÓGICA DE REFERÊNCIA CORRIGIDA E MAIS SEGURA ---
        $referencia_id = null;
        $tipo_referencia = null;

        if ($request->filled('contrato_id')) {
            $referencia_id = $validated['contrato_id'];
            $tipo_referencia = 'App\\Models\\Contrato';
        } elseif ($request->filled('imovel_id')) {
            $referencia_id = $validated['imovel_id'];
            $tipo_referencia = 'App\\Models\\Imovel';
        }

        // A partir daqui, as variáveis sempre terão um valor (null ou o ID/tipo)
        // Isso evita o erro de "undefined array key" e "doesn't have a default value"
        // --- FIM DA LÓGICA DE REFERÊNCIA CORRIGIDA ---

        DB::beginTransaction();

        try {
            $dadosParaSalvar = array_merge($validated, [
                'user_id' => Auth::id(),
                'tipo' => 'despesa',
                'status' => 'pago',
                'data_pagamento' => Carbon::parse($validated['data_vencimento'])->format('Y-m-d'),
                'referencia_id' => $referencia_id,
                'referencia_type' => $tipo_referencia,
            ]);

            $lancamento = Lancamento::create($dadosParaSalvar);

            DB::commit();

            return response()->json($lancamento->load(['contrato.imovel', 'contrato.inquilino', 'imovel']), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erro ao salvar o lançamento.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Lancamento $lancamento)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Lancamento $lancamento)
    {

        // Validação flexível
        $validated = $request->validate([
            'contrato_id' => 'sometimes|nullable|exists:contratos,id',
            'imovel_id' => 'sometimes|nullable|exists:imoveis,id', // <--- NOVO CAMPO DE VALIDAÇÃO
            'descricao' => 'sometimes|required|string|max:255',
            'valor' => 'sometimes|required|numeric|min:0',
            'data_vencimento' => 'sometimes|required|date',
            'status' => 'sometimes|required|string|in:pago,pendente', // Adicionei 'pendente'
            'data_pagamento' => 'sometimes|nullable|date', // 'nullable' pois pode ser removido
        ]);

        // Formatação das datas
        if (isset($validated['data_pagamento'])) {
            $validated['data_pagamento'] = Carbon::parse($validated['data_pagamento'])->format('Y-m-d');
        }
        if (isset($validated['data_vencimento'])) {
            $validated['data_vencimento'] = Carbon::parse($validated['data_vencimento'])->format('Y-m-d');
        }

        $lancamento->update($validated);

        return response()->json($lancamento->load(['contrato.imovel', 'contrato.inquilino', 'imovel']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lancamento $lancamento)
    {
        // Regra de Negócio: Apenas lançamentos do tipo 'despesa' podem ser excluídos.
        if ($lancamento->tipo !== 'despesa') {
            return response()->json(['message' => 'Apenas despesas podem ser excluídas.'], 403);
        }

        $lancamento->delete();

        // Retorna uma resposta de sucesso sem conteúdo.
        return response()->noContent();
    }
}
