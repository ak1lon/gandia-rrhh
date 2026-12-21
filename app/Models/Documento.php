<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'codigo',
    'tipo',
    'titulo',
    'descripcion',
    'archivo_path',
    'archivo_firmado_path',
    'periodo',
    'estado_firma',
    'requiere_firma',
    'fecha_publicacion',
    'fecha_vencimiento',
    'firmado_at',
    'firma_conforme',
    'motivo_disconformidad',
    'codigo_disconformidad',
    'firma_path',
    'es_ejemplo',
    'push_notification_id',
])]
class Documento extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_FIRMADO = 'firmado';

    public const ESTADO_NO_REQUIERE_FIRMA = 'no_requiere_firma';

    public const TIPO_RECIBO_SUELDO = 'recibo_sueldo';

    public const TIPO_NOTIFICACION = 'notificacion';

    public const TIPO_DOCUMENTO = 'documento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requiere_firma' => 'boolean',
            'fecha_publicacion' => 'date:Y-m-d',
            'fecha_vencimiento' => 'date:Y-m-d',
            'firmado_at' => 'datetime',
            'firma_conforme' => 'boolean',
            'es_ejemplo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
