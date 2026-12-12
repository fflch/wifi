<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Códigos de convite criados por autorizadores (servidores e docentes).
 * O visitante que informa um código válido no portal entra aprovado em nome de quem criou o código.
 * Exclusão lógica (soft delete): a lista de quem entrou pelo código continua no histórico.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('codigo', 32)->unique();
            $table->string('descricao')->nullable();
            // Nulo = validade indeterminada
            $table->dateTime('valido_ate')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convites');
    }
};
