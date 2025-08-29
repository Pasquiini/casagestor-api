<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarefa extends Model
{
    use HasFactory;

    protected $table = 'tarefas';

    protected $fillable = [
        'imovel_id',
        'tipo_tarefa_id',
        'responsavel_id',
        'criado_por_id',
        'titulo',
        'descricao',
        'status',
        'prioridade',
        'data_prazo',
        'concluida_em',
    ];

    protected $casts = [
        'data_prazo' => 'datetime',
        'concluida_em' => 'datetime',
    ];
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoTarefa::class, 'tipo_tarefa_id');
    }

    public function imovel(): BelongsTo
    {
        // Assumindo que você tem um Model 'Imovel'
        return $this->belongsTo(Imovel::class, 'imovel_id');
    }

    public function responsavel(): BelongsTo
    {
        // O responsável é um usuário
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    public function criadoPor(): BelongsTo
    {
        // Quem criou a tarefa também é um usuário
        return $this->belongsTo(User::class, 'criado_por_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(TarefaComentario::class, 'tarefa_id');
    }
}
