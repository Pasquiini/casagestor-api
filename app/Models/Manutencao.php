<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Manutencao extends Model
{
    use HasFactory;

    /**
     * Os atributos que são preenchidos em massa.
     *
     * @var array
     */
    protected $fillable = [
        'imovel_id',
        'inquilino_id',
        'user_id',
        'titulo',
        'descricao',
        'status',
        'prioridade',
        'categoria',
        'custo_estimado',
        'custo_real',
        'data_abertura',
        'data_fechamento',
    ];

    /**
     * Relacionamento com a model Imovel.
     */
    public function imovel()
    {
        return $this->belongsTo(Imovel::class);
    }

    /**
     * Relacionamento com a model Inquilino.
     */
    public function inquilino()
    {
        return $this->belongsTo(Inquilino::class);
    }

    /**
     * Relacionamento com a model User (Gestor/Proprietário).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
