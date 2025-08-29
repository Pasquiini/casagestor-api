<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Handle an authentication attempt.
     */
public function store(Request $request)
{
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    // Tenta autenticar o usuário
    if (!Auth::attempt($credentials)) {
        Log::warning('Falha na tentativa de login para o email: ' . $credentials['email']);
        throw ValidationException::withMessages([
            'email' => ['As credenciais fornecidas estão incorretas.'],
        ]);
    }

    // Se chegou aqui, Auth::attempt() funcionou!
    Log::info('Login bem-sucedido para o usuário ID: ' . Auth::id());
    Log::info('Auth::check() após o attempt: ' . (Auth::check() ? 'true' : 'false'));

    // Regenera a sessão para segurança
    $request->session()->regenerate();

    Log::info('Sessão regenerada.');
    Log::info('Auth::check() após regenerate(): ' . (Auth::check() ? 'true' : 'false'));
    Log::info('ID do usuário na sessão: ' . $request->session()->get('login_web_59ba36addc2b2f9401580f014c7f58ea4e30989d')); // Chave padrão de sessão do Laravel

    // Retorna o usuário autenticado
    return response()->json(Auth::user());
}

    /**
     * Log the user out of the application.
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent(); // Retorna uma resposta 204 (No Content)
    }
}
