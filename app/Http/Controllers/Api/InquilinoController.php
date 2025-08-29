<?php

namespace App\Http\Controllers\Api;

use App\Models\Inquilino;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InquilinoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Auth::user()->inquilinos()->latest()->get();
    }

    // Criar um novo inquilino PARA O USUÁRIO LOGADO
    public function store(Request $request)
    {

        if($request['status'] === null){
            $request['status'] = 'Ativo';
        }
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('inquilinos')->where(function ($query) {
                    return $query->where('user_id', Auth::id());
                })
            ],
            'cpf' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('inquilinos')->where(function ($query) {
                    return $query->where('user_id', Auth::id());
                })
            ],
            'telefone' => 'nullable|string|max:15',
            'data_nascimento' => 'nullable|date',
            'status' => 'required|string|in:Ativo,Inativo,Inadimplente', // Validação para o status
        ]);

        $inquilino = $request->user()->inquilinos()->create($validated);

        return response()->json($inquilino, 201);
    }


    /**
     * Display the specified resource.
     */
    public function show(Inquilino $inquilino)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Inquilino $inquilino)
    {

        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                // A regra 'unique' precisa ignorar o ID do inquilino atual durante a edição.
                Rule::unique('inquilinos')->ignore($inquilino->id)->where(function ($query) {
                    return $query->where('user_id', Auth::id());
                })
            ],
            'cpf' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('inquilinos')->ignore($inquilino->id)->where(function ($query) {
                    return $query->where('user_id', Auth::id());
                })
            ],
            'telefone' => 'nullable|string|max:15',
            'data_nascimento' => 'nullable|date',
            'status' => 'required|string|in:Ativo,Inativo,Inadimplente',
        ]);

        $inquilino->update($validated);

        return response()->json($inquilino);
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inquilino $inquilino)
    {

        $inquilino->delete();

        // Retorna uma resposta vazia com status 204 (No Content), indicando sucesso.
        return response()->noContent();
    }
}
