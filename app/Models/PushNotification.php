<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PushNotification extends Model
{
    use SoftDeletes;

    public const STATUS_PROGRAMADA = 'Programada';
    public const STATUS_PROCESANDO = 'Procesando';
    public const STATUS_ENVIADO = 'Enviado correctamente';
    public const STATUS_ENVIADO_ERRORES = 'Enviado con errores';
    public const STATUS_SIN_DISPOSITIVOS = 'Sin dispositivos registrados';
    public const STATUS_NO_ENVIADA = 'No enviadas';
    public const STATUS_CANCELADA = 'Cancelada';
    public const STATUS_ANULADA = 'Anulada';
    public const STATUS_PENDIENTE_LEGACY = 'Pendiente';

    protected $fillable = [
        'title',
        'body',
        'sender',
        'sender_show_section',
        'reason',
        'motivo_id',
        'priority',
        'notification_date',
        'scheduled_at',
        'sent_at',
        'cancelled_at',
        'image_path',
        'attachments',
        'link_url',
        'action_text',
        'recipients',
        'external_recipients',
        'status',
        'firebase_responses',
    ];

    protected $casts = [
        'sender_show_section' => 'boolean',
        'notification_date' => 'date',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'recipients' => 'array',
        'external_recipients' => 'array',
        'attachments' => 'array',
        'firebase_responses' => 'array',
    ];

    public function estaProgramada(): bool
    {
        return $this->status === self::STATUS_PROGRAMADA;
    }

    public function motivo(): BelongsTo
    {
        return $this->belongsTo(Motivo::class);
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(PushNotificationAudit::class);
    }

    public function trackingPorDestinatario(): HasMany
    {
        return $this->hasMany(PushNotificationRecipientTracking::class);
    }

    public function scopePendientesDeEnvio(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PROGRAMADA)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now());
    }
}
