<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Documento;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use TCPDF;

class NotificationSignatureDocumentService
{
    /**
     * @return array<int, int>
     */
    public function crearPendientes(PushNotification $notification): array
    {
        $recipientIds = is_array($notification->recipients) ? $notification->recipients : [];
        $documentosPorUsuario = [];

        foreach (User::query()->whereIn('id', $recipientIds)->where('role', 'empleado')->get() as $user) {
            $codigo = 'NOT-'.$notification->id.'-U'.$user->id;
            $documento = Documento::query()->firstOrNew([
                'push_notification_id' => $notification->id,
                'user_id' => $user->id,
            ]);

            if ($documento->exists) {
                $documentosPorUsuario[$user->id] = $documento->id;

                continue;
            }

            $archivoPath = 'documentos/notificaciones/'.$notification->id.'/'.$user->id.'.pdf';
            $pdf = $this->generarPdf($notification, $user);
            Storage::disk('local')->put($archivoPath, $pdf);

            $documento->forceFill([
                'codigo' => $codigo,
                'tipo' => Documento::TIPO_NOTIFICACION,
                'titulo' => (string) $notification->title,
                'descripcion' => (string) $notification->body,
                'estado_firma' => Documento::ESTADO_PENDIENTE,
                'requiere_firma' => true,
                'fecha_publicacion' => $notification->notification_date?->toDateString() ?? now()->toDateString(),
                'archivo_path' => $archivoPath,
            ])->save();
            $documentosPorUsuario[$user->id] = $documento->id;
        }

        return $documentosPorUsuario;
    }

    private function generarPdf(PushNotification $notification, User $user): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name', 'RRHH'));
        $pdf->SetAuthor((string) $notification->sender);
        $pdf->SetTitle((string) $notification->title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        $html = '<h1>'.e((string) $notification->title).'</h1>'
            .'<p><strong>Destinatario:</strong> '.e((string) ($user->name ?? '')).'</p>'
            .'<p><strong>Emisor:</strong> '.e((string) $notification->sender).'</p>'
            .'<hr>'
            .'<p>'.nl2br(e((string) $notification->body)).'</p>';

        $pdf->writeHTML($html, true, false, true, false, '');

        return $pdf->Output('notificacion-'.$notification->id.'.pdf', 'S');
    }
}
