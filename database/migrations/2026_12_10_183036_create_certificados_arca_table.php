<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificados_arca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('entorno', 20);

            // El certificado y la clave van cifrados por el modelo. Quien lea
            // la base no tiene que poder firmar a nombre de la empresa.
            $table->text('certificado');
            $table->text('clave_privada');

            $table->string('nombre_comun', 120)->nullable();
            $table->string('huella', 64)->nullable();
            $table->timestamp('desde')->nullable();
            $table->timestamp('hasta')->nullable();

            // Uno solo activo por entorno: con dos no se sabría con cuál firma.
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['empresa_id', 'entorno', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificados_arca');
    }
};
