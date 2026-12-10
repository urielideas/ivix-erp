<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ejercicio_id')->constrained('ejercicios')->restrictOnDelete();

            // Correlativo dentro del ejercicio: es el número del Libro Diario.
            $table->unsignedInteger('numero');

            $table->date('fecha');
            $table->string('concepto', 255);
            $table->string('moneda', 3);
            // Apertura y cierre no son movimientos del período y se
            // listan aparte en los libros.
            $table->string('tipo', 20)->default('normal');
            $table->string('estado', 16)->default('borrador');

            // El comprobante que lo generó, si no se cargó a mano.
            $table->nullableMorphs('origen');

            // Un asiento registrado no se edita: si está mal, otro lo
            // revierte y los dos quedan apuntándose.
            $table->foreignId('revierte_a_id')->nullable()->constrained('asientos')->nullOnDelete();
            $table->foreignId('revertido_por_id')->nullable()->constrained('asientos')->nullOnDelete();

            $table->timestamp('registrado_at')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ejercicio_id', 'numero']);

            // El Libro Diario se lee por fecha, y el Mayor filtra por estado.
            $table->index(['fecha', 'numero']);
            $table->index(['estado', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asientos');
    }
};
