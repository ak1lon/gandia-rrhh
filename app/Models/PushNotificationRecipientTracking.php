<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotificationRecipientTracking extends Model
{
    protected $table = 'push_notification_recipient_tracking';

    protected $fillable = [
        'push_notification_id',
        'user_id',
        'sent_at',
        'received_at',
        'opened_at',
        'read_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
        'opened_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(PushNotification::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
