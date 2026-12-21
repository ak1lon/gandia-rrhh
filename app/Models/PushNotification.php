<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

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
        'requiere_firma',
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
        'requiere_firma' => 'boolean',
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

    /**
     * @return array<int, array{type: string, path: string, name: string, mime_type: string, url: string}>
     */
    public function resolvedFileAttachments(): array
    {
        $resolved = [];

        foreach ($this->attachments ?? [] as $attachment) {
            if (! is_array($attachment)
                || ($attachment['type'] ?? null) !== 'file'
                || empty($attachment['path'])) {
                continue;
            }

            $path = ltrim((string) $attachment['path'], '/');
            $mimeType = strtolower(trim((string) ($attachment['mime_type'] ?? '')));
            if ($mimeType === '') {
                $mimeType = self::guessImageOrBinaryMimeType($path);
            }

            $resolved[] = [
                'type' => 'file',
                'path' => $path,
                'name' => (string) ($attachment['name'] ?? basename($path)),
                'mime_type' => $mimeType,
                'url' => url(Storage::url($path)),
            ];
        }

        if ($resolved === [] && ! empty($this->image_path)) {
            $path = ltrim((string) $this->image_path, '/');
            $resolved[] = [
                'type' => 'file',
                'path' => $path,
                'name' => basename($path),
                'mime_type' => self::guessImageOrBinaryMimeType($path, 'image/jpeg'),
                'url' => url(Storage::url($path)),
            ];
        }

        return $resolved;
    }

    /**
     * @return array<int, string>
     */
    public function resolvedImageUrls(): array
    {
        $urls = [];

        foreach ($this->resolvedFileAttachments() as $attachment) {
            if (str_starts_with($attachment['mime_type'], 'image/')) {
                $urls[] = $attachment['url'];
            }
        }

        if ($urls === [] && ! empty($this->image_path)) {
            $urls[] = url(Storage::url(ltrim((string) $this->image_path, '/')));
        }

        return array_values(array_unique($urls));
    }

    private static function guessImageOrBinaryMimeType(string $path, string $fallback = 'application/octet-stream'): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'mp4' => 'video/mp4',
            default => $fallback,
        };
    }
}
