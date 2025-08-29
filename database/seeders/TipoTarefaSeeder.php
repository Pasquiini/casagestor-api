<?php

namespace Database\Seeders;

use App\Models\TipoTarefa;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
class TipoTarefaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
   public function run(): void
    {
        // Lista de tipos de tarefa padrão
        $tipos = [
            ['nome' => 'Limpeza Pós-Hospedagem'],
            ['nome' => 'Limpeza de Manutenção'],
            ['nome' => 'Manutenção Corretiva'],
            ['nome' => 'Manutenção Preventiva'],
            ['nome' => 'Vistoria de Entrada'],
            ['nome' => 'Vistoria de Saída'],
            ['nome' => 'Jardinagem'],
            ['nome' => 'Entrega de Chaves'],
            ['nome' => 'Abastecimento de Itens'],
        ];

        // Itera sobre a lista e cria os registros no banco
        foreach ($tipos as $tipo) {
            // updateOrCreate evita a criação de duplicados se o seeder for executado mais de uma vez
            TipoTarefa::updateOrCreate(
                ['slug' => Str::slug($tipo['nome'])], // Condição para verificar se já existe
                ['nome' => $tipo['nome']] // Dados para criar ou atualizar
            );
        }
    }
}
