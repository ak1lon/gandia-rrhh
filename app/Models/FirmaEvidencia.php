<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class FirmaEvidencia extends Model
{
    protected $table = 'firmas_evidencia';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'conforme' => 'boolean',
            'firmado_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Los registros de evidencia de firma son inmutables.');
        });

        static::deleting(function (): void {
            throw new LogicException('Los registros de evidencia de firma no se pueden borrar.');
        });
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pushNotification(): BelongsTo
    {
        return $this->belongsTo(PushNotification::class);
    }
}
