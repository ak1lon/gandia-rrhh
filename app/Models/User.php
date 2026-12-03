<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'clave_firma', 'rubrica_path', 'foto_perfil_path', 'foto_perfil_updated_at', 'role', 'fcm_token', 'legajo', 'cargo_sap', 'seccion', 'empresa', 'leg_numero', 'dni', 'celular'])]
#[Hidden(['password', 'clave_firma', 'rubrica_path', 'foto_perfil_path', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public static function empresaDesdeSeccion(?string $seccion): ?string
    {
        $normalized = mb_strtolower($seccion ?? '');

        foreach (['Mercamax', 'Mixxo', 'Cordiez'] as $empresa) {
            if (str_contains($normalized, mb_strtolower($empresa))) {
                return $empresa;
            }
        }

        return null;
    }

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
            'clave_firma' => 'hashed',
            'foto_perfil_updated_at' => 'datetime',
        ];
    }
}
