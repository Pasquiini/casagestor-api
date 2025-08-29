<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateImovelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Provisoriamente, qualquer um pode criar
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id'       => 'required|integer|exists:users,id', // Garante que o usuário proprietário exista
            'titulo'        => 'required|string|max:200',
            'descricao'     => 'nullable|string',
            'endereco'      => 'required|string|max:255',
            'cidade'        => 'required|string|max:100',
            'estado'        => 'required|string|size:2',
            'cep'           => 'required|string|max:9',
            'tipo'          => 'required|in:casa,apartamento,chale,kitnet', // Garante que o tipo seja um dos valores permitidos
            'status'        => 'sometimes|in:disponivel,alugado,em_manutencao,desativado',
            'quartos'       => 'required|integer|min:0',
            'banheiros'     => 'required|integer|min:0',
            'hospedes'      => 'required|integer|min:1',
            'preco_diaria'  => 'nullable|numeric|min:0',
            'preco_mensal'  => 'nullable|numeric|min:0',
            'tipo_gestao' => 'required|string|in:mensal,temporada',
        ];
    }
}
