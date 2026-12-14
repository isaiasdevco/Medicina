<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained()->cascadeOnDelete();
            // Un médico con citas no puede eliminarse sin reasignarlas antes.
            $table->foreignId('medico_id')->constrained()->restrictOnDelete();
            $table->dateTime('fecha_hora');
            $table->string('motivo');
            $table->string('estado', 20)->default('programada');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['fecha_hora', 'estado']);
            $table->index(['medico_id', 'fecha_hora']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};
