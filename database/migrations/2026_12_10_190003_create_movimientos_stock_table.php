<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_stock', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('serie_id')->nullable()->constrained('series');

            $table->string('motivo', 30);
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20)->nullable();

            $table->foreignId('deposito_origen_id')->nullable()->constrained('depositos');
            $table->foreignId('deposito_destino_id')->nullable()->constrained('depositos');
            $table->foreignId('tercero_id')->nullable()->constrained('terceros');

            // Para los productos que no llevan serie. Con serie es siempre 1:
            // la unidad es la serie.
            $table->integer('cantidad')->default(1);

            $table->date('fecha');
            $table->nullableMorphs('origen');
            $table->foreignId('registrado_por')->nullable()->constrained('users');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'fecha']);
            $table->index(['serie_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
    }
};
