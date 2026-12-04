<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_notification_templates', function (Blueprint $table): void {
            $table->json('attachments')->nullable()->after('action_text');
            $table->string('action_text', 255)->nullable()->change();
        });

        Schema::table('push_notifications', function (Blueprint $table): void {
            $table->string('action_text', 255)->nullable()->change();
        });

        Schema::create('listas_destinatarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->json('user_ids');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listas_destinatarios');

        Schema::table('push_notifications', function (Blueprint $table): void {
            $table->string('action_text', 60)->nullable()->change();
        });

        Schema::table('push_notification_templates', function (Blueprint $table): void {
            $table->string('action_text', 60)->nullable()->change();
            $table->dropColumn('attachments');
        });
    }
};
