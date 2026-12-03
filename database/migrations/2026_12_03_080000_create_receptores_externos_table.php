<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receptores_externos', function (Blueprint $table): void {
            $table->id();
            $table->string('dni', 20)->unique();
            $table->string('nombre');
            $table->string('contacto')->nullable();
            $table->foreignId('grupo_id')
                ->nullable()
                ->constrained('grupos_receptores_externos')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receptores_externos');
    }
};
