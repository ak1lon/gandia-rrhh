<?php

namespace Tests\Feature;

use App\Models\Motivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotivosCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_only_active_motives_in_description_order(): void
    {
        Motivo::query()->create([
            'codigo' => 'zeta',
            'descripcion' => 'Zeta',
            'activo' => true,
        ]);
        Motivo::query()->create([
            'codigo' => 'alfa',
            'descripcion' => 'Alfa',
            'activo' => true,
        ]);
        Motivo::query()->create([
            'codigo' => 'inactivo',
            'descripcion' => 'Inactivo',
            'activo' => false,
        ]);

        $this->getJson('/api/v1/motivos')
            ->assertOk()
            ->assertJsonPath('motivos.0.codigo', 'alfa')
            ->assertJsonPath('motivos.1.codigo', 'zeta')
            ->assertJsonMissing(['codigo' => 'inactivo']);
    }
}
