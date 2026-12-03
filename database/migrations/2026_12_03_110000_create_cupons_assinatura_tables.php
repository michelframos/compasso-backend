<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cupons_assinatura', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 64)->unique();
            $table->string('tipo', 20); // percentual | valor
            $table->decimal('valor', 10, 2);
            $table->date('inicia_em');
            $table->date('expira_em');
            $table->unsignedInteger('max_usos')->nullable();
            $table->unsignedInteger('duracao_meses')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ativo', 'deleted_at']);
        });

        Schema::create('cupons_assinatura_usos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_cupom')->constrained('cupons_assinatura')->cascadeOnDelete();
            $table->foreignId('id_instituicao')->constrained('instituicoes')->cascadeOnDelete();
            $table->foreignId('id_assinatura_cobranca')->nullable()->constrained('assinaturas_cobranca')->nullOnDelete();
            $table->foreignId('id_solicitacao')->nullable()->constrained('solicitacoes_assinatura')->nullOnDelete();
            $table->decimal('valor_desconto', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['id_cupom', 'id_instituicao']);
        });

        Schema::table('assinaturas_cobranca', function (Blueprint $table): void {
            $table->foreignId('id_cupom')->nullable()->after('id_plano_assinatura')
                ->constrained('cupons_assinatura')->nullOnDelete();
            $table->decimal('valor_original', 10, 2)->nullable()->after('amount');
            $table->decimal('valor_desconto', 10, 2)->nullable()->after('valor_original');
            $table->date('desconto_ate')->nullable()->after('valor_desconto');

            $table->index('desconto_ate');
        });

        Schema::table('solicitacoes_assinatura', function (Blueprint $table): void {
            $table->foreignId('id_cupom')->nullable()->after('id_plano_assinatura')
                ->constrained('cupons_assinatura')->nullOnDelete();
        });

        $this->herdarPermissoesDePlanos();
    }

    public function down(): void
    {
        Schema::table('solicitacoes_assinatura', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('id_cupom');
        });

        Schema::table('assinaturas_cobranca', function (Blueprint $table): void {
            $table->dropIndex(['desconto_ate']);
            $table->dropConstrainedForeignId('id_cupom');
            $table->dropColumn(['valor_original', 'valor_desconto', 'desconto_ate']);
        });

        Schema::dropIfExists('cupons_assinatura_usos');
        Schema::dropIfExists('cupons_assinatura');
    }

    /**
     * Perfis do painel que já gerenciam "planos" passam a gerenciar também "cupons".
     */
    private function herdarPermissoesDePlanos(): void
    {
        if (! Schema::hasTable('platform_perfis')) {
            return;
        }

        DB::table('platform_perfis')->get()->each(function (object $perfil): void {
            $permissoes = json_decode((string) $perfil->permissoes, true);

            if (! is_array($permissoes) || ! isset($permissoes['planos']) || isset($permissoes['cupons'])) {
                return;
            }

            $permissoes['cupons'] = $permissoes['planos'];

            DB::table('platform_perfis')
                ->where('id', $perfil->id)
                ->update(['permissoes' => json_encode($permissoes)]);
        });
    }
};
