<?php

namespace App\Console\Commands;

use App\Models\Contrato;
use App\Models\Lancamento;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GerarLancamentosMensais extends Command
{
    /**
     * A assinatura do comando no console.
     * @var string
     */
    protected $signature = 'app:gerar-lancamentos-mensais';

    /**
     * A descrição do comando.
     * @var string
     */
    protected $description = 'Verifica contratos ativos e gera os lançamentos de aluguel para o mês corrente, se ainda não existirem.';

    /**
     * Executa a lógica do comando.
     */
    public function handle()
    {
        $this->info('Iniciando verificação de lançamentos mensais...');
        $hoje = Carbon::now();

        // 1. Busca todos os contratos que estão ativos e dentro do período de vigência.
        $contratosAtivos = Contrato::where('status', 'ativo')
            ->where('data_inicio', '<=', $hoje)
            ->where('data_fim', '>=', $hoje)
            ->get();

        if ($contratosAtivos->isEmpty()) {
            $this->info('Nenhum contrato ativo encontrado para o período. Nenhuma ação necessária.');
            return 0;
        }

        $lancamentosCriados = 0;

        // 2. Itera sobre cada contrato ativo.
        foreach ($contratosAtivos as $contrato) {

            // 3. Verifica se JÁ EXISTE um lançamento para este contrato no mês atual.
            //    Isso é crucial para não criar cobranças duplicadas.
            $lancamentoExistente = Lancamento::where('contrato_id', $contrato->id)
                ->whereYear('data_vencimento', $hoje->year)
                ->whereMonth('data_vencimento', $hoje->month)
                ->exists();

            if (!$lancamentoExistente) {
                // 4. Se não existe, cria o novo lançamento.
                $diaVencimento = min($contrato->dia_vencimento, $hoje->daysInMonth);
                $dataVencimento = $hoje->copy()->day($diaVencimento);

                Lancamento::create([
                    'user_id' => $contrato->user_id,
                    'contrato_id' => $contrato->id,
                    'descricao' => 'Aluguel Ref. ' . $hoje->isoFormat('MMMM/YYYY'),
                    'tipo' => 'receita',
                    'valor' => $contrato->valor_aluguel, // Pega o valor atual do contrato
                    'data_vencimento' => $dataVencimento,
                    'status' => 'pendente',
                ]);

                $lancamentosCriados++;
                $this->line("-> Lançamento criado para o contrato #{$contrato->id} (Inquilino: {$contrato->inquilino->nome})");
            }
        }

        $this->info("Processo finalizado. {$lancamentosCriados} novos lançamentos foram criados.");
        return 0;
    }
}
