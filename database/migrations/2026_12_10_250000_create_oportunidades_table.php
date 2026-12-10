<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oportunidades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tercero_id')->constrained('terceros');

            $table->string('origen', 30);

            // El id que tiene en el sitio. Con el origen forma la llave que
            // evita que un reintento duplique el trabajo del vendedor.
            $table->unsignedBigInteger('id_en_el_sitio');

            $table->string('estado', 20)->default('nueva');
            $table->string('nombre', 160);
            $table->string('email', 190)->nullable();
            $table->string('telefono', 60)->nullable();
            $table->text('mensaje')->nullable();
            $table->string('producto_interes', 190)->nullable();
            $table->string('idioma', 2)->default('es');
            $table->dateTime('recibida_el');

            // El cálculo que el visitante vio en el sitio, tal cual. No se
            // recalcula: el vendedor tiene que abrir con el mismo número.
            $table->string('modelo', 60)->nullable();
            $table->unsignedSmallInteger('equipos')->nullable();
            $table->bigInteger('ahorro_mensual')->nullable();
            $table->bigInteger('ahorro_anual')->nullable();
            $table->string('meses_recupero', 20)->nullable();
            $table->string('horas_liberadas', 20)->nullable();

            $table->foreignId('asignada_a')->nullable()->constrained('users');
            $table->text('notas')->nullable();
            $table->dateTime('cerrada_el')->nullable();
            $table->timestamps();

            $table->unique(['origen', 'id_en_el_sitio']);
            $table->index(['estado', 'recibida_el']);
            $table->index('tercero_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oportunidades');
    }
};
