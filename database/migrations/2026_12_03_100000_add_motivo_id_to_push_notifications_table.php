<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_notifications', function (Blueprint $table): void {
            $table->foreignId('motivo_id')
                ->nullable()
                ->after('reason')
                ->constrained('motivos')
                ->nullOnDelete();
        });

        DB::table('motivos')->get(['id', 'descripcion'])->each(function (object $motivo): void {
            DB::table('push_notifications')
                ->whereNull('motivo_id')
                ->where('reason', $motivo->descripcion)
                ->update(['motivo_id' => $motivo->id]);
        });
    }

    public function down(): void
    {
        Schema::table('push_notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('motivo_id');
        });
    }
};
