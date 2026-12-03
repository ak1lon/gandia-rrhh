<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotificationTemplate extends Model
{
    protected $fillable = [
        'nombre',
        'title',
        'motivo_id',
        'reason',
        'body',
        'sender',
        'sender_show_section',
        'priority',
        'link_url',
        'action_text',
    ];

    protected function casts(): array
    {
        return [
            'sender_show_section' => 'boolean',
        ];
    }

    public function motivo(): BelongsTo
    {
        return $this->belongsTo(Motivo::class);
    }
}
