<?php

namespace App\Http\Controllers\Api;

use App\Models\Contrato;
use App\Http\Controllers\Controller;
use App\Models\Lancamento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ContratoController extends Controller
{
    public function index()
    {
        // Usamos 'with()' para carregar os relacionamentos e evitar o problema N+1
        return Auth::user()->contratos()->with(['imovel', 'inquilino'])->latest()->get();
    }

    public function store(Request $request)
    {
        // 1. A validação continua a mesma, está perfeita.
        $validated = $request->validate([
            'imovel_id' => 'required|exists:imoveis,id',
            'inquilino_id' => 'required|exists:inquilinos,id',
            'data_inicio' => 'required|date',
            'data_fim' => 'required|date|after:data_inicio',
            'valor_aluguel' => 'required|numeric|min:0',
            'dia_vencimento' => 'required|integer|min:1|max:31',
        ]);

        // Verificações de permissão continuam ótimas.
        Auth::user()->imoveis()->findOrFail($validated['imovel_id']);
        Auth::user()->inquilinos()->findOrFail($validated['inquilino_id']);

        // Formatação de datas
        $validated['data_inicio'] = Carbon::parse($validated['data_inicio'])->format('Y-m-d');
        $validated['data_fim'] = Carbon::parse($validated['data_fim'])->format('Y-m-d');

        // 2. Criação do contrato (continua igual)
        $contrato = Auth::user()->contratos()->create($validated);

        $dataInicio = Carbon::parse($contrato->data_inicio);
        $diaVencimento = min($contrato->dia_vencimento, $dataInicio->daysInMonth);

        Lancamento::create([
            'user_id' => Auth::id(),
            'contrato_id' => $contrato->id,
            'descricao' => 'Aluguel Ref. ' . $dataInicio->isoFormat('MMMM/YYYY'),
            'tipo' => 'receita',
            'valor' => $contrato->valor_aluguel,
            'data_vencimento' => $dataInicio->copy()->day($diaVencimento),
            'status' => 'pendente',
            'referencia_id'   => $contrato->id,
            'referencia_type' => \App\Models\Contrato::class,
        ]);

        // 4. Retornamos a resposta com o status HTTP correto para "Criado".
        return response()->json($contrato->load(['imovel', 'inquilino']), 201);
    }

    public function update(Request $request, Contrato $contrato)
    {
        // 1. Verificação de Autorização (Opcional, mas recomendado)
        // Garante que o usuário logado só pode editar seus próprios contratos.
        if ($contrato->user_id !== Auth::id()) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        // 2. Validação dos Dados
        $validated = $request->validate([
            // As regras são 'sometimes' porque o usuário pode não querer alterar todos os campos
            'imovel_id' => 'sometimes|required|exists:imoveis,id',
            'inquilino_id' => 'sometimes|required|exists:inquilinos,id',
            'data_inicio' => 'sometimes|required|date',
            'data_fim' => 'sometimes|required|date|after:data_inicio',
            'valor_aluguel' => 'sometimes|required|numeric|min:0',
            'dia_vencimento' => 'sometimes|required|integer|min:1|max:31',
            'status' => 'sometimes|required|in:ativo,encerrado,pendente'
        ]);

        // 3. Atualiza o Contrato
        $contrato->update($validated);

        // 4. Retorna o contrato atualizado com os relacionamentos
        return response()->json($contrato->load(['imovel', 'inquilino']));
    }

    public function show(Contrato $contrato)
    {
        // Verificação de Autorização: Garante que o usuário logado
        // só pode ver os seus próprios contratos. Essencial para a segurança!
        if ($contrato->user_id !== Auth::id()) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        // Retorna o contrato encontrado, carregando os dados do imóvel e do inquilino.
        return response()->json($contrato->load(['imovel', 'inquilino']));
    }

    public function encerrar(Contrato $contrato)
    {
        try {
            DB::transaction(function () use ($contrato) {
                // 2.1. Encontra e cancela todos os lançamentos PENDENTES e FUTUROS deste contrato.
                $contrato->lancamentos()
                    ->where('status', 'pendente')
                    ->where('data_vencimento', '>=', now()) // Apenas lançamentos com vencimento de hoje em diante
                    ->update(['status' => 'cancelado']);

                // 2.2. Atualiza o status do próprio contrato para 'encerrado'.
                $contrato->update(['status' => 'encerrado']);
            });

            // 3. Resposta de Sucesso
            return response()->json(['message' => 'Contrato encerrado e lançamentos futuros cancelados com sucesso.']);
        } catch (\Exception $e) {
            // Em caso de qualquer erro, a transação é revertida automaticamente.
            Log::error('Erro ao encerrar contrato: ' . $e->getMessage()); // Opcional: logar o erro
            return response()->json(['message' => 'Ocorreu um erro ao tentar encerrar o contrato.'], 500);
        }
    }
}
