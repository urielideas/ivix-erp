<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('rol_id')->nullable()->after('email')
                ->constrained('roles')->nullOnDelete();

            // Un usuario dado de baja conserva su rol pero no entra: si se le
            // quitara, se perdería el registro de qué podía hacer cuando pasó
            // lo que haya que auditar.
            $table->boolean('activo')->default(true)->after('rol_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rol_id');
            $table->dropColumn('activo');
        });
    }
};
