<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tarefa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TarefaController extends Controller
{
    public function index(Request $request)
    {
        // Começamos com a query base, sem executá-la
        $query = Tarefa::query();

        // --- APLICAÇÃO DOS FILTROS DINAMICAMENTE ---
        $query->when($request->input('busca'), function ($q, $busca) {
            return $q->where('titulo', 'like', "%{$busca}%");
        });

        $query->when($request->input('imovel_id'), function ($q, $imovelId) {
            return $q->where('imovel_id', $imovelId);
        });

        $query->when($request->input('status'), function ($q, $status) {
            return $q->where('status', $status);
        });

        $query->when($request->input('responsavel_id'), function ($q, $responsavelId) {
            return $q->where('responsavel_id', $responsavelId);
        });

        // --- CÁLCULO DOS KPIs SOBRE A QUERY JÁ FILTRADA ---
        $kpis = [
            'pendentes' => (clone $query)->where('status', 'pendente')->count(),
            'em_andamento' => (clone $query)->where('status', 'em_andamento')->count(),
            'concluidas_mes' => (clone $query)->where('status', 'concluida')
                ->whereBetween('concluida_em', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'atrasadas' => (clone $query)->where('data_prazo', '<', now())
                ->whereNotIn('status', ['concluida', 'cancelada'])
                ->count(),
        ];

        // Finalmente, buscamos a lista de tarefas para a tabela, com os relacionamentos
        $tarefas = $query->with(['tipo', 'responsavel', 'imovel'])->latest()->get();

        return response()->json([
            'kpis' => $kpis,
            'tarefas' => $tarefas
        ]);
    }

    /**
     * Cria uma nova tarefa.
     */
    public function store(Request $request)
    {
        // Validação dos dados recebidos
        $dadosValidados = $request->validate([
            'imovel_id' => 'required|exists:imoveis,id',
            'tipo_tarefa_id' => 'required|exists:tipos_tarefa,id',
            'responsavel_id' => 'nullable|exists:usuarios,id',
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'prioridade' => 'required|in:baixa,media,alta',
            'data_prazo' => 'nullable|date',
        ]);

        // Adiciona o ID do usuário logado como o criador da tarefa
        $dadosValidados['criado_por_id'] = Auth::id();

        // Cria a tarefa no banco de dados
        $tarefa = Tarefa::create($dadosValidados);

        // Retorna a tarefa recém-criada com o status HTTP 201 (Created)
        return response()->json($tarefa, 201);
    }

    public function show(Tarefa $tarefa)
    {
        $tarefa->load(['tipo', 'responsavel', 'imovel', 'criadoPor', 'comentarios.usuario']);

        return response()->json($tarefa);
    }

    public function update(Request $request, Tarefa $tarefa)
    {
        // A validação é similar à do método store, mas adaptada para atualização
        $dadosValidados = $request->validate([
            'imovel_id' => 'sometimes|required|exists:imoveis,id',
            'tipo_tarefa_id' => 'sometimes|required|exists:tipos_tarefa,id',
            'responsavel_id' => 'nullable|exists:usuarios,id',
            'titulo' => 'sometimes|required|string|max:255',
            'descricao' => 'nullable|string',
            'status' => 'sometimes|required|in:pendente,em_andamento,concluida,cancelada',
            'prioridade' => 'sometimes|required|in:baixa,media,alta',
            'data_prazo' => 'nullable|date',
        ]);

        // --- LÓGICA DE NEGÓCIO EXEMPLO ---
        // Se o status está sendo alterado para 'concluida' e a tarefa ainda não tem uma data de conclusão,
        // nós preenchemos a data de conclusão automaticamente com a data e hora atuais.
        if (isset($dadosValidados['status']) && $dadosValidados['status'] == 'concluida' && is_null($tarefa->concluida_em)) {
            $dadosValidados['concluida_em'] = now();
        }

        // Atualiza a tarefa com os dados validados
        $tarefa->update($dadosValidados);

        // Retorna a tarefa com os dados atualizados (usamos fresh() para pegar a versão mais recente do banco)
        return response()->json($tarefa->fresh()->load(['tipo', 'responsavel']));
    }

    public function destroy(Tarefa $tarefa)
    {
        $tarefa->delete();

        // Retorna uma resposta vazia com o status 204 (No Content),
        // que é o padrão para exclusões bem-sucedidas em APIs RESTful.
        return response()->json(null, 204);
    }

    public function updateStatus(Request $request, Tarefa $tarefa)
    {
        $dadosValidados = $request->validate([
            'status' => 'required|in:pendente,em_andamento,concluida,cancelada',
        ]);

        // Lógica de negócio para data de conclusão
        if ($dadosValidados['status'] == 'concluida' && is_null($tarefa->concluida_em)) {
            $tarefa->concluida_em = now();
        }

        $tarefa->status = $dadosValidados['status'];
        $tarefa->save();

        return response()->json($tarefa->fresh()->load(['tipo', 'responsavel']));
    }
}
