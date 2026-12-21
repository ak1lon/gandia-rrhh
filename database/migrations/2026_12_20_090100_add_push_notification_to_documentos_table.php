<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos', function (Blueprint $table): void {
            $table->foreignId('push_notification_id')
                ->nullable()
                ->after('user_id')
                ->constrained('push_notifications')
                ->nullOnDelete();
            $table->unique(['push_notification_id', 'user_id'], 'documentos_notification_user_unique');
            $table->index(['push_notification_id', 'estado_firma']);
        });
    }

    public function down(): void
    {
        Schema::table('documentos', function (Blueprint $table): void {
            $table->dropUnique('documentos_notification_user_unique');
            $table->dropIndex(['push_notification_id', 'estado_firma']);
            $table->dropConstrainedForeignId('push_notification_id');
        });
    }
};
