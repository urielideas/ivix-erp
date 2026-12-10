<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terceros', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('razon_social', 200);
            $table->string('nombre_fantasia', 200)->nullable();

            // El número va sin guiones ni puntos: así se compara y así se
            // busca. El formato con guiones se arma al mostrarlo.
            $table->unsignedSmallInteger('tipo_documento');
            $table->string('numero_documento', 20)->nullable();

            $table->unsignedSmallInteger('condicion_iva');
            $table->string('condicion_iibb', 24)->nullable();
            $table->string('numero_iibb', 20)->nullable();

            // Una jurisdicción de Convenio Multilateral puede ser varias, por
            // eso va aparte y no como una columna sola.
            $table->boolean('es_agente_retencion')->default(false);
            $table->boolean('es_agente_percepcion')->default(false);

            $table->boolean('activo')->default(true);
            $table->string('notas', 1000)->nullable();
            $table->timestamps();

            // No puede haber dos fichas con el mismo documento: dos fichas son
            // dos cuentas corrientes del mismo CUIT, y esa plata después no
            // cierra con nada.
            $table->unique(['tipo_documento', 'numero_documento']);
            $table->index(['activo', 'razon_social']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terceros');
    }
};
