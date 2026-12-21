<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Models\PushNotification;
use App\Models\PushNotificationRecipientTracking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = PushNotification::query()
            ->whereIn('status', [
                PushNotification::STATUS_ENVIADO,
                PushNotification::STATUS_ENVIADO_ERRORES,
            ])
            ->whereHas('trackingPorDestinatario', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->whereNotNull('sent_at');
            })
            ->select(
                'id',
                'title',
                'body',
                'reason',
                'sender',
                'priority',
                'image_path',
                'attachments',
                'link_url',
                'action_text',
                'requiere_firma',
                'notification_date',
                'sent_at',
                'created_at',
            )
            ->orderByRaw('COALESCE(sent_at, created_at) DESC')
            ->get();

        $notificationIds = $notifications->modelKeys();
        if ($notificationIds !== []) {
            PushNotificationRecipientTracking::query()
                ->where('user_id', $user->id)
                ->whereIn('push_notification_id', $notificationIds)
                ->whereNotNull('sent_at')
                ->whereNull('received_at')
                ->update([
                    'received_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        $trackingByNotification = PushNotificationRecipientTracking::query()
            ->where('user_id', $user->id)
            ->whereIn('push_notification_id', $notificationIds)
            ->get()
            ->keyBy('push_notification_id');

        return response()->json($notifications->map(function (PushNotification $notification) use ($trackingByNotification, $user): array {
            $tracking = $trackingByNotification->get($notification->id);
            $documentoId = null;
            if ($notification->requiere_firma) {
                $documentoId = Documento::query()
                    ->where('push_notification_id', $notification->id)
                    ->where('user_id', $user->id)
                    ->value('id');
            }
            $buttonText = $notification->action_text === $notification->link_url
                ? null
                : $notification->action_text;
            $fileAttachments = $notification->resolvedFileAttachments();
            $imageUrls = $notification->resolvedImageUrls();

            return [
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'reason' => $notification->reason,
                'sender' => $notification->sender,
                'priority' => $notification->priority,
                'image' => $imageUrls[0] ?? null,
                'images' => $imageUrls,
                'attachments' => $fileAttachments,
                'link' => $notification->link_url,
                'link_url' => $notification->link_url,
                'url' => $notification->link_url,
                'action_text' => $buttonText,
                'button_text' => $buttonText,
                'requiere_firma' => $notification->requiere_firma,
                'documento_id' => $documentoId,
                'notification_date' => $notification->notification_date?->format('Y-m-d'),
                'created_at' => $notification->sent_at ?? $notification->created_at,
                'es_no_leida' => $tracking?->read_at === null,
                'tracking' => [
                    'sent_at' => $tracking?->sent_at?->toIso8601String(),
                    'received_at' => $tracking?->received_at?->toIso8601String(),
                    'opened_at' => $tracking?->opened_at?->toIso8601String(),
                    'read_at' => $tracking?->read_at?->toIso8601String(),
                ],
            ];
        }));
    }

    public function track(Request $request, PushNotification $notification): JsonResponse
    {
        $validated = $request->validate([
            'event' => 'required|in:received,opened,read',
        ]);
        $tracking = PushNotificationRecipientTracking::query()
            ->where('push_notification_id', $notification->id)
            ->where('user_id', $request->user()->id)
            ->whereNotNull('sent_at')
            ->first();

        if ($tracking === null) {
            return response()->json(['message' => 'No se encontró el tracking de esta notificación para el usuario.'], 404);
        }

        DB::transaction(function () use ($tracking, $validated): void {
            $current = PushNotificationRecipientTracking::query()
                ->whereKey($tracking->id)
                ->lockForUpdate()
                ->firstOrFail();
            $timestamp = now();

            if ($current->received_at === null) {
                $current->received_at = $timestamp;
            }
            if (in_array($validated['event'], ['opened', 'read'], true) && $current->opened_at === null) {
                $current->opened_at = $timestamp;
            }
            if ($validated['event'] === 'read' && $current->read_at === null) {
                $current->read_at = $timestamp;
            }

            $current->save();
        });

        return response()->json(['message' => 'Tracking registrado.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        $updated = DB::transaction(function () use ($request): int {
            $trackingEvents = PushNotificationRecipientTracking::query()
                ->where('user_id', $request->user()->id)
                ->whereNotNull('sent_at')
                ->whereNull('read_at')
                ->whereHas('notification', function ($query): void {
                    $query->whereIn('status', [
                        PushNotification::STATUS_ENVIADO,
                        PushNotification::STATUS_ENVIADO_ERRORES,
                    ]);
                })
                ->lockForUpdate()
                ->get();
            $now = now();

            foreach ($trackingEvents as $tracking) {
                $tracking->received_at ??= $now;
                $tracking->opened_at ??= $now;
                $tracking->read_at = $now;
                $tracking->save();
            }

            return $trackingEvents->count();
        });

        return response()->json([
            'message' => 'Notificaciones marcadas como leídas.',
            'updated' => $updated,
        ]);
    }
}
