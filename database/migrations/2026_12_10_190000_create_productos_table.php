<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('tipo', 20)->default('bien');

            // Define si el producto se sigue unidad por unidad. Cambiarlo con
            // movimientos ya cargados dejaría stock que no se puede explicar,
            // así que la pantalla no lo deja una vez que hay historia.
            $table->boolean('lleva_serie')->default(false);

            $table->string('unidad', 20)->default('unidad');
            $table->unsignedInteger('garantia_meses')->default(0);

            // El precio vive acá y no se tipea en cada factura: tipearlo es
            // pedir que alguna vez salga mal, y una factura con el precio
            // mal ya salió. En centavos, como todo importe.
            $table->bigInteger('precio_lista')->nullable();

            // 21 % por omisión: es la que corresponde salvo excepción, y
            // dejarla en blanco obliga a elegirla cada vez.
            $table->unsignedSmallInteger('alicuota_iva')->default(5);
            $table->boolean('activo')->default(true);

            $table->foreignId('cuenta_venta_id')->nullable()->constrained('plan_cuentas');
            $table->foreignId('cuenta_costo_id')->nullable()->constrained('plan_cuentas');
            $table->foreignId('cuenta_stock_id')->nullable()->constrained('plan_cuentas');

            $table->timestamps();

            $table->index(['activo', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
