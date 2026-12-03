<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('title')->nullable();
            $table->foreignId('motivo_id')
                ->nullable()
                ->constrained('motivos')
                ->nullOnDelete();
            $table->string('reason');
            $table->text('body');
            $table->string('sender');
            $table->boolean('sender_show_section')->default(false);
            $table->string('priority', 20)->default('normal');
            $table->string('link_url', 2048)->nullable();
            $table->string('action_text', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notification_templates');
    }
};
