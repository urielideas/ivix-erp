<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->string('numero', 80);
            $table->string('estado', 20);

            // Dónde está, si está en nuestro poder; de quién es, si ya salió.
            // Que las dos puedan ser nulas es a propósito: una unidad
            // entregada no ocupa depósito, y una en stock no tiene dueño.
            $table->foreignId('deposito_id')->nullable()->constrained('depositos');
            $table->foreignId('tercero_id')->nullable()->constrained('terceros');

            $table->date('entregada_el')->nullable();
            $table->date('garantia_hasta')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            // Dos productos distintos pueden tener la serie «0001» cada uno;
            // lo que no puede haber es la misma dos veces para el mismo.
            $table->unique(['producto_id', 'numero']);
            $table->index(['estado', 'deposito_id']);
            $table->index('numero');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
