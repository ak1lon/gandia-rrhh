<?php

namespace Database\Seeders;

use App\Models\Documento;
use App\Models\User;
use Illuminate\Database\Seeder;

class DocumentosDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $usuario = User::query()->where('email', 'admin@admin.com')->first();
        if ($usuario === null) {
            return;
        }

        $documentos = [
            [
                'codigo' => 'recibo-agosto-2026',
                'tipo' => Documento::TIPO_RECIBO_SUELDO,
                'titulo' => 'Recibo de haberes · Agosto 2026',
                'descripcion' => 'Liquidación de haberes de agosto de 2026.',
                'periodo' => '08/2026',
                'estado_firma' => Documento::ESTADO_PENDIENTE,
                'requiere_firma' => true,
                'fecha_publicacion' => '2026-09-26',
                'fecha_vencimiento' => '2026-10-03',
            ],
            [
                'codigo' => 'recibo-julio-2026',
                'tipo' => Documento::TIPO_RECIBO_SUELDO,
                'titulo' => 'Recibo de haberes · Julio 2026',
                'descripcion' => 'Liquidación de haberes de julio de 2026.',
                'periodo' => '07/2026',
                'estado_firma' => Documento::ESTADO_FIRMADO,
                'requiere_firma' => true,
                'fecha_publicacion' => '2026-08-30',
                'fecha_vencimiento' => null,
            ],
            [
                'codigo' => 'sac-primer-semestre-2026',
                'tipo' => Documento::TIPO_RECIBO_SUELDO,
                'titulo' => 'SAC 1er semestre 2026',
                'descripcion' => 'Recibo del sueldo anual complementario del primer semestre de 2026.',
                'periodo' => '06/2026',
                'estado_firma' => Documento::ESTADO_FIRMADO,
                'requiere_firma' => true,
                'fecha_publicacion' => '2026-07-04',
                'fecha_vencimiento' => null,
            ],
            [
                'codigo' => 'notificacion-vacaciones-2026-27',
                'tipo' => Documento::TIPO_NOTIFICACION,
                'titulo' => 'Notificación de vacaciones 2026/27',
                'descripcion' => 'Revisá la información y las indicaciones de Gestión de las Personas sobre vacaciones 2026/27.',
                'periodo' => '2026/27',
                'estado_firma' => Documento::ESTADO_PENDIENTE,
                'requiere_firma' => true,
                'fecha_publicacion' => '2026-09-26',
                'fecha_vencimiento' => null,
            ],
            [
                'codigo' => 'permiso-tramite-personal',
                'tipo' => Documento::TIPO_DOCUMENTO,
                'titulo' => 'Permiso por trámite personal',
                'descripcion' => 'Constancia de permiso por trámite personal.',
                'periodo' => null,
                'estado_firma' => Documento::ESTADO_FIRMADO,
                'requiere_firma' => true,
                'fecha_publicacion' => '2026-08-12',
                'fecha_vencimiento' => null,
            ],
            [
                'codigo' => 'reglamento-uniformes',
                'tipo' => Documento::TIPO_DOCUMENTO,
                'titulo' => 'Reglamento de uniformes',
                'descripcion' => 'Comunicación informativa sobre el reglamento de uniformes.',
                'periodo' => null,
                'estado_firma' => Documento::ESTADO_NO_REQUIERE_FIRMA,
                'requiere_firma' => false,
                'fecha_publicacion' => '2026-08-01',
                'fecha_vencimiento' => null,
            ],
        ];

        foreach ($documentos as $datos) {
            Documento::query()->updateOrCreate(
                ['user_id' => $usuario->id, 'codigo' => $datos['codigo']],
                [...$datos, 'user_id' => $usuario->id, 'es_ejemplo' => true],
            );
        }
    }
}
