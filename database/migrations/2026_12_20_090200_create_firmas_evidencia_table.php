<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('firmas_evidencia', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('push_notification_id')->nullable()->constrained('push_notifications')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->boolean('conforme');
            $table->string('codigo_disconformidad', 80)->nullable();
            $table->string('motivo_disconformidad', 500)->nullable();
            $table->char('pdf_original_hash', 64);
            $table->char('pdf_firmado_hash', 64);
            $table->string('firma_path');
            $table->string('pdf_original_path');
            $table->string('pdf_firmado_path');
            $table->timestamp('firmado_at');
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo', 500)->nullable();
            $table->timestamps();

            $table->unique(['documento_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firmas_evidencia');
    }
};
