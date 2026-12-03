<?php

namespace Database\Seeders;

use App\Models\GrupoReceptorExterno;
use Illuminate\Database\Seeder;

class ReceptoresExternosSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Mercamax', 'Mixxo', 'Cordiez'] as $nombre) {
            GrupoReceptorExterno::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
