<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Notificações deixam de ser fixas por modulo/tipo: cada linha é uma notificação incluída pela escola
 * a partir de um tipo do catálogo (chave_tipo), e pode haver várias do mesmo tipo.
 */
return new class extends Migration
{
    private const MAPA = [
        ['agendamentos', null, 'aula_lembrete', 'Lembrete de aula'],
        ['contas_a_receber', 'vencimento', 'conta_vencimento', 'Aviso de vencimento'],
        ['contas_a_receber', 'atraso', 'conta_atraso', 'Aviso de atraso'],
    ];

    public function up(): void
    {
        Schema::table('configuracoes_notificacoes', function (Blueprint $table): void {
            $table->string('chave_tipo', 60)->nullable()->after('id_instituicao');
            $table->string('nome')->nullable()->after('chave_tipo');
            $table->json('parametros')->nullable()->after('template_mensagem');
            $table->json('publico')->nullable()->after('parametros');
            $table->string('template_externo_nome')->nullable()->after('publico');
            $table->string('template_idioma', 10)->default('pt_BR')->after('template_externo_nome');
            $table->string('template_status', 20)->default('nao_aplicavel')->after('template_idioma');
            $table->softDeletes();
        });

        foreach (self::MAPA as [$modulo, $tipo, $chave, $nome]) {
            DB::table('configuracoes_notificacoes')
                ->where('modulo', $modulo)
                ->when($tipo === null, fn ($q) => $q->whereNull('tipo'), fn ($q) => $q->where('tipo', $tipo))
                ->update(['chave_tipo' => $chave, 'nome' => $nome]);
        }

        DB::table('configuracoes_notificacoes')->whereNull('chave_tipo')->delete();

        Schema::table('configuracoes_notificacoes', function (Blueprint $table): void {
            $table->dropColumn(['modulo', 'tipo']);
        });

        Schema::table('configuracoes_notificacoes', function (Blueprint $table): void {
            $table->string('chave_tipo', 60)->nullable(false)->change();
            $table->string('nome')->nullable(false)->change();
            $table->index(['id_instituicao', 'chave_tipo']);
        });
    }

    public function down(): void
    {
        Schema::table('configuracoes_notificacoes', function (Blueprint $table): void {
            $table->enum('modulo', ['agendamentos', 'contas_a_receber'])->nullable()->after('id_instituicao');
            $table->enum('tipo', ['vencimento', 'atraso'])->nullable()->after('modulo');
        });

        foreach (self::MAPA as [$modulo, $tipo, $chave]) {
            DB::table('configuracoes_notificacoes')
                ->where('chave_tipo', $chave)
                ->update(['modulo' => $modulo, 'tipo' => $tipo]);
        }

        DB::table('configuracoes_notificacoes')->whereNull('modulo')->delete();

        Schema::table('configuracoes_notificacoes', function (Blueprint $table): void {
            $table->dropIndex(['id_instituicao', 'chave_tipo']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'chave_tipo', 'nome', 'parametros', 'publico',
                'template_externo_nome', 'template_idioma', 'template_status',
            ]);
        });
    }
};
