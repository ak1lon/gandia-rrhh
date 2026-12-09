<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Administrador',
            'email' => 'admin@admin.com',
            'password' => bcrypt('123456'),
            'role' => 'admin',
        ]);

        $this->call(LegajoSeeder::class);
        $this->call(LegajoExtraSeeder::class);
        $this->call(LegajoPruebaSeeder::class);
        $this->call(LegajoPrueba5000Seeder::class);
        $this->call(SincronizarCargoSeccionUsuariosSeeder::class);
        $this->call(MotivoSeeder::class);
        $this->call(ReceptoresExternosSeeder::class);
        $this->call(DocumentosDemoSeeder::class);
    }
}
