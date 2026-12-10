<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'tipo', 'name', 'cnpj', 'cpf', 'telefone', 'email', 'password',
        'cargo', 'biografia', 'cidade', 'estado', 'sigla', 'foto',
        'role', 'admin_totp_secret', 'is_suspended',
    ];

    protected $hidden = [
        'password', 'remember_token', 'admin_totp_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
        ];
    }

    public function vagas() { return $this->hasMany(Vaga::class, 'usuario_id'); }
    public function candidaturas() { return $this->hasMany(Candidatura::class, 'usuario_id'); }
    public function favoritos() { return $this->hasMany(Favorito::class, 'usuario_id'); }
    public function avaliacoesFeitas() { return $this->hasMany(Avaliacao::class, 'avaliador_id'); }
    public function avaliacoesRecebidas() { return $this->hasMany(Avaliacao::class, 'avaliado_id'); }
    public function mensagensEnviadas() { return $this->hasMany(Mensagem::class, 'remetente_id'); }
    public function mensagensRecebidas() { return $this->hasMany(Mensagem::class, 'destinatario_id'); }
    public function notificacoes() { return $this->hasMany(Notificacao::class, 'usuario_id'); }

    public function ehEmpresa() { return $this->tipo === 'empresa'; }
    public function ehPessoa() { return $this->tipo === 'pessoa'; }
    public function ehAdmin(): bool { return in_array($this->role, ['admin', 'superadmin'], true); }
    public function ehSuperAdmin(): bool { return $this->role === 'superadmin'; }
    public function getMediaAvaliacoes() { return round($this->avaliacoesRecebidas()->avg('nota') ?? 0, 1); }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
