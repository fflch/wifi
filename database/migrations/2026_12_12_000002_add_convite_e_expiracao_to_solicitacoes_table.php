<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitacoes', function (Blueprint $table) {
            // Código de convite usado pelo visitante (aprovação automática)
            $table->foreignId('convite_id')->nullable()->after('user_id')->constrained('convites')->nullOnDelete();
            // Fim do acesso aprovado. Nulo = sem prazo. Passou: app:expira-acessos bloqueia
            $table->dateTime('expira_em')->nullable()->after('convite_id');
            $table->index('expira_em');
        });
    }

    public function down(): void
    {
        Schema::table('solicitacoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('convite_id');
            $table->dropIndex(['expira_em']);
            $table->dropColumn('expira_em');
        });
    }
};
