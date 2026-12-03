<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['codigo', 'descripcion', 'activo'])]
class Motivo extends Model
{
    public function notificaciones(): HasMany
    {
        return $this->hasMany(PushNotification::class);
    }

    public function plantillasNotificacion(): HasMany
    {
        return $this->hasMany(PushNotificationTemplate::class);
    }

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
