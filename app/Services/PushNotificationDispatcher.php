<?php

namespace App\Services;

use App\Models\PushNotification;
use App\Models\PushNotificationRecipientTracking;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class PushNotificationDispatcher
{
    public function __construct(
        private readonly FirebaseNotificationService $firebaseService,
        private readonly NotificationSignatureDocumentService $signatureDocumentService,
    ) {}

    public function dispatchNow(PushNotification $notification): PushNotification
    {
        $documentosPorUsuario = [];
        if ($notification->requiere_firma) {
            $documentosPorUsuario = $this->signatureDocumentService->crearPendientes($notification);
        }

        $recipientIds = is_array($notification->recipients) ? $notification->recipients : [];

        $users = User::whereIn('id', $recipientIds)
            ->whereNotNull('fcm_token')
            ->get();

        $fileAttachments = $notification->resolvedFileAttachments();
        $imageUrls = $notification->resolvedImageUrls();
        $fullImageUrl = $imageUrls[0] ?? null;

        $payloadData = [
            'notification_id' => (string) $notification->id,
            'reason' => (string) $notification->reason,
            'sender' => (string) $notification->sender,
            'priority' => (string) $notification->priority,
            'notification_date' => (string) ($notification->notification_date
                ? $notification->notification_date->format('Y-m-d')
                : now()->format('Y-m-d')),
        ];

        if ($fullImageUrl !== null) {
            $payloadData['image'] = $fullImageUrl;
        }

        if ($imageUrls !== []) {
            $payloadData['images'] = $imageUrls;
        }

        if ($fileAttachments !== []) {
            $payloadData['attachments'] = $fileAttachments;
        }

        if (! empty($notification->link_url)) {
            $payloadData['link'] = (string) $notification->link_url;
        }

        if (! empty($notification->action_text)) {
            $payloadData['action_text'] = (string) $notification->action_text;
        }

        $responses = [];
        $hasErrors = false;

        foreach ($users as $user) {
            $token = (string) $user->fcm_token;
            $userPayloadData = $payloadData;
            if ($notification->requiere_firma) {
                $userPayloadData['requiere_firma'] = '1';
                if (isset($documentosPorUsuario[$user->id])) {
                    $userPayloadData['documento_id'] = (string) $documentosPorUsuario[$user->id];
                }
            }

            $response = $this->firebaseService->sendToDevice(
                $token,
                (string) $notification->title,
                (string) $notification->body,
                $fullImageUrl,
                $userPayloadData,
                (string) $notification->priority,
            );

            $responses[$user->id] = $response;
            if (($response['success'] ?? false) === true) {
                $tracking = PushNotificationRecipientTracking::query()->firstOrCreate(
                    [
                        'push_notification_id' => $notification->id,
                        'user_id' => $user->id,
                    ],
                    ['sent_at' => now()],
                );

                if ($tracking->sent_at === null) {
                    $tracking->update(['sent_at' => now()]);
                }
            }

            if (! ($response['success'] ?? false)) {
                $hasErrors = true;

                if (($response['invalid_token'] ?? false) === true) {
                    User::query()
                        ->whereKey($user->id)
                        ->where('fcm_token', $token)
                        ->update(['fcm_token' => null]);
                }

                Log::warning('Error al enviar notificación push por FCM', [
                    'notification_id' => $notification->id,
                    'user_id' => $user->id,
                    'invalid_token' => (bool) ($response['invalid_token'] ?? false),
                    'error' => $response['error'] ?? 'Error desconocido',
                ]);
            }
        }

        $successfulResponses = count(array_filter(
            $responses,
            static fn (array $response): bool => (bool) ($response['success'] ?? false),
        ));
        $status = $successfulResponses === 0
            ? PushNotification::STATUS_NO_ENVIADA
            : ($hasErrors ? PushNotification::STATUS_ENVIADO_ERRORES : PushNotification::STATUS_ENVIADO);

        $notification->update([
            'status' => $status,
            'firebase_responses' => $responses,
            'sent_at' => now(),
        ]);

        return $notification->refresh();
    }

    public function claimAndDispatchScheduled(PushNotification $notification): bool
    {
        $claimed = PushNotification::query()
            ->whereKey($notification->id)
            ->where('status', PushNotification::STATUS_PROGRAMADA)
            ->update(['status' => PushNotification::STATUS_PROCESANDO]);

        if ($claimed === 0) {
            return false;
        }

        try {
            $fresh = $notification->fresh();
            if ($fresh === null) {
                return false;
            }

            $this->dispatchNow($fresh);
        } catch (\Throwable $e) {
            Log::error('Error al despachar notificación programada', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);

            PushNotification::query()->whereKey($notification->id)->update([
                'status' => PushNotification::STATUS_ENVIADO_ERRORES,
                'sent_at' => now(),
                'firebase_responses' => ['error' => $e->getMessage()],
            ]);

            throw $e;
        }

        return true;
    }
}
