<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ejercicios', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('numero')->unique();
            $table->date('desde');
            $table->date('hasta');
            $table->string('estado', 16)->default('abierto');

            // La numeración de asientos es correlativa dentro del ejercicio y
            // vive acá para poder reservarla con un lock de fila.
            $table->unsignedInteger('ultimo_asiento')->default(0);

            $table->timestamp('cerrado_at')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['desde', 'hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ejercicios');
    }
};
