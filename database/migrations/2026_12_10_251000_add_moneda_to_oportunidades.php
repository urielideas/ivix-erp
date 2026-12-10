<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oportunidades', function (Blueprint $table): void {
            // El calculador del sitio trabaja en pesos o en dólares. Guardar
            // todo como pesos le daría al vendedor un número mil veces
            // equivocado y lo diría frente al prospecto.
            $table->string('moneda', 3)->default('ARS')->after('equipos');
        });
    }

    public function down(): void
    {
        Schema::table('oportunidades', function (Blueprint $table): void {
            $table->dropColumn('moneda');
        });
    }
};
