<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas_compra', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo', 20);
            $table->string('letra', 1);

            // El número no lo pone IVIX, lo pone el proveedor: por eso son
            // texto y entero libres, no una serie propia.
            $table->string('punto_venta', 5);
            $table->unsignedInteger('numero');

            $table->foreignId('tercero_id')->constrained('terceros');
            $table->date('fecha');
            $table->date('vence_el')->nullable();
            $table->string('moneda', 3)->default('ARS');

            $table->bigInteger('neto')->default(0);
            $table->bigInteger('iva')->default(0);
            $table->bigInteger('percepciones')->default(0);
            $table->bigInteger('total')->default(0);

            $table->string('cae', 20)->nullable();
            $table->foreignId('asiento_id')->nullable()->constrained('asientos');
            $table->foreignId('registrado_por')->nullable()->constrained('users');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // El control que justifica el módulo: la misma factura dos veces
            // es pagarle dos veces al proveedor. La base lo garantiza aunque
            // dos personas carguen a la vez.
            $table->unique(['tercero_id', 'tipo', 'letra', 'punto_venta', 'numero'], 'facturas_compra_unica');
            $table->index(['tercero_id', 'fecha']);
        });

        Schema::create('factura_compra_renglones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factura_compra_id')->constrained('facturas_compra')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('cuenta_id')->nullable()->constrained('plan_cuentas');
            $table->string('detalle');
            $table->string('cantidad', 20);
            $table->bigInteger('precio_unitario');
            $table->string('descuento_porciento', 10)->default('0');
            $table->unsignedSmallInteger('alicuota');
            $table->bigInteger('neto');
            $table->timestamps();

            $table->unique(['factura_compra_id', 'orden']);
        });

        Schema::create('factura_compra_percepciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factura_compra_id')->constrained('facturas_compra')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->bigInteger('importe');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factura_compra_percepciones');
        Schema::dropIfExists('factura_compra_renglones');
        Schema::dropIfExists('facturas_compra');
    }
};
