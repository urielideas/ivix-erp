<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 24)->unique();
            $table->string('nombre', 160);
            $table->string('tipo', 24);
            $table->foreignId('padre_id')->nullable()->constrained('plan_cuentas')->nullOnDelete();

            // Solo las hojas reciben imputaciones. Las cuentas de agrupación
            // existen para sumar, no para que alguien les cargue un importe.
            $table->boolean('imputable')->default(true);
            $table->boolean('activa')->default(true);

            // Una regularizadora resta del rubro que corrige, asi que su saldo
            // normal esta del lado contrario al de su tipo: la amortizacion
            // acumulada es del activo y sin embargo acumula en el haber.
            $table->boolean('regularizadora')->default(false);

            // Una cuenta en moneda extranjera lleva además el saldo en su
            // moneda de origen, para poder medir la diferencia de cambio.
            $table->string('moneda_origen', 3)->nullable();
            $table->string('notas', 500)->nullable();
            $table->timestamps();

            // El plan se recorre y se lista por código, siempre.
            $table->index(['activa', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_cuentas');
    }
};
