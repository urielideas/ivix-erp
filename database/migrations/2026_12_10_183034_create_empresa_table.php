<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();
            $table->string('razon_social', 200);
            $table->string('nombre_fantasia', 200)->nullable();

            $table->string('cuit', 11);
            $table->unsignedSmallInteger('condicion_iva');
            $table->string('condicion_iibb', 24)->nullable();
            $table->string('numero_iibb', 20)->nullable();
            $table->date('inicio_actividades')->nullable();

            $table->string('calle', 200)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('piso', 10)->nullable();
            $table->string('localidad', 120)->nullable();
            $table->string('provincia', 2)->nullable();
            $table->string('codigo_postal', 12)->nullable();

            $table->string('email', 190)->nullable();
            $table->string('telefono', 60)->nullable();
            $table->string('web', 190)->nullable();

            // Contra qué ARCA se factura. Arranca en homologación y pasa a
            // producción recién cuando hay certificado y punto de venta.
            $table->string('entorno_arca', 20)->default('homologacion');

            $table->timestamps();

            $table->unique('cuit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
