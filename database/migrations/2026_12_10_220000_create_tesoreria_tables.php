<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_tesoreria', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 120);
            $table->string('tipo', 20)->default('caja');
            $table->string('moneda', 3)->default('ARS');

            // Dónde impacta en el libro. Sin esto la plata que entre acá no
            // se puede registrar.
            $table->foreignId('cuenta_contable_id')->nullable()->constrained('plan_cuentas');

            $table->string('banco', 80)->nullable();
            $table->string('cbu', 22)->nullable();
            $table->string('numero_cuenta', 40)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('cobros', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('punto_venta_id')->nullable()->constrained('puntos_venta');
            $table->unsignedInteger('numero');
            $table->foreignId('tercero_id')->constrained('terceros');
            $table->date('fecha');
            $table->string('moneda', 3)->default('ARS');

            // Lo que entró y lo que se aplicó a deuda. La diferencia es
            // anticipo: plata del cliente que todavía no se le facturó.
            $table->bigInteger('recibido')->default(0);
            $table->bigInteger('imputado')->default(0);

            $table->foreignId('asiento_id')->nullable()->constrained('asientos');
            $table->foreignId('registrado_por')->nullable()->constrained('users');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['punto_venta_id', 'numero']);
            $table->index(['tercero_id', 'fecha']);
        });

        Schema::create('cobro_pagos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cobro_id')->constrained('cobros')->cascadeOnDelete();
            $table->foreignId('cuenta_tesoreria_id')->constrained('cuentas_tesoreria');
            $table->string('medio', 24);
            $table->bigInteger('importe');

            // Número de cheque, de operación, de cupón: el dato con el que se
            // lo busca después en el extracto.
            $table->string('referencia', 60)->nullable();
            $table->date('acreditacion')->nullable();
            $table->timestamps();
        });

        Schema::create('cobro_imputaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cobro_id')->constrained('cobros')->cascadeOnDelete();
            $table->foreignId('comprobante_id')->constrained('comprobantes');
            $table->bigInteger('importe');
            $table->timestamps();

            $table->index('comprobante_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cobro_imputaciones');
        Schema::dropIfExists('cobro_pagos');
        Schema::dropIfExists('cobros');
        Schema::dropIfExists('cuentas_tesoreria');
    }
};
