<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lista fixa: a migração não pode depender do catálogo, que muda com o tempo. */
    private const NUCLEO = [
        'conta_vencimento',
        'conta_atraso',
        'pagamento_confirmado',
        'fim_matricula',
        'aula_lembrete',
        'aula_alterada',
        'boas_vindas_matricula',
        'reposicao_decidida',
        'justificativa_decidida',
        'aviso_turma',
    ];

    private const DEMAIS = [
        'faltas_consecutivas',
        'material_publicado',
        'avaliacao_registrada',
        'certificado_emitido',
        'progressao_decidida',
        'lead_boas_vindas',
        'lead_retorno',
        'aniversario',
        'ensaio_agendado',
        'ensaio_lembrete',
        'apresentacao_lembrete',
        'ingresso_comprado',
        'devolucao_instrumento',
        'alerta_inadimplencia_gestor',
        'novo_lead_gestor',
        'solicitacao_pendente_gestor',
        'solicitacao_aula_decidida',
        'resumo_dia_professor',
        'fechamento_professor',
    ];

    public function up(): void
    {
        Schema::table('planos_assinatura', function (Blueprint $table): void {
            $table->json('notificacoes')->nullable()->after('modulos');
            $table->unsignedInteger('cota_whatsapp_diaria')->nullable()->after('notificacoes');
        });

        DB::table('planos_assinatura')->orderBy('id')->each(function (object $plano): void {
            $notificacoes = $plano->slug === 'enterprise'
                ? [...self::NUCLEO, ...self::DEMAIS]
                : self::NUCLEO;

            DB::table('planos_assinatura')
                ->where('id', $plano->id)
                ->update(['notificacoes' => json_encode($notificacoes)]);
        });
    }

    public function down(): void
    {
        Schema::table('planos_assinatura', function (Blueprint $table): void {
            $table->dropColumn(['notificacoes', 'cota_whatsapp_diaria']);
        });
    }
};
