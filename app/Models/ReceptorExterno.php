<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceptorExterno extends Model
{
    protected $table = 'receptores_externos';

    protected $fillable = ['dni', 'nombre', 'contacto', 'grupo_id'];

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoReceptorExterno::class, 'grupo_id');
    }
}
