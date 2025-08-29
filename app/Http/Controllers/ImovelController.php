<?php

namespace App\Http\Controllers;

use App\Models\Imovel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreImovelRequest;
use App\Http\Requests\UpdateImovelRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ImovelController extends Controller
{
    public function index()
    {
        return Imovel::all();
    }
    public function create()
    {
        //
    }

    public function store(StoreImovelRequest $request)
    {
        $validatedData = $request->validated();
        $imovel = Imovel::create($validatedData);
        return response()->json($imovel, 201);
    }
    public function show(Imovel $imovel)
    {
        return $imovel;
    }
    public function edit(Imovel $imovel)
    {
        //
    }
    public function update(UpdateImovelRequest $request, $imovel)
    {
        $casa = Imovel::findOrFail($imovel);

        // 3. Atualize os dados da casa
        $casa->update($request->all());

        return response()->json($casa);
    }

    public function destroy(string $id)
    {
        $casa = Imovel::findOrFail($id);
        $casa->delete();

        // Retorna uma resposta de sucesso sem conteúdo (padrão para DELETE)
        return response()->json(['message' => 'Casa excluída com sucesso!'], 200);
    }
}
