<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoTarefa extends Model
{
    use HasFactory;

    protected $table = 'tipos_tarefa';

    protected $fillable = ['nome', 'slug'];

    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class, 'tipo_tarefa_id');
    }
}
