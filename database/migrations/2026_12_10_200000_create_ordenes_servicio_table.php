<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes_servicio', function (Blueprint $table): void {
            $table->id();
            $table->string('numero', 20)->unique();

            $table->foreignId('serie_id')->nullable()->constrained('series');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('tercero_id')->constrained('terceros');
            $table->foreignId('deposito_id')->nullable()->constrained('depositos');

            $table->string('estado', 30);

            // Se decide al recibir y queda congelada: la garantía se vence
            // mientras el equipo está en el taller, y una reparación aceptada
            // como cubierta no puede dejar de estarlo porque el papelerío
            // tardó tres semanas.
            $table->boolean('en_garantia')->default(false);
            $table->date('garantia_al_recibir')->nullable();

            $table->boolean('se_cobra')->default(false);

            $table->date('recibida_el');
            $table->date('entregada_el')->nullable();

            $table->text('falla_declarada');
            $table->text('diagnostico')->nullable();
            $table->text('trabajo_realizado')->nullable();
            $table->text('notas')->nullable();

            $table->foreignId('recibida_por')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['estado', 'recibida_el']);
            $table->index('serie_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordenes_servicio');
    }
};
