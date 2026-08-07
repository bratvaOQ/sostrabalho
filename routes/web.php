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
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\MensagemController;
use App\Http\Controllers\FavoritoController;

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

    // ─── PERFIL ─────────────────────────────
    Route::get('/perfil', [PerfilController::class, 'perfil'])->name('perfil');
    Route::post('/perfil', [PerfilController::class, 'update'])->name('perfil.update');

    // ─── ANUNCIAR VAGAS ─────────────────────
    Route::get('/anunciar', [AnunciarController::class, 'index'])->name('anunciar');
    Route::post('/anunciar', [AnunciarController::class, 'store'])->name('anunciar.store');
    Route::get('/anunciar/{id}/editar', [AnunciarController::class, 'edit'])->name('anunciar.edit');
    Route::put('/anunciar/{id}', [AnunciarController::class, 'update'])->name('anunciar.update');
    Route::delete('/anunciar/{id}', [AnunciarController::class, 'destroy'])->name('anunciar.destroy');
    Route::post('/vagas/{id}/renovar', [AnunciarController::class, 'renovar'])->name('vaga.renovar');

    // Ver candidatos de uma vaga
    Route::get('/anunciar/{id}/candidatos', [CandidaturaController::class, 'candidatos'])->name('anunciar.candidatos');

    // ─── CANDIDATURAS ───────────────────────
    Route::get('/vagas/{id}/candidatar', [CandidaturaController::class, 'create'])->name('candidatar');
    Route::post('/vagas/{id}/candidatar', [CandidaturaController::class, 'store'])->name('candidatar.store');
    Route::delete('/candidatura/{id}', [CandidaturaController::class, 'destroy'])->name('candidatura.destroy');
    Route::delete('/candidaturas/limpar-todas', [CandidaturaController::class, 'limparTodas'])->name('candidaturas.limpar');
    Route::patch('/candidatura/{id}/status', [CandidaturaController::class, 'atualizarStatus'])->name('candidatura.status');

    // ─── FAVORITOS ──────────────────────────
    Route::post('/favoritos/{vagaId}/toggle', [FavoritoController::class, 'toggle'])->name('favoritos.toggle');
    Route::get('/favoritos', [FavoritoController::class, 'index'])->name('favoritos');

    // ─── NOTIFICAÇÕES ───
    Route::get('/notificacoes', [App\Http\Controllers\NotificacaoController::class, 'index'])->name('notificacoes');
    Route::get('/notificacoes/contador', [App\Http\Controllers\NotificacaoController::class, 'contador'])->name('notificacoes.contador');
    Route::get('/notificacoes/ultimas', [App\Http\Controllers\NotificacaoController::class, 'ultimas'])->name('notificacoes.ultimas');
    Route::post('/notificacoes/{id}/lida', [App\Http\Controllers\NotificacaoController::class, 'marcarLida'])->name('notificacoes.lida');
    Route::delete('/notificacoes/{id}', [App\Http\Controllers\NotificacaoController::class, 'destroy'])->name('notificacoes.destroy');
    Route::delete('/notificacoes/limpar/todas', [App\Http\Controllers\NotificacaoController::class, 'limparTodas'])->name('notificacoes.limpar');
    Route::post('/notificacoes/marcar-todas-lidas', [App\Http\Controllers\NotificacaoController::class, 'marcarTodasLidas'])->name('notificacoes.marcarTodasLidas');


    // ─── MENSAGENS (CHAT) ───────────────────
    // ⚠️ ORDEM IMPORTANTE! Rotas específicas ANTES das genéricas
    Route::get('/mensagens', [App\Http\Controllers\MensagemController::class, 'index'])->name('mensagens');
    Route::post('/mensagens/enviar', [App\Http\Controllers\MensagemController::class, 'enviar'])->name('mensagens.enviar');
    Route::get('/mensagens/{outroUsuarioId}/status', [App\Http\Controllers\MensagemController::class, 'statusMensagens'])->name('mensagens.status');
    Route::get('/mensagens/{outroUsuarioId}/novas/{ultimaId?}', [App\Http\Controllers\MensagemController::class, 'novasMensagens'])->name('mensagens.novas');
    Route::get('/mensagens/{outroUsuarioId}', [App\Http\Controllers\MensagemController::class, 'conversa'])->name('mensagens.conversa');
});

// ═══════════════════════════════════════════════
// API PÚBLICA (fora do middleware auth)
// ═══════════════════════════════════════════════

// ─── API IBGE ──────────────────────────────────
// ⚠️ ORDEM IMPORTANTE! /buscar ANTES de /{sigla}
Route::get('/api/cidades/buscar', [App\Http\Controllers\CidadeController::class, 'buscar'])->name('api.cidades.buscar');
Route::get('/api/cidades/{sigla}', [App\Http\Controllers\CidadeController::class, 'porEstado'])->name('api.cidades');
// Route::get('/api/bairros', [App\Http\Controllers\CidadeController::class, 'bairros'])->name('api.bairros');

// ─── FAVORITOS ───
Route::post('/favoritos/{vagaId}/toggle', [FavoritoController::class, 'toggle'])->name('favoritos.toggle');
Route::get('/favoritos', [FavoritoController::class, 'index'])->name('favoritos');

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

// ─── AVALIAÇÕES ───
Route::post('/avaliar/{avaliadoId}', [App\Http\Controllers\AvaliacaoController::class, 'store'])->name('avaliacao.store');
Route::delete('/avaliar/{id}', [App\Http\Controllers\AvaliacaoController::class, 'destroy'])->name('avaliacao.destroy');

// ─── NOTIFICAÇÕES ───────────────────
Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes');
Route::post('/notificacoes/{id}/lida', [NotificacaoController::class, 'marcarComoLida'])->name('notificacao.lida');
Route::post('/notificacoes/todas-lidas', [NotificacaoController::class, 'marcarTodasComoLidas'])->name('notificacoes.todasLidas');
Route::delete('/notificacoes/{id}', [NotificacaoController::class, 'destroy'])->name('notificacao.destroy');

// ─── MENSAGENS (CHAT) ───────────────
Route::get('/mensagens', [MensagemController::class, 'index'])->name('mensagens');
Route::get('/mensagens/{outroUsuarioId}/{vagaId?}', [MensagemController::class, 'show'])->name('mensagens.show');
Route::post('/mensagens/enviar', [MensagemController::class, 'enviar'])->name('mensagens.enviar');
