<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contrato extends Model
{
      use HasFactory;

    protected $fillable = [
        'imovel_id',
        'inquilino_id',
        'data_inicio',
        'data_fim',
        'valor_aluguel',
        'dia_vencimento',
        'status',
    ];

       protected $casts = [
        'data_inicio' => 'date:Y-m-d', // <-- ADICIONE ESTA LINHA
        'data_fim' => 'date:Y-m-d',    // <-- ADICIONE ESTA LINHA
    ];

    // Um contrato pertence a um Usuário (dono)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Um contrato pertence a um Imóvel
    public function imovel(): BelongsTo
    {
        return $this->belongsTo(Imovel::class);
    }

    // Um contrato pertence a um Inquilino
    public function inquilino(): BelongsTo
    {
        return $this->belongsTo(Inquilino::class);
    }
}
