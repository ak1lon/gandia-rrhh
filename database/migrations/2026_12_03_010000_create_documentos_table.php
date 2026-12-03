<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('codigo', 80);
            $table->string('tipo', 32);
            $table->string('titulo', 180);
            $table->text('descripcion')->nullable();
            $table->string('periodo', 40)->nullable();
            $table->string('estado_firma', 24)->default('pendiente');
            $table->boolean('requiere_firma')->default(true);
            $table->date('fecha_publicacion')->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->timestamp('firmado_at')->nullable();
            $table->boolean('firma_conforme')->nullable();
            $table->string('motivo_disconformidad', 500)->nullable();
            $table->string('firma_path')->nullable();
            $table->boolean('es_ejemplo')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'codigo']);
            $table->index(['user_id', 'estado_firma', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
