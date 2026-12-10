<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tercero_id')->constrained('terceros')->cascadeOnDelete();

            $table->string('nombre', 160);
            $table->string('cargo', 120)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('telefono', 60)->nullable();

            // A quién se le manda cada cosa: no siempre es la misma persona la
            // que recibe la factura y la que atiende un service.
            $table->boolean('recibe_comprobantes')->default(false);
            $table->boolean('recibe_posventa')->default(false);
            $table->boolean('es_principal')->default(false);

            $table->timestamps();

            $table->index(['tercero_id', 'es_principal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contactos');
    }
};
