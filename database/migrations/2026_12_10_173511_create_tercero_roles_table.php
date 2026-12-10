<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tercero_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tercero_id')->constrained('terceros')->cascadeOnDelete();
            $table->string('rol', 20);

            // La cuenta del plan donde se acumula su saldo. Puede ser propia
            // del tercero cuando se le abre una cuenta separada.
            $table->foreignId('cuenta_id')->nullable()->constrained('plan_cuentas')->nullOnDelete();

            // En centavos, como toda la plata del sistema.
            $table->unsignedBigInteger('limite_credito')->nullable();
            $table->unsignedSmallInteger('dias_pago')->nullable();

            $table->boolean('activo')->default(true);
            $table->timestamps();

            // Un rol por tercero: el mismo CUIT no puede ser cliente dos veces.
            $table->unique(['tercero_id', 'rol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tercero_roles');
    }
};
