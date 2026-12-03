<?php

namespace Tests\Feature;

use App\Models\Legajo;
use App\Models\Motivo;
use Database\Seeders\LegajoPruebaSeeder;
use Database\Seeders\MotivoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersPruebaTest extends TestCase
{
    use RefreshDatabase;

    public function test_legajo_prueba_seeder_creates_registration_ready_range_idempotently(): void
    {
        $seeder = new LegajoPruebaSeeder;
        $seeder->run();
        $seeder->run();

        $legajos = Legajo::query()
            ->whereBetween('leg_numero', [4001, 4029])
            ->orderBy('leg_numero')
            ->get();

        $this->assertCount(29, $legajos);
        $this->assertSame(range(4001, 4029), $legajos->pluck('leg_numero')->all());
        $this->assertTrue($legajos->every(fn (Legajo $legajo): bool => $legajo->estaActivo()));
    }

    public function test_motivo_seeder_adds_four_test_motives_idempotently(): void
    {
        $seeder = new MotivoSeeder;
        $seeder->run();
        $seeder->run();

        $codigos = [
            'ausentismo_inasistencia',
            'solicitud_licencia',
            'capacitacion_formacion',
            'incidente_seguridad',
        ];

        $this->assertSame(4, Motivo::query()->whereIn('codigo', $codigos)->count());
    }
}
