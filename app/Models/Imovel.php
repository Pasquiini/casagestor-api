<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Imovel extends Model
{
    use HasFactory;

    protected $table = 'imoveis';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'titulo',
        'descricao',
        'endereco',
        'cidade',
        'estado',
        'cep',
        'tipo',
        'status',
        'quartos',
        'banheiros',
        'hospedes',
        'preco_diaria',
        'preco_mensal',
        'tipo_gestao'
    ];

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }
}
