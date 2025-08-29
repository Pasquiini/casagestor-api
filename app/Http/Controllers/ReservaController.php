<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Http\Controllers\Controller;
use App\Models\Imovel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReservaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Reserva::query()->with(['imovel', 'inquilino']);

        // --- FILTROS DINÂMICOS ---

        if ($request->filled('imovel_id')) {
            $query->where('imovel_id', $request->input('imovel_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // NOVO: Filtro por Mês e Ano (ex: ?mes=8&ano=2025)
        if ($request->filled('mes') && $request->filled('ano')) {
            $query->whereMonth('data_checkin', $request->input('mes'))
                ->whereYear('data_checkin', $request->input('ano'));
        }
        // NOVO: Filtro por Intervalo de Datas (ex: ?inicio=...&fim=...)
        elseif ($request->filled('inicio') && $request->filled('fim')) {
            $inicio = Carbon::parse($request->input('inicio'))->startOfDay();
            $fim = Carbon::parse($request->input('fim'))->endOfDay();

            // Lógica para encontrar reservas que "tocam" o intervalo selecionado
            $query->where(function ($q) use ($inicio, $fim) {
                $q->where('data_checkin', '<=', $fim)
                    ->where('data_checkout', '>=', $inicio);
            });
        }

        $query->orderBy('data_checkin', 'asc');
        return response()->json($query->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Imovel $imovel)
    {
        $validated = $request->validate([
            'inquilino_id' => 'required|exists:inquilinos,id',
            'data_checkin' => 'required|date|after_or_equal:today',
            'data_checkout' => 'required|date|after:data_checkin',
            'numero_hospedes' => 'required|integer|min:1',
            'valor_total_reserva' => 'required|numeric|min:0',
        ]);

        $checkin = Carbon::parse($validated['data_checkin']);
        $checkout = Carbon::parse($validated['data_checkout']);

        $conflito = Reserva::where('imovel_id', $imovel->id)
            ->where('status', '!=', 'cancelada')
            ->where(function ($query) use ($checkin, $checkout) {
                $query->where('data_checkin', '<', $checkout)
                    ->where('data_checkout', '>', $checkin);
            })
            ->exists();

        if ($conflito) {
            return response()->json(['message' => 'As datas selecionadas não estão disponíveis.'], 409);
        }
        $reserva = $imovel->reservas()->create(array_merge($validated, [
            'user_id' => Auth::user()->id,
            'status' => 'confirmada'
        ]));

        // 4. Retorna a reserva criada com sucesso
        return response()->json($reserva->load('inquilino'), 201);
    }
    public function show(Reserva $reserva)
    {
        return response()->json($reserva->load(['imovel', 'inquilino']));
    }

    // Atualiza uma reserva completa
    public function update(Request $request, Reserva $reserva)
    {
        $validated = $request->validate([
            'inquilino_id' => 'required|exists:inquilinos,id',
            'data_checkin' => 'required|date|after_or_equal:today',
            'data_checkout' => 'required|date|after:data_checkin',
            'numero_hospedes' => 'required|integer|min:1',
            'valor_total_reserva' => 'required|numeric|min:0',
        ]);
        $reserva->update($validated);
        return response()->json($reserva);
    }

    // Deleta uma reserva
    public function destroy(Reserva $reserva)
    {
        $reserva->delete();
        return response()->json(null, 204); // 204 No Content
    }

    // Atualiza apenas o status
    public function updateStatus(Request $request, Reserva $reserva)
    {
        // 1. Valida que o 'status' veio no corpo da requisição e é um dos valores permitidos.
        $validated = $request->validate([
            'status' => 'required|string|in:confirmada,hospedado,finalizada,cancelada,pendente'
        ]);

        // 2. Atribui o valor validado (que é uma string) à propriedade do modelo.
        $reserva->status = $validated['status'];
        Log::info($reserva);
        // 3. Salva a alteração no banco de dados.
        $reserva->save();

        return response()->json($reserva);
    }
}
