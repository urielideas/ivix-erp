<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ejercicio_id')->constrained('ejercicios')->cascadeOnDelete();
            $table->date('desde');
            $table->date('hasta');

            // Cerrar un mes es lo que impide que una carga tardía mueva un
            // saldo que ya se informó al contador.
            $table->string('estado', 16)->default('abierto');
            $table->timestamp('cerrado_at')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ejercicio_id', 'desde']);

            // Para una fecha dada hay que encontrar su período: la búsqueda es
            // por rango, no por igualdad.
            $table->index(['desde', 'hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos');
    }
};
