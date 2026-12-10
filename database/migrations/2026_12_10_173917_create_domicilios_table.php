<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domicilios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tercero_id')->constrained('terceros')->cascadeOnDelete();
            $table->string('tipo', 20);

            $table->string('calle', 200);
            $table->string('numero', 20)->nullable();
            $table->string('piso', 10)->nullable();
            $table->string('departamento', 10)->nullable();
            $table->string('localidad', 120);
            $table->string('provincia', 2);
            $table->string('codigo_postal', 12)->nullable();
            $table->string('pais', 60)->default('Argentina');

            $table->string('observaciones', 300)->nullable();
            $table->timestamps();

            $table->index(['tercero_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domicilios');
    }
};
