<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asiento_renglones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asiento_id')->constrained('asientos')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->foreignId('plan_cuenta_id')->constrained('plan_cuentas')->restrictOnDelete();

            // Importes en la unidad mínima de la moneda del asiento. Un
            // renglón es del debe o del haber, nunca de los dos.
            $table->bigInteger('debe')->default(0);
            $table->bigInteger('haber')->default(0);

            // Cuando el hecho original fue en otra moneda, se guarda tal cual
            // vino más la cotización usada. Sin esto la diferencia de cambio
            // no se puede reconstruir.
            $table->bigInteger('importe_origen')->nullable();
            $table->string('moneda_origen', 3)->nullable();
            $table->string('cotizacion', 24)->nullable();

            $table->string('detalle', 255)->nullable();
            $table->timestamps();

            $table->unique(['asiento_id', 'orden']);

            // El Mayor y los saldos por cuenta se arman desde acá.
            $table->index(['plan_cuenta_id', 'asiento_id']);
        });

        $this->agregarRestricciones();
    }

    public function down(): void
    {
        Schema::dropIfExists('asiento_renglones');
    }

    /**
     * Deja la regla del renglón también en la base, donde el motor la soporte.
     *
     * El dominio ya la hace cumplir y está probada, pero en producción escribe
     * más de un proceso y una restricción de la base no se puede saltear por
     * un camino que nadie revisó. SQLite solo acepta CHECK dentro del CREATE
     * TABLE, así que en desarrollo la regla queda solo en el dominio.
     */
    private function agregarRestricciones(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE asiento_renglones ADD CONSTRAINT renglon_no_negativo
            CHECK (debe >= 0 AND haber >= 0)');
        DB::statement('ALTER TABLE asiento_renglones ADD CONSTRAINT renglon_de_un_solo_lado
            CHECK (debe = 0 OR haber = 0)');
        DB::statement('ALTER TABLE asiento_renglones ADD CONSTRAINT renglon_con_importe
            CHECK (debe <> 0 OR haber <> 0)');
    }
};
