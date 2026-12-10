<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('numero');
            $table->foreignId('tercero_id')->constrained('terceros');
            $table->date('fecha');
            $table->string('moneda', 3)->default('ARS');

            // Entregado y retenido son dos cosas distintas: lo primero salió
            // del banco, lo segundo se le debe a ARCA. Juntos cancelan deuda.
            $table->bigInteger('entregado')->default(0);
            $table->bigInteger('retenido')->default(0);
            $table->bigInteger('imputado')->default(0);

            $table->foreignId('asiento_id')->nullable()->constrained('asientos');
            $table->foreignId('registrado_por')->nullable()->constrained('users');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique('numero');
            $table->index(['tercero_id', 'fecha']);
        });

        Schema::create('pago_salidas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('cuenta_tesoreria_id')->constrained('cuentas_tesoreria');
            $table->string('medio', 20);
            $table->bigInteger('importe');
            $table->string('referencia')->nullable();
            $table->date('acreditacion')->nullable();
            $table->timestamps();
        });

        Schema::create('pago_imputaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('factura_compra_id')->constrained('facturas_compra');
            $table->bigInteger('importe');
            $table->timestamps();

            $table->index('factura_compra_id');
        });

        Schema::create('pago_retenciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->bigInteger('importe');
            $table->string('certificado', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_retenciones');
        Schema::dropIfExists('pago_imputaciones');
        Schema::dropIfExists('pago_salidas');
        Schema::dropIfExists('pagos');
    }
};
