<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VagasController;
use App\Http\Controllers\EmpresasController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\AnunciarController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\CadastroController;
use App\Http\Controllers\CandidaturaController;
use Illuminate\Support\Facades\Route;

// Home
Route::get("/", [HomeController::class, "home"])->name('home');

// Vagas
Route::get("/vagas", [VagasController::class, "vagas"])->name('vagas');

// Empresas
Route::get("/empresas", [EmpresasController::class, "empresas"])->name('empresas');

// Perfil público de qualquer usuário
Route::get("/usuario/{id}", [PerfilController::class, "perfilPublico"])->name('perfil.publico');

// LOGIN
Route::get("/login", [LoginController::class, "showLoginForm"])->name('login');
Route::post("/login", [LoginController::class, "login"])->name('login.submit');
Route::post("/logout", [LoginController::class, "logout"])->name('logout');

// CADASTRO
Route::get("/cadastro", [CadastroController::class, "showCadastroForm"])->name('cadastro');
Route::post("/cadastro", [CadastroController::class, "store"])->name('cadastro.store');

// Rotas que precisam de login
Route::middleware('auth')->group(function () {

    // Cancelar todas as candidaturas de uma vez
    Route::delete("/candidaturas/limpar-todas", [CandidaturaController::class, "limparTodas"])->name('candidaturas.limpar');

    // Perfil
    Route::get("/perfil", [PerfilController::class, "perfil"])->name('perfil');
    Route::post("/perfil", [PerfilController::class, "update"])->name('perfil.update');

    // CRUD Anunciar Vagas
    Route::get("/anunciar", [AnunciarController::class, "index"])->name('anunciar');
    Route::post("/anunciar", [AnunciarController::class, "store"])->name('anunciar.store');
    Route::get("/anunciar/{id}/editar", [AnunciarController::class, "edit"])->name('anunciar.edit');
    Route::put("/anunciar/{id}", [AnunciarController::class, "update"])->name('anunciar.update');
    Route::delete("/anunciar/{id}", [AnunciarController::class, "destroy"])->name('anunciar.destroy');

    // Ver candidatos de uma vaga (anunciante)
    Route::get("/anunciar/{id}/candidatos", [CandidaturaController::class, "candidatos"])->name('anunciar.candidatos');

    // Candidatura
    Route::get("/vagas/{id}/candidatar", [CandidaturaController::class, "create"])->name('candidatar');
    Route::post("/vagas/{id}/candidatar", [CandidaturaController::class, "store"])->name('candidatar.store');
    Route::delete("/candidatura/{id}", [CandidaturaController::class, "destroy"])->name('candidatura.destroy');

    // Anunciante muda status da candidatura (aprovado/rejeitado/pendente)
    Route::patch("/candidatura/{id}/status", [CandidaturaController::class, "atualizarStatus"])->name('candidatura.status');
});

// Dashboard (Laravel padrão)
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile (Laravel padrão)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
