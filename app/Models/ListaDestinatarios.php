<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListaDestinatarios extends Model
{
    protected $table = 'listas_destinatarios';

    protected $fillable = ['nombre', 'user_ids'];

    protected function casts(): array
    {
        return [
            'user_ids' => 'array',
        ];
    }
}
