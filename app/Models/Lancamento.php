<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lancamento extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'contrato_id',
        'imovel_id',
        'descricao',
        'tipo',
        'valor',
        'data_vencimento',
        'status',
        'data_pagamento',
        'referencia_id',
        'referencia_type',
    ];

    protected $casts = [
        'data_vencimento' => 'date:Y-m-d',
        'data_pagamento' => 'date:Y-m-d',
    ];

    /**
     * Define o relacionamento: um Lancamento pertence a um User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define o relacionamento: um Lancamento pertence a um Contrato.
     */
    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function imovel()
    {
        return $this->belongsTo(Imovel::class);
    }
}
