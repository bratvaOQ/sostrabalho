<?php

use Illuminate\Support\Facades\Route;

// ─── CONTROLLERS ─────────────────────────────
use App\Http\Controllers\HomeController;
use App\Http\Controllers\VagasController;
use App\Http\Controllers\AnunciarController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\CandidaturaController;
use App\Http\Controllers\EmpresasController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\CadastroController;

// Novas features
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\MensagemController;

// ═══════════════════════════════════════════════
// PUBLIC
// ═══════════════════════════════════════════════

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/vagas', [VagasController::class, 'vagas'])->name('vagas');
Route::get('/empresas', [EmpresasController::class, 'empresas'])->name('empresas');
Route::get('/usuario/{id}', [PerfilController::class, 'perfilPublico'])->name('perfil.publico');

// LOGIN
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// CADASTRO
Route::get('/cadastro', [CadastroController::class, 'showCadastroForm'])->name('cadastro');
Route::post('/cadastro', [CadastroController::class, 'store'])->name('cadastro.store');

// ═══════════════════════════════════════════════
// AUTENTICADO
// ═══════════════════════════════════════════════

Route::middleware('auth')->group(function () {

    // ─── PERFIL ─────────────────────────
    Route::get('/perfil', [PerfilController::class, 'perfil'])->name('perfil');
    Route::post('/perfil', [PerfilController::class, 'update'])->name('perfil.update');

    // ─── ANUNCIAR VAGAS ─────────────────
    Route::get('/anunciar', [AnunciarController::class, 'index'])->name('anunciar');
    Route::post('/anunciar', [AnunciarController::class, 'store'])->name('anunciar.store');
    Route::get('/anunciar/{id}/editar', [AnunciarController::class, 'edit'])->name('anunciar.edit');
    Route::put('/anunciar/{id}', [AnunciarController::class, 'update'])->name('anunciar.update');
    Route::delete('/anunciar/{id}', [AnunciarController::class, 'destroy'])->name('anunciar.destroy');
    Route::post('/anunciar/{id}/renovar', [AnunciarController::class, 'renovar'])->name('anunciar.renovar');

    Route::get('/anunciar/{id}/candidatos', [CandidaturaController::class, 'candidatos'])->name('anunciar.candidatos');

    // ─── CANDIDATURAS ───────────────────
    Route::get('/vagas/{id}/candidatar', [CandidaturaController::class, 'create'])->name('candidatar');
    Route::post('/vagas/{id}/candidatar', [CandidaturaController::class, 'store'])->name('candidatar.store');
    Route::delete('/candidatura/{id}', [CandidaturaController::class, 'destroy'])->name('candidatura.destroy');
    Route::delete('/candidaturas/limpar-todas', [CandidaturaController::class, 'limparTodas'])->name('candidaturas.limpar');
    Route::patch('/candidatura/{id}/status', [CandidaturaController::class, 'atualizarStatus'])->name('candidatura.status');

    // ─── FAVORITOS ──────────────────────
    Route::post('/favoritos/{vagaId}/toggle', [FavoritoController::class, 'toggle'])->name('favorito.toggle');
    Route::get('/favoritos', [FavoritoController::class, 'index'])->name('favoritos');

    // ─── AVALIAÇÕES ─────────────────────
    Route::post('/avaliar/{avaliadoId}', [AvaliacaoController::class, 'store'])->name('avaliacao.store');

    // ─── NOTIFICAÇÕES ───────────────────
    Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes');
    Route::post('/notificacoes/{id}/lida', [NotificacaoController::class, 'marcarComoLida'])->name('notificacao.lida');
    Route::post('/notificacoes/todas-lidas', [NotificacaoController::class, 'marcarTodasComoLidas'])->name('notificacoes.todasLidas');
    Route::delete('/notificacoes/{id}', [NotificacaoController::class, 'destroy'])->name('notificacao.destroy');

    // ─── MENSAGENS (CHAT) ───────────────
    Route::get('/mensagens', [MensagemController::class, 'index'])->name('mensagens');
    Route::get('/mensagens/{outroUsuarioId}/{vagaId?}', [MensagemController::class, 'show'])->name('mensagens.show');
    Route::post('/mensagens/enviar', [MensagemController::class, 'enviar'])->name('mensagens.enviar');
});
