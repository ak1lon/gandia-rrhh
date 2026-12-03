<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrupoReceptorExterno extends Model
{
    protected $table = 'grupos_receptores_externos';

    protected $fillable = ['nombre'];

    public function receptores(): HasMany
    {
        return $this->hasMany(ReceptorExterno::class, 'grupo_id');
    }
}
