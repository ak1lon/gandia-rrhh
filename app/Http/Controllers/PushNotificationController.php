<?php

namespace App\Http\Controllers;

use App\Models\GrupoReceptorExterno;
use App\Models\ListaDestinatarios;
use App\Models\Motivo;
use App\Models\PushNotification;
use App\Models\PushNotificationAudit;
use App\Models\PushNotificationTemplate;
use App\Models\ReceptorExterno;
use App\Models\User;
use App\Services\NotificationTrackingMetrics;
use App\Services\PushNotificationDispatcher;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
                $q->where('reason', 'like', '%'.$request->q_reason.'%')
                    ->orWhere('title', 'like', '%'.$request->q_reason.'%');
            });
        }

        if ($request->filled('q_sender')) {
            $query->where('sender', 'like', '%'.$request->q_sender.'%');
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
        $this->normalizeLinkInputs($request);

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
            'action_text' => 'nullable|string|max:255',
            'recipients' => 'nullable|array|max:1000',
            'recipients.*' => ['integer', 'distinct', 'exists:users,id'],
            'external_recipients' => 'nullable|array|max:1000',
            'external_recipients.*' => ['integer', 'distinct', 'exists:receptores_externos,id'],
            'requiere_firma' => 'nullable|boolean',
            'manual_dnis' => 'nullable|array|max:100',
            'manual_dnis.*' => ['required', 'string', 'regex:/^[0-9]{6,12}$/', 'distinct'],
            ...$this->attachmentRules(),
        ]);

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
                ['nombre' => 'DNI '.$dni],
            );
            $externalRecipientIds[] = (int) $externalRecipient->id;
        }
        $externalRecipientIds = array_values(array_unique($externalRecipientIds));

        ['attachments' => $attachments, 'image_path' => $imagePath] = $this->persistAttachments(
            $request->file('attachments', []),
            $validated['reused_attachments'] ?? [],
        );

        $motivo = ! empty($validated['motivo_id'])
            ? Motivo::query()->findOrFail((int) $validated['motivo_id'])
            : null;
        $reason = $motivo?->descripcion ?? $validated['reason'];
        $title = ! empty($validated['title']) ? $validated['title'] : $reason;
        $linkUrl = ! empty($validated['link_url']) ? trim((string) $validated['link_url']) : null;
        $actionText = $this->normalizeActionText(
            $linkUrl,
            isset($validated['action_text']) ? (string) $validated['action_text'] : null,
        );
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
            'requiere_firma' => $request->boolean('requiere_firma'),
        ];

        if ($sendMode === 'schedule') {
            $scheduledAt = Carbon::parse((string) $validated['scheduled_at'], config('app.timezone'));

            PushNotification::create([
                ...$notificationData,
                'notification_date' => $validated['notification_date'] ?? $scheduledAt->toDateString(),
                'scheduled_at' => $scheduledAt,
                'status' => PushNotification::STATUS_PROGRAMADA,
            ]);

            $successMessage = 'Notificación programada para el '.$scheduledAt->format('d/m/Y H:i').' hs.';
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

        $notificationData = $notification?->only([
            'title',
            'motivo_id',
            'reason',
            'body',
            'sender',
            'sender_show_section',
            'priority',
            'link_url',
            'action_text',
        ]);
        if ($notification !== null) {
            $buttonText = $this->normalizeActionText(
                $notification->link_url,
                $notification->action_text,
            );
            $notificationData['url'] = $notification->link_url;
            $notificationData['action_text'] = $buttonText;
            $notificationData['button_text'] = $buttonText;
            $notificationData['attachments'] = $notification->resolvedFileAttachments();
        }

        return response()->json([
            'notification' => $notificationData,
        ]);
    }

    public function details(
        PushNotification $notification,
        NotificationTrackingMetrics $trackingMetrics,
    ): JsonResponse {
        $buttonText = $this->normalizeActionText(
            $notification->link_url,
            $notification->action_text,
        );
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
                'name' => $user?->name ?? 'Usuario #'.$id,
                'identifier' => $user?->legajo ?: $user?->leg_numero,
            ];
        })->concat($externalRecipientIds->map(function (int $id) use ($externalRecipients): array {
            $recipient = $externalRecipients->get($id);

            return [
                'type' => 'externo',
                'name' => $recipient?->nombre ?? 'Receptor #'.$id,
                'identifier' => $recipient?->dni,
            ];
        }))->values();

        $fileAttachments = $notification->resolvedFileAttachments();
        $linkAttachments = collect($notification->attachments ?? [])
            ->filter(static fn (mixed $attachment): bool => is_array($attachment) && ($attachment['type'] ?? null) === 'link')
            ->values()
            ->all();
        $attachments = [...$fileAttachments, ...$linkAttachments];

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
                'url' => $notification->link_url,
                'action_text' => $buttonText,
                'button_text' => $buttonText,
                'attachments' => $attachments,
            ],
            'recipients' => $recipients,
            'tracking' => $trackingMetrics->forNotification($notification),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $this->normalizeLinkInputs($request);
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
            'action_text' => 'nullable|string|max:255',
            ...$this->attachmentRules(),
        ]);

        $motivo = ! empty($validated['motivo_id'])
            ? Motivo::query()->findOrFail((int) $validated['motivo_id'])
            : null;
        $templateAttachments = $this->persistAttachments(
            $request->file('attachments', []),
            $validated['reused_attachments'] ?? [],
        )['attachments'];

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
            'action_text' => $this->normalizeActionText(
                $validated['link_url'] ?? null,
                isset($validated['action_text']) ? (string) $validated['action_text'] : null,
            ),
            'attachments' => $templateAttachments === [] ? null : $templateAttachments,
        ]);

        return redirect()->route('cola-revision.index')->with('success', 'Plantilla guardada correctamente.');
    }

    public function showTemplate(PushNotificationTemplate $template): JsonResponse
    {
        $data = $template->only([
            'title',
            'motivo_id',
            'reason',
            'body',
            'sender',
            'sender_show_section',
            'priority',
            'link_url',
            'action_text',
        ]);
        $buttonText = $this->normalizeActionText($template->link_url, $template->action_text);
        $data['url'] = $template->link_url;
        $data['action_text'] = $buttonText;
        $data['button_text'] = $buttonText;
        $data['attachments'] = $this->attachmentsForClient($template->attachments);

        return response()->json($data);
    }

    public function templates(): View
    {
        return view('push-notifications.templates', [
            'templates' => PushNotificationTemplate::query()->orderBy('nombre')->get(),
            'scheduledNotifications' => PushNotification::query()
                ->where('status', PushNotification::STATUS_PROGRAMADA)
                ->whereNotNull('scheduled_at')
                ->orderBy('scheduled_at')
                ->get([
                    'id',
                    'title',
                    'reason',
                    'scheduled_at',
                    'recipients',
                    'external_recipients',
                ]),
        ]);
    }

    public function destroyTemplate(PushNotificationTemplate $template): RedirectResponse
    {
        $template->delete();

        return redirect()->route('cola-revision.templates.index')->with('success', 'Plantilla eliminada.');
    }

    public function storeExternalGroup(Request $request): JsonResponse
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre', ''))]);
        $validated = $request->validate([
            'nombre' => 'required|string|max:255|unique:grupos_receptores_externos,nombre',
        ]);

        $group = GrupoReceptorExterno::query()->create(['nombre' => $validated['nombre']]);

        return response()->json($this->externalGroupPayload($group), 201);
    }

    public function addExternalGroupRecipients(Request $request, GrupoReceptorExterno $grupo): JsonResponse
    {
        $validated = $request->validate([
            'dnis' => 'required|string|max:20000',
        ]);

        $tokens = preg_split('/[\s,;]+/', (string) $validated['dnis'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $valid = [];
        $invalid = [];
        foreach (array_unique($tokens) as $token) {
            if (preg_match('/^[0-9]{6,12}$/', $token) === 1) {
                $valid[] = $token;
            } else {
                $invalid[] = $token;
            }
        }

        if ($valid === []) {
            throw ValidationException::withMessages([
                'dnis' => 'No se encontraron DNIs válidos (6 a 12 dígitos).',
            ]);
        }

        $recipients = DB::transaction(function () use ($valid, $grupo): array {
            $result = [];
            foreach ($valid as $dni) {
                $recipient = ReceptorExterno::query()->firstOrCreate(
                    ['dni' => $dni],
                    ['nombre' => 'DNI '.$dni],
                );
                if ($recipient->grupo_id !== $grupo->id) {
                    $recipient->update(['grupo_id' => $grupo->id]);
                }
                $result[] = [
                    'id' => $recipient->id,
                    'dni' => $recipient->dni,
                    'nombre' => $recipient->nombre,
                ];
            }

            return $result;
        });

        return response()->json([
            'group' => $this->externalGroupPayload($grupo),
            'added' => $recipients,
            'invalid' => $invalid,
        ]);
    }

    public function storeLeaderList(Request $request): JsonResponse
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre', ''))]);
        $validated = $request->validate([
            'nombre' => 'required|string|max:255|unique:listas_destinatarios,nombre',
            'user_ids' => 'required|array|min:1|max:1000',
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $list = ListaDestinatarios::query()->create([
            'nombre' => $validated['nombre'],
            'user_ids' => array_values(array_map('intval', $validated['user_ids'])),
        ]);

        return response()->json([
            'id' => $list->id,
            'nombre' => $list->nombre,
            'user_ids' => $list->user_ids,
        ], 201);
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
            ->with('success', 'Notificación reprogramada para el '.$newScheduledAt->format('d/m/Y H:i').' hs.');
    }

    /**
     * @return array<string, mixed>
     */
    private function externalGroupPayload(GrupoReceptorExterno $group): array
    {
        $recipients = $group->receptores()->orderBy('dni')->get(['id', 'dni', 'nombre']);

        return [
            'id' => $group->id,
            'nombre' => $group->nombre,
            'receptores' => $recipients->map(static fn (ReceptorExterno $recipient): array => [
                'id' => $recipient->id,
                'dni' => $recipient->dni,
                'nombre' => $recipient->nombre,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attachmentRules(): array
    {
        $attachmentConfig = config('push_notifications.attachments');
        $mimeMap = $attachmentConfig['allowed'];

        return [
            'attachments' => ['nullable', 'array', 'max:'.(int) $attachmentConfig['max_files']],
            'attachments.*' => [
                'file',
                'max:'.(int) $attachmentConfig['max_file_size_kb'],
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
            'reused_attachments' => ['nullable', 'array', 'max:'.(int) $attachmentConfig['max_files']],
            'reused_attachments.*.path' => ['required', 'string', 'regex:#^notifications/attachments/(?!\.)[A-Za-z0-9._-]+$#'],
            'reused_attachments.*.name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @param  array<int, mixed>|UploadedFile|null  $uploaded
     * @param  array<int, array{path: string, name?: string|null}>  $reusedItems
     * @return array{attachments: array<int, array<string, string>>, image_path: string|null}
     */
    private function persistAttachments(mixed $uploaded, array $reusedItems): array
    {
        $config = config('push_notifications.attachments');
        $allowedMimes = array_unique(array_merge(...array_values($config['allowed'])));
        $disk = Storage::disk('public');
        $files = array_values(array_filter(
            (array) $uploaded,
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));

        $reused = [];
        foreach ($reusedItems as $item) {
            $reused[$item['path']] = $item;
        }

        if (count($files) + count($reused) > (int) $config['max_files']) {
            throw ValidationException::withMessages([
                'attachments' => 'Se superó la cantidad máxima de archivos permitidos.',
            ]);
        }

        $totalSizeBytes = array_sum(array_map(
            static fn (UploadedFile $file): int => (int) $file->getSize(),
            $files,
        ));
        $attachments = [];
        foreach ($reused as $path => $item) {
            $mimeType = $disk->exists($path) ? strtolower((string) $disk->mimeType($path)) : '';
            if (! in_array($mimeType, $allowedMimes, true)) {
                throw ValidationException::withMessages([
                    'attachments' => 'Un adjunto reutilizado ya no está disponible o no es válido.',
                ]);
            }

            $totalSizeBytes += (int) $disk->size($path);
            $attachments[] = [
                'type' => 'file',
                'path' => $path,
                'name' => ! empty($item['name']) ? (string) $item['name'] : basename($path),
                'mime_type' => $mimeType,
            ];
        }

        if ($totalSizeBytes > (int) $config['max_total_size_kb'] * 1024) {
            throw ValidationException::withMessages([
                'attachments' => 'El tamaño total de los archivos supera el límite permitido.',
            ]);
        }

        foreach ($files as $file) {
            $path = $file->store('notifications/attachments', 'public');
            if (! is_string($path) || $path === '') {
                throw new \RuntimeException('No se pudo almacenar un adjunto de la notificación.');
            }

            $attachments[] = [
                'type' => 'file',
                'path' => $path,
                'name' => $file->getClientOriginalName(),
                'mime_type' => strtolower((string) $file->getMimeType()),
            ];
        }

        $imagePath = null;
        foreach ($attachments as $attachment) {
            if (str_starts_with($attachment['mime_type'], 'image/')) {
                $imagePath = $attachment['path'];
                break;
            }
        }

        return ['attachments' => $attachments, 'image_path' => $imagePath];
    }

    /**
     * @param  array<int, mixed>|null  $attachments
     * @return array<int, array<string, string>>
     */
    private function attachmentsForClient(?array $attachments): array
    {
        return collect($attachments ?? [])
            ->filter(static fn (mixed $attachment): bool => is_array($attachment)
                && ($attachment['type'] ?? null) === 'file'
                && ! empty($attachment['path']))
            ->map(static fn (array $attachment): array => [
                'type' => 'file',
                'path' => (string) $attachment['path'],
                'name' => (string) ($attachment['name'] ?? basename((string) $attachment['path'])),
                'mime_type' => (string) ($attachment['mime_type'] ?? 'application/octet-stream'),
                'url' => url(Storage::url(ltrim((string) $attachment['path'], '/'))),
            ])
            ->values()
            ->all();
    }

    private function normalizeLinkInputs(Request $request): void
    {
        if (! $request->exists('link_url') && $request->exists('url')) {
            $request->merge(['link_url' => $request->input('url')]);
        }

        if (! $request->exists('action_text') && $request->exists('button_text')) {
            $request->merge(['action_text' => $request->input('button_text')]);
        }
    }

    private function normalizeActionText(?string $linkUrl, ?string $actionText): ?string
    {
        $actionText = trim((string) $actionText);

        if ($linkUrl === null || $actionText === '' || $actionText === trim($linkUrl)) {
            return null;
        }

        return $actionText;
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
