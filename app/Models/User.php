<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const TIPO_ADMINISTRADOR = 'Administrador';
    public const TIPO_ATENDENTE = 'Atendente';

    public const STATUS_ATIVO = 'Ativo';
    public const STATUS_INATIVO = 'Inativo';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'use_foto',
        'use_status',
        'use_tipo',
        'use_loja_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'use_loja_id');
    }

    public function isAdministrador(): bool
    {
        return ($this->use_tipo ?? self::TIPO_ADMINISTRADOR) === self::TIPO_ADMINISTRADOR;
    }

    public function isAtendente(): bool
    {
        return $this->use_tipo === self::TIPO_ATENDENTE;
    }

    public function isAtivo(): bool
    {
        return ($this->use_status ?? self::STATUS_ATIVO) === self::STATUS_ATIVO;
    }

    /**
     * Centraliza a permissão para abrir/fechar a loja no KDS.
     * Hoje permite Administrador e Atendente; preparado para restringir apenas ao Administrador em 1 linha.
     */
    public function podeAlterarStatusLoja(): bool
    {
        return $this->isAdministrador() || $this->isAtendente();
    }
}
