<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Imovel;
use App\Models\Lancamento;
use App\Models\Manutencao; // IMPORTAR O MODEL DE MANUTENÇÃO
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Retorna um resumo completo com indicadores para a dashboard principal.
     */
    public function getSummary()
    {
        $user = Auth::user();
        $now = Carbon::now();

        // --- CÁLCULOS FINANCEIROS ---
        $lancamentosMes = Lancamento::where('user_id', $user->id)
            ->whereYear('data_pagamento', $now->year)
            ->whereMonth('data_pagamento', $now->month)
            ->where('status', 'pago')
            ->get();

        $receitaMensal = $lancamentosMes->where('tipo', 'receita')->sum('valor');
        $despesaMensal = $lancamentosMes->where('tipo', 'despesa')->sum('valor');

        $atrasados = Lancamento::where('user_id', $user->id)
            ->where('tipo', 'receita')
            ->where('status', 'atrasado')
            ->sum('valor');

        // --- CÁLCULOS OPERACIONAIS ---
        $totalImoveis = Imovel::where('user_id', $user->id)->count();
        $imoveisAlugados = Contrato::where('user_id', $user->id)->where('status', 'ativo')->count();
        $taxaOcupacao = ($totalImoveis > 0) ? ($imoveisAlugados / $totalImoveis) * 100 : 0;

        // NOVO: Contagem de manutenções abertas
        $manutencoesAbertas = Manutencao::where('user_id', $user->id)
            ->whereIn('status', ['aberto', 'em_andamento'])
            ->count();

        // --- CONTRATOS A VENCER ---
        $contratosAVencer = Contrato::where('user_id', $user->id)
            ->where('status', 'ativo')
            ->whereBetween('data_fim', [$now, $now->copy()->addDays(60)])
            ->with(['imovel:id,titulo', 'inquilino:id,nome']) // Carrega apenas colunas necessárias
            ->orderBy('data_fim', 'asc')
            ->get();

        // NOVO: DADOS PARA O GRÁFICO (Últimos 6 meses)
        $chartData = $this->getMonthlyChartData($user->id);

        // NOVO: PRÓXIMOS EVENTOS (Timeline)
        $upcomingEvents = $this->getUpcomingEvents($user->id);


        // --- MONTA A RESPOSTA FINAL E COMPLETA ---
        return response()->json([
            'financial_summary' => [
                'monthly_revenue' => $receitaMensal,
                'monthly_expenses' => $despesaMensal,
                'net_profit' => $receitaMensal - $despesaMensal, // Alterado para net_profit
                'overdue_amount' => $atrasados,
            ],
            'operational_summary' => [
                'occupancy_rate' => round($taxaOcupacao, 2),
                'total_properties' => $totalImoveis,
                'occupied_properties' => $imoveisAlugados, // Alterado para occupied_properties
                'open_maintenance_requests' => $manutencoesAbertas,
            ],
            'expiring_contracts' => $contratosAVencer,
            'monthly_chart_data' => $chartData,
            'upcoming_events' => $upcomingEvents
        ]);
    }

    /**
     * NOVO: Função auxiliar para gerar os dados do gráfico.
     */
    private function getMonthlyChartData($userId)
    {
        $endDate = Carbon::now();
        $startDate = Carbon::now()->subMonths(5)->startOfMonth();

        $lancamentos = Lancamento::where('user_id', $userId)
            ->where('status', 'pago')
            ->whereBetween('data_pagamento', [$startDate, $endDate])
            ->select(
                DB::raw('YEAR(data_pagamento) as year'),
                DB::raw('MONTH(data_pagamento) as month'),
                DB::raw("SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as receitas"),
                DB::raw("SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as despesas")
            )
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        $labels = [];
        $revenueData = [];
        $expenseData = [];

        // Formata os meses para o gráfico
        for ($i = 0; $i < 6; $i++) {
            $date = $startDate->copy()->addMonths($i);
            $labels[] = $date->isoFormat('MMM'); // Ex: 'ago'
            $monthData = $lancamentos->firstWhere('month', $date->month);

            $revenueData[] = $monthData->receitas ?? 0;
            $expenseData[] = $monthData->despesas ?? 0;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Receitas', 'backgroundColor' => '#22c55e', 'data' => $revenueData],
                ['label' => 'Despesas', 'backgroundColor' => '#ef4444', 'data' => $expenseData],
            ]
        ];
    }

    /**
     * NOVO: Função auxiliar para buscar os próximos eventos.
     */
    private function getUpcomingEvents($userId)
    {
        $now = Carbon::now();
        $limitDate = $now->copy()->addDays(30);
        $events = [];

        // Vencimento de Contratos
        $contratos = Contrato::where('user_id', $userId)->whereBetween('data_fim', [$now, $limitDate])->get();
        foreach ($contratos as $contrato) {
            $events[] = ['description' => 'Fim do contrato: ' . $contrato->inquilino->nome, 'date' => $contrato->data_fim, 'icon' => 'pi-file', 'color' => '#ef4444'];
        }

        // Vencimento de Aluguéis (pendentes)
        $alugueis = Lancamento::where('user_id', $userId)->where('tipo', 'receita')->where('status', 'pendente')->whereBetween('data_vencimento', [$now, $limitDate])->get();
         foreach ($alugueis as $aluguel) {
            $events[] = ['description' => 'Venc. Aluguel: ' . $aluguel->descricao, 'date' => $aluguel->data_vencimento, 'icon' => 'pi-dollar', 'color' => '#22c55e'];
        }

        // Vencimento de Despesas (pendentes)
        $despesas = Lancamento::where('user_id', $userId)->where('tipo', 'despesa')->where('status', 'pendente')->whereBetween('data_vencimento', [$now, $limitDate])->get();
        foreach ($despesas as $despesa) {
            $events[] = ['description' => 'Venc. Despesa: ' . $despesa->descricao, 'date' => $despesa->data_vencimento, 'icon' => 'pi-arrow-down', 'color' => '#f97316'];
        }

        // Ordena todos os eventos por data e pega os 5 mais próximos
        usort($events, fn($a, $b) => $a['date'] <=> $b['date']);

        return array_slice($events, 0, 5);
    }
}
