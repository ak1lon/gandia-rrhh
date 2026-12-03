<?php

namespace Database\Seeders;

use App\Models\Motivo;
use Illuminate\Database\Seeder;

class MotivoSeeder extends Seeder
{
    public function run(): void
    {
        $motivos = [
            [
                'codigo' => 'desempeno_auditoria_caja',
                'descripcion' => 'DESEMPEÑO Y AUDITORÍA DE CAJA',
            ],
            [
                'codigo' => 'induccion_seguridad_higiene',
                'descripcion' => 'INDUCCIÓN Y SEGURIDAD HIGIENE',
            ],
            [
                'codigo' => 'cambio_turno_operativo',
                'descripcion' => 'CAMBIO DE TURNO OPERATIVO',
            ],
            [
                'codigo' => 'actualizacion_documentacion',
                'descripcion' => 'ACTUALIZACIÓN DE DOCUMENTACIÓN',
            ],
            [
                'codigo' => 'renovacion_carnet_sanitario',
                'descripcion' => 'RENOVACIÓN CARNET SANITARIO',
            ],
            [
                'codigo' => 'apercibimiento_llamado_atencion',
                'descripcion' => 'APERCIBIMIENTO / LLAMADO DE ATENCIÓN',
            ],
            [
                'codigo' => 'felicitacion_reconocimiento',
                'descripcion' => 'FELICITACIÓN / RECONOCIMIENTO',
            ],
            [
                'codigo' => 'ausentismo_inasistencia',
                'descripcion' => 'AUSENTISMO / INASISTENCIA',
            ],
            [
                'codigo' => 'solicitud_licencia',
                'descripcion' => 'SOLICITUD DE LICENCIA',
            ],
            [
                'codigo' => 'capacitacion_formacion',
                'descripcion' => 'CAPACITACIÓN / FORMACIÓN',
            ],
            [
                'codigo' => 'incidente_seguridad',
                'descripcion' => 'INCIDENTE DE SEGURIDAD E HIGIENE',
            ],
        ];

        foreach ($motivos as $motivo) {
            Motivo::query()->firstOrCreate(
                ['codigo' => $motivo['codigo']],
                [...$motivo, 'activo' => true],
            );
        }
    }
}
