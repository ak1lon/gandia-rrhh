<?php

namespace App\Http\Controllers;

use App\Models\GrupoReceptorExterno;
use App\Models\Motivo;
use App\Models\PushNotification;
use App\Models\PushNotificationAudit;
use App\Models\PushNotificationTemplate;
use App\Models\ReceptorExterno;
use App\Models\User;
use App\Services\PushNotificationDispatcher;
use App\Services\NotificationTrackingMetrics;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PushNotificationController extends Controller
{
    public function index(Request $request, NotificationTrackingMetrics $trackingMetrics)
    {
        $query = PushNotification::query();

        if ($request->filled('q_id')) {
            $query->where('id', $request->q_id);
        }

        if ($request->filled('q_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('notification_date', $request->q_date)
                    ->orWhereDate('created_at', $request->q_date);
            });
        }

        if ($request->filled('q_reason')) {
            $query->where(function ($q) use ($request) {
                $q->where('reason', 'like', '%' . $request->q_reason . '%')
                    ->orWhere('title', 'like', '%' . $request->q_reason . '%');
            });
        }

        if ($request->filled('q_sender')) {
            $query->where('sender', 'like', '%' . $request->q_sender . '%');
        }

        if ($request->filled('q_status')) {
            match ($request->input('q_status')) {
                'programadas' => $query->where('status', PushNotification::STATUS_PROGRAMADA),
                'enviadas' => $query->whereIn('status', [
                    PushNotification::STATUS_ENVIADO,
                    PushNotification::STATUS_ENVIADO_ERRORES,
                ]),
                'no_enviadas' => $query->whereIn('status', [
                    PushNotification::STATUS_NO_ENVIADA,
                    PushNotification::STATUS_SIN_DISPOSITIVOS,
                    PushNotification::STATUS_PENDIENTE_LEGACY,
                ]),
                'canceladas' => $query->where('status', PushNotification::STATUS_CANCELADA),
                'anuladas' => $query->where('status', PushNotification::STATUS_ANULADA),
                default => null,
            };
        }

        $notifications = $query->orderBy('id', 'desc')->get();

        $recipientUsersQuery = User::query()
            ->where(function ($query): void {
                $query->where('role', 'empleado')
                    ->orWhereRaw(
                        "LOWER(REPLACE(REPLACE(cargo_sap, 'í', 'i'), 'Í', 'i')) LIKE ?",
                        ['%lider de sucursal%']
                    );
            });
        $employees = (clone $recipientUsersQuery)->orderBy('name')->get();

        $cargos = (clone $recipientUsersQuery)
            ->whereNotNull('cargo_sap')
            ->where('cargo_sap', '!=', '')
            ->distinct()
            ->orderBy('cargo_sap')
            ->pluck('cargo_sap');

        $secciones = (clone $recipientUsersQuery)
            ->whereNotNull('seccion')
            ->where('seccion', '!=', '')
            ->distinct()
            ->orderBy('seccion')
            ->pluck('seccion');

        $empresas = ['Mercamax', 'Mixxo', 'Cordiez'];
        $externalGroups = GrupoReceptorExterno::query()
            ->with('receptores')
            ->orderBy('nombre')
            ->get();
        $externalRecipients = ReceptorExterno::query()
            ->with('grupo')
            ->orderBy('nombre')
            ->get();

        $emisores = collect([
            'RRHH Gandia',
            'Gerencia de Operaciones',
            'Seguridad e Higiene',
            'Capacitación y Desarrollo',
            'Mantenimiento',
            'Administración',
        ])->merge(PushNotification::whereNotNull('sender')->distinct()->pluck('sender'))->unique()->values();

        $motivos = collect([
            'INVITACIÓN A CAPACITACIÓN',
            'FELICES FIESTAS',
            'ACTUALIZACION DE MANUAL DE CAJERO',
            '"CARNE MOLIDA SEGURA"',
            'PREVENCION DE TRIQUINOSIS',
            'GUARDIA MANTENIMIENTO',
            'COMUNICADO DE SEGURIDAD',
            'CAMBIO DE HORARIO',
        ])->merge(PushNotification::whereNotNull('reason')->distinct()->pluck('reason'))->unique()->values();
        $motivoCatalogo = Motivo::query()
            ->where('activo', true)
            ->orderBy('descripcion')
            ->get(['id', 'descripcion']);
        $notificationTemplates = PushNotificationTemplate::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
        $globalTrackingMetrics = $trackingMetrics->global();

        return view('push-notifications.index', compact(
            'notifications',
            'employees',
            'cargos',
            'secciones',
            'empresas',
            'externalGroups',
            'externalRecipients',
            'emisores',
            'motivos',
            'motivoCatalogo',
            'notificationTemplates',
            'globalTrackingMetrics'
        ));
    }

    public function store(Request $request, PushNotificationDispatcher $dispatcher): RedirectResponse
    {
        $attachmentConfig = config('push_notifications.attachments');
        $mimeMap = $attachmentConfig['allowed'];
        $maxFiles = (int) $attachmentConfig['max_files'];
        $maxFileSizeKb = (int) $attachmentConfig['max_file_size_kb'];

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'body' => 'required|string',
            'reason' => 'required|string|max:255',
            'motivo_id' => 'nullable|integer|exists:motivos,id',
            'sender' => 'required|string|max:255',
            'sender_show_section' => 'nullable|boolean',
            'priority' => 'required|in:baja,normal,alta',
            'notification_date' => 'nullable|date',
            'send_mode' => 'nullable|in:now,schedule',
            'scheduled_at' => 'required_if:send_mode,schedule|nullable|date|after:now',
            'link_url' => 'nullable|url:http,https|max:2048',
            'action_text' => 'nullable|string|max:60',
            'recipients' => 'nullable|array|max:1000',
            'recipients.*' => ['integer', 'distinct', 'exists:users,id'],
            'external_recipients' => 'nullable|array|max:1000',
            'external_recipients.*' => ['integer', 'distinct', 'exists:receptores_externos,id'],
            'manual_dnis' => 'nullable|array|max:100',
            'manual_dnis.*' => ['required', 'string', 'regex:/^[0-9]{6,12}$/', 'distinct'],
            'attachments' => ['nullable', 'array', 'max:' . $maxFiles],
            'attachments.*' => [
                'file',
                'max:' . $maxFileSizeKb,
                function (string $attribute, mixed $file, \Closure $fail) use ($mimeMap): void {
                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    $extension = strtolower($file->getClientOriginalExtension());
                    $mimeType = strtolower((string) $file->getMimeType());
                    if (! in_array($mimeType, $mimeMap[$extension] ?? [], true)) {
                        $fail('El archivo debe ser una imagen, PDF, Word, Excel o video MP4 permitido.');
                    }
                },
            ],
        ]);

        $files = array_values(array_filter(
            (array) $request->file('attachments', []),
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
        $totalSizeBytes = array_sum(array_map(
            static fn (UploadedFile $file): int => (int) $file->getSize(),
            $files,
        ));
        $maxTotalSizeBytes = (int) $attachmentConfig['max_total_size_kb'] * 1024;
        if ($totalSizeBytes > $maxTotalSizeBytes) {
            throw ValidationException::withMessages([
                'attachments' => 'El tamaño total de los archivos supera el límite permitido.',
            ]);
        }

        $recipients = array_values(array_map('intval', $validated['recipients'] ?? []));
        $externalRecipientIds = array_values(array_map('intval', $validated['external_recipients'] ?? []));
        $manualDnis = array_values(array_unique($validated['manual_dnis'] ?? []));
        if ($recipients === [] && $externalRecipientIds === [] && $manualDnis === []) {
            throw ValidationException::withMessages([
                'recipients' => 'Selecciona al menos un destinatario interno o externo.',
            ]);
        }

        foreach ($manualDnis as $dni) {
            $externalRecipient = ReceptorExterno::query()->firstOrCreate(
                ['dni' => $dni],
                ['nombre' => 'DNI ' . $dni],
            );
            $externalRecipientIds[] = (int) $externalRecipient->id;
        }
        $externalRecipientIds = array_values(array_unique($externalRecipientIds));

        $imagePath = null;
        $attachments = [];
        foreach ($files as $file) {
            $path = $file->store('notifications/attachments', 'public');
            if (! is_string($path) || $path === '') {
                throw new \RuntimeException('No se pudo almacenar un adjunto de la notificación.');
            }

            $mimeType = strtolower((string) $file->getMimeType());
            $attachments[] = [
                'type' => 'file',
                'path' => $path,
                'name' => $file->getClientOriginalName(),
                'mime_type' => $mimeType,
            ];
            if ($imagePath === null && str_starts_with($mimeType, 'image/')) {
                $imagePath = $path;
            }
        }

        $motivo = ! empty($validated['motivo_id'])
            ? Motivo::query()->findOrFail((int) $validated['motivo_id'])
            : null;
        $reason = $motivo?->descripcion ?? $validated['reason'];
        $title = ! empty($validated['title']) ? $validated['title'] : $reason;
        $linkUrl = ! empty($validated['link_url']) ? trim((string) $validated['link_url']) : null;
        $actionText = ($linkUrl !== null && ! empty($validated['action_text']))
            ? trim((string) $validated['action_text'])
            : null;
        if ($linkUrl !== null) {
            $attachments[] = [
                'type' => 'link',
                'url' => $linkUrl,
                'name' => $actionText ?? $linkUrl,
            ];
        }
        $sendMode = $validated['send_mode'] ?? 'now';
        $notificationData = [
            'title' => $title,
            'body' => $validated['body'],
            'sender' => $validated['sender'],
            'sender_show_section' => $request->boolean('sender_show_section'),
            'reason' => $reason,
            'motivo_id' => $motivo?->id,
            'priority' => $validated['priority'],
            'image_path' => $imagePath,
            'attachments' => $attachments,
            'link_url' => $linkUrl,
            'action_text' => $actionText,
            'recipients' => $recipients,
            'external_recipients' => $externalRecipientIds,
        ];

        if ($sendMode === 'schedule') {
            $scheduledAt = Carbon::parse((string) $validated['scheduled_at'], config('app.timezone'));

            PushNotification::create([
                ...$notificationData,
                'notification_date' => $validated['notification_date'] ?? $scheduledAt->toDateString(),
                'scheduled_at' => $scheduledAt,
                'status' => PushNotification::STATUS_PROGRAMADA,
            ]);

            $successMessage = 'Notificación programada para el ' . $scheduledAt->format('d/m/Y H:i') . ' hs.';
            if ($externalRecipientIds !== []) {
                $successMessage .= ' Los receptores externos quedaron asociados, sin envío FCM.';
            }

            return redirect()->route('cola-revision.index')->with('success', $successMessage);
        }

        $notification = PushNotification::create([
            ...$notificationData,
            'notification_date' => $validated['notification_date'] ?? now()->toDateString(),
            'status' => PushNotification::STATUS_PROCESANDO,
        ]);

        $dispatcher->dispatchNow($notification);

        $successMessage = $externalRecipientIds === []
            ? 'Notificación push procesada correctamente.'
            : 'Notificación procesada; los receptores externos quedaron asociados, pero no reciben envío FCM.';

        return redirect()->route('cola-revision.index')->with('success', $successMessage);
    }

    public function latestByMotivo(Motivo $motivo): JsonResponse
    {
        $notification = PushNotification::query()
            ->where(function ($query) use ($motivo): void {
                $query->where('motivo_id', $motivo->id)
                    ->orWhere(function ($legacyQuery) use ($motivo): void {
                        $legacyQuery->whereNull('motivo_id')
                            ->where('reason', $motivo->descripcion);
                    });
            })
            ->whereIn('status', [
                PushNotification::STATUS_ENVIADO,
                PushNotification::STATUS_ENVIADO_ERRORES,
            ])
            ->orderByDesc('sent_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'notification' => $notification?->only([
                'title',
                'motivo_id',
                'reason',
                'body',
                'sender',
                'sender_show_section',
                'priority',
                'link_url',
                'action_text',
            ]),
        ]);
    }

    public function details(
        PushNotification $notification,
        NotificationTrackingMetrics $trackingMetrics,
    ): JsonResponse
    {
        $recipientIds = collect($notification->recipients ?? [])
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();
        $externalRecipientIds = collect($notification->external_recipients ?? [])
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        $users = User::query()
            ->whereIn('id', $recipientIds)
            ->get(['id', 'name', 'legajo', 'leg_numero'])
            ->keyBy('id');
        $externalRecipients = ReceptorExterno::query()
            ->whereIn('id', $externalRecipientIds)
            ->get(['id', 'nombre', 'dni'])
            ->keyBy('id');

        $recipients = $recipientIds->map(function (int $id) use ($users): array {
            $user = $users->get($id);

            return [
                'type' => 'interno',
                'name' => $user?->name ?? 'Usuario #' . $id,
                'identifier' => $user?->legajo ?: $user?->leg_numero,
            ];
        })->concat($externalRecipientIds->map(function (int $id) use ($externalRecipients): array {
            $recipient = $externalRecipients->get($id);

            return [
                'type' => 'externo',
                'name' => $recipient?->nombre ?? 'Receptor #' . $id,
                'identifier' => $recipient?->dni,
            ];
        }))->values();

        $attachments = collect($notification->attachments ?? [])
            ->map(function (mixed $attachment): mixed {
                if (! is_array($attachment)) {
                    return $attachment;
                }

                if (($attachment['type'] ?? null) === 'file' && ! empty($attachment['path'])) {
                    $attachment['url'] = asset('storage/' . ltrim((string) $attachment['path'], '/'));
                }

                return $attachment;
            })
            ->all();

        return response()->json([
            'notification' => [
                'id' => $notification->id,
                'title' => $notification->title,
                'reason' => $notification->reason,
                'body' => $notification->body,
                'sender' => $notification->sender,
                'sender_show_section' => $notification->sender_show_section,
                'priority' => $notification->priority,
                'status' => $notification->status,
                'notification_date' => $notification->notification_date?->format('d/m/Y'),
                'scheduled_at' => $notification->scheduled_at?->format('d/m/Y H:i'),
                'sent_at' => $notification->sent_at?->format('d/m/Y H:i'),
                'link_url' => $notification->link_url,
                'action_text' => $notification->action_text,
                'attachments' => $attachments,
            ],
            'recipients' => $recipients,
            'tracking' => $trackingMetrics->forNotification($notification),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $request->merge([
            'template_name' => trim((string) $request->input('template_name', '')),
        ]);
        $validated = $request->validate([
            'template_name' => 'required|string|max:100|unique:push_notification_templates,nombre',
            'title' => 'nullable|string|max:255',
            'motivo_id' => 'nullable|integer|exists:motivos,id',
            'reason' => 'required|string|max:255',
            'body' => 'required|string',
            'sender' => 'required|string|max:255',
            'sender_show_section' => 'nullable|boolean',
            'priority' => 'required|in:baja,normal,alta',
            'link_url' => 'nullable|url:http,https|max:2048',
            'action_text' => 'nullable|string|max:60',
        ]);

        $motivo = ! empty($validated['motivo_id'])
            ? Motivo::query()->findOrFail((int) $validated['motivo_id'])
            : null;

        PushNotificationTemplate::query()->create([
            'nombre' => trim($validated['template_name']),
            'title' => $validated['title'] ?? null,
            'motivo_id' => $motivo?->id,
            'reason' => $motivo?->descripcion ?? $validated['reason'],
            'body' => $validated['body'],
            'sender' => $validated['sender'],
            'sender_show_section' => $request->boolean('sender_show_section'),
            'priority' => $validated['priority'],
            'link_url' => $validated['link_url'] ?? null,
            'action_text' => ! empty($validated['link_url'])
                ? ($validated['action_text'] ?? null)
                : null,
        ]);

        return redirect()->route('cola-revision.index')->with('success', 'Plantilla guardada correctamente.');
    }

    public function showTemplate(PushNotificationTemplate $template): JsonResponse
    {
        return response()->json($template->only([
            'title',
            'motivo_id',
            'reason',
            'body',
            'sender',
            'sender_show_section',
            'priority',
            'link_url',
            'action_text',
        ]));
    }

    public function cancel(PushNotification $notification): RedirectResponse
    {
        $cancelled = DB::transaction(function () use ($notification): bool {
            $current = PushNotification::query()
                ->whereKey($notification->id)
                ->lockForUpdate()
                ->first();

            if ($current === null || ! $current->estaProgramada()) {
                return false;
            }

            $previousStatus = $current->status;
            $current->update([
                'status' => PushNotification::STATUS_CANCELADA,
                'cancelled_at' => now(),
            ]);
            $this->recordAudit(
                $current,
                'cancelled',
                $previousStatus,
                PushNotification::STATUS_CANCELADA,
                ['scheduled_at' => $current->scheduled_at?->toIso8601String()],
            );

            return true;
        });

        if (! $cancelled) {
            return redirect()->route('cola-revision.index')
                ->with('error', 'La notificación ya fue procesada o cancelada.');
        }

        return redirect()->route('cola-revision.index')
            ->with('success', 'Notificación programada cancelada.');
    }

    public function annul(PushNotification $notification): RedirectResponse
    {
        $annulled = DB::transaction(function () use ($notification): bool {
            $current = PushNotification::query()
                ->whereKey($notification->id)
                ->lockForUpdate()
                ->first();
            $sentStatuses = [
                PushNotification::STATUS_ENVIADO,
                PushNotification::STATUS_ENVIADO_ERRORES,
            ];

            if ($current === null || ! in_array($current->status, $sentStatuses, true)) {
                return false;
            }

            $previousStatus = $current->status;
            $current->update(['status' => PushNotification::STATUS_ANULADA]);
            $this->recordAudit(
                $current,
                'annulled',
                $previousStatus,
                PushNotification::STATUS_ANULADA,
                ['sent_at' => $current->sent_at?->toIso8601String()],
            );

            return true;
        });

        if (! $annulled) {
            return redirect()->route('cola-revision.index')
                ->with('error', 'Solo se pueden anular notificaciones que ya fueron enviadas.');
        }

        return redirect()->route('cola-revision.index')
            ->with('success', 'Notificación anulada. No se puede retirar el push ya recibido.');
    }

    public function destroy(PushNotification $notification): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($notification): bool {
            $current = PushNotification::query()
                ->whereKey($notification->id)
                ->lockForUpdate()
                ->first();
            $deletableStatuses = [
                PushNotification::STATUS_CANCELADA,
                PushNotification::STATUS_NO_ENVIADA,
                PushNotification::STATUS_SIN_DISPOSITIVOS,
                PushNotification::STATUS_PENDIENTE_LEGACY,
            ];

            if ($current === null || ! in_array($current->status, $deletableStatuses, true)) {
                return false;
            }

            $previousStatus = $current->status;
            $this->recordAudit($current, 'deleted', $previousStatus, $previousStatus);
            $current->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('cola-revision.index')
                ->with('error', 'Solo se pueden eliminar notificaciones canceladas o no enviadas.');
        }

        return redirect()->route('cola-revision.index')
            ->with('success', 'Notificación eliminada lógicamente y registrada en auditoría.');
    }

    public function sendNow(PushNotification $notification, PushNotificationDispatcher $dispatcher): RedirectResponse
    {
        if (! $dispatcher->claimAndDispatchScheduled($notification)) {
            return redirect()->route('cola-revision.index')
                ->with('error', 'La notificación ya no está pendiente de envío.');
        }

        return redirect()->route('cola-revision.index')
            ->with('success', 'Notificación enviada inmediatamente.');
    }

    public function reschedule(Request $request, PushNotification $notification): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $newScheduledAt = Carbon::parse((string) $validated['scheduled_at'], config('app.timezone'));

        $updated = PushNotification::query()
            ->whereKey($notification->id)
            ->where('status', PushNotification::STATUS_PROGRAMADA)
            ->update([
                'scheduled_at' => $newScheduledAt,
                'notification_date' => $newScheduledAt->toDateString(),
            ]);

        if ($updated === 0) {
            return redirect()->route('cola-revision.index')
                ->with('error', 'Solo se pueden reprogramar notificaciones en estado Programada.');
        }

        return redirect()->route('cola-revision.index')
            ->with('success', 'Notificación reprogramada para el ' . $newScheduledAt->format('d/m/Y H:i') . ' hs.');
    }

    private function recordAudit(
        PushNotification $notification,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        array $metadata = [],
    ): void {
        PushNotificationAudit::query()->create([
            'push_notification_id' => $notification->id,
            'actor_user_id' => request()->user()?->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'metadata' => $metadata === [] ? null : $metadata,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
