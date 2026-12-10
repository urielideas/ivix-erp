<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo', 20);
            $table->string('letra', 1);
            $table->foreignId('punto_venta_id')->constrained('puntos_venta');
            $table->unsignedInteger('numero');

            $table->foreignId('tercero_id')->constrained('terceros');
            $table->date('fecha');
            $table->date('vence_el')->nullable();
            $table->string('moneda', 3)->default('ARS');
            $table->string('cotizacion', 20)->nullable();

            // Guardados en centavos, como todo el resto. Son una foto de lo
            // que se emitió: el detalle puede recalcularse, pero lo que se
            // le entregó al cliente dice esto.
            $table->bigInteger('neto')->default(0);
            $table->bigInteger('iva')->default(0);
            $table->bigInteger('total')->default(0);

            $table->string('estado', 20)->default('emitido');

            // Mientras no haya certificado de ARCA, lo que se emite no tiene
            // validez fiscal y el comprobante tiene que decirlo.
            $table->boolean('es_fiscal')->default(false);
            $table->string('cae', 20)->nullable();
            $table->date('cae_vence')->nullable();

            $table->foreignId('asiento_id')->nullable()->constrained('asientos');
            $table->foreignId('emitido_por')->nullable()->constrained('users');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Cada tipo y letra lleva su propia numeración en cada punto de
            // venta: ARCA las sigue por separado.
            $table->unique(['punto_venta_id', 'tipo', 'letra', 'numero']);
            $table->index(['tercero_id', 'fecha']);
            $table->index('fecha');
        });

        Schema::create('comprobante_renglones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('serie_id')->nullable()->constrained('series');
            $table->string('detalle');
            $table->string('cantidad', 20);
            $table->bigInteger('precio_unitario');
            $table->string('descuento_porciento', 10)->default('0');
            $table->unsignedSmallInteger('alicuota');
            $table->bigInteger('neto');
            $table->timestamps();

            $table->unique(['comprobante_id', 'orden']);
        });

        Schema::create('comprobante_alicuotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes')->cascadeOnDelete();
            $table->unsignedSmallInteger('alicuota');
            $table->bigInteger('neto');
            $table->bigInteger('iva');
            $table->timestamps();

            $table->unique(['comprobante_id', 'alicuota']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobante_alicuotas');
        Schema::dropIfExists('comprobante_renglones');
        Schema::dropIfExists('comprobantes');
    }
};
