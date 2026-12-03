<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documento_publicaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('titulo', 180);
            $table->text('descripcion')->nullable();
            $table->string('periodo', 40)->nullable();
            $table->string('archivo_path');
            $table->date('fecha_publicacion')->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->boolean('requiere_firma')->default(true);
            $table->boolean('activo')->default(true);
            $table->boolean('es_ejemplo')->default(true);
            $table->timestamps();
        });

        $codigosImportados = [];

        DB::table('documentos')
            ->where('tipo', 'recibo_sueldo')
            ->whereNotNull('archivo_path')
            ->orderBy('id')
            ->get([
                'codigo',
                'titulo',
                'descripcion',
                'periodo',
                'archivo_path',
                'fecha_publicacion',
                'fecha_vencimiento',
                'requiere_firma',
                'es_ejemplo',
                'created_at',
                'updated_at',
            ])
            ->each(function (object $documento) use (&$codigosImportados): void {
                if (isset($codigosImportados[$documento->codigo])) {
                    return;
                }

                $codigosImportados[$documento->codigo] = true;

                DB::table('documento_publicaciones')->insert([
                    'codigo' => $documento->codigo,
                    'titulo' => $documento->titulo,
                    'descripcion' => $documento->descripcion,
                    'periodo' => $documento->periodo,
                    'archivo_path' => $documento->archivo_path,
                    'fecha_publicacion' => $documento->fecha_publicacion,
                    'fecha_vencimiento' => $documento->fecha_vencimiento,
                    'requiere_firma' => $documento->requiere_firma,
                    'activo' => true,
                    'es_ejemplo' => $documento->es_ejemplo,
                    'created_at' => $documento->created_at,
                    'updated_at' => $documento->updated_at,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('documento_publicaciones');
    }
};
