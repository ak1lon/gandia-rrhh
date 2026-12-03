<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'codigo',
    'titulo',
    'descripcion',
    'periodo',
    'archivo_path',
    'fecha_publicacion',
    'fecha_vencimiento',
    'requiere_firma',
    'activo',
    'es_ejemplo',
])]
class DocumentoPublicacion extends Model
{
    protected $table = 'documento_publicaciones';

    protected function casts(): array
    {
        return [
            'fecha_publicacion' => 'date:Y-m-d',
            'fecha_vencimiento' => 'date:Y-m-d',
            'requiere_firma' => 'boolean',
            'activo' => 'boolean',
            'es_ejemplo' => 'boolean',
        ];
    }
}
