<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('empresa')->nullable()->after('seccion');
        });

        foreach (['Mercamax', 'Mixxo', 'Cordiez'] as $empresa) {
            DB::table('users')
                ->whereRaw('LOWER(seccion) LIKE ?', ['%' . mb_strtolower($empresa) . '%'])
                ->update(['empresa' => $empresa]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('empresa');
        });
    }
};
