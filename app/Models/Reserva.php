<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'imovel_id',
        'inquilino_id',
        'data_checkin',
        'data_checkout',
        'numero_hospedes',
        'valor_total_reserva',
        'status',
        'observacoes',
    ];

    // Prevenimos o erro de formato de data que já conhecemos!
    protected $casts = [
        'data_checkin' => 'date:Y-m-d',
        'data_checkout' => 'date:Y-m-d',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function imovel(): BelongsTo
    {
        return $this->belongsTo(Imovel::class);
    }

    // Podemos chamar de 'hospede' para ficar mais claro, mas a relação é com o model Inquilino
    public function inquilino(): BelongsTo
    {
        return $this->belongsTo(Inquilino::class, 'inquilino_id');
    }
}
