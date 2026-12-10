<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->string('descripcion', 300)->nullable();

            // Un administrador puede todo sin que se le dé permiso por
            // permiso: así un módulo nuevo no lo deja a medias.
            $table->boolean('es_administrador')->default(false);
            $table->timestamps();
        });

        Schema::create('rol_permisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->string('permiso', 60);
            $table->timestamps();

            $table->unique(['rol_id', 'permiso']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permisos');
        Schema::dropIfExists('roles');
    }
};
