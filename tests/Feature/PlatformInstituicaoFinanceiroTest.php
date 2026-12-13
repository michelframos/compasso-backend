<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\Support\PlatformSettings;
use Database\Seeders\PlanoAssinaturaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformInstituicaoFinanceiroTest extends TestCase
{
    use RefreshDatabase;

    private const GATEWAY = 'http://gateway.test';

    private const API_KEY = 'cpk_testkey1234567890';

    private const SUB_UUID = 'sub-uuid-platform-fin';

    private function criarSuperAdmin(): User
    {
        return User::factory()->create([
            'email' => 'super-fin@test.com',
            'senha' => Hash::make('password'),
            'role' => 'admin',
            'is_super_admin' => true,
        ]);
    }

    /**
     * @param  array<string, list<string>>|null  $permissoes
     */
    private function logarCom(?array $permissoes): User
    {
        $perfilId = null;
        if ($permissoes !== null) {
            $perfilId = PlatformPerfil::query()->create([
                'nome' => 'Perfil '.uniqid(),
                'permissoes' => $permissoes,
            ])->id;
        }

        $user = User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $perfilId,
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    private function criarInstituicao(): Instituicao
    {
        return Instituicao::query()->create([
            'slug' => 'escola-fin-platform',
            'nome_fantasia' => 'Escola Fin Platform',
            'status' => Instituicao::STATUS_ATIVO,
            'assinatura_status' => Instituicao::ASSINATURA_TRIALING,
            'trial_ends_at' => now()->addDays(10),
            'trial_usa_padrao' => true,
        ]);
    }

    private function habilitarBilling(): void
    {
        app(PlatformSettings::class)->setMany([
            PlatformSettings::BILLING_GATEWAY_URL => self::GATEWAY,
            PlatformSettings::BILLING_GATEWAY_API_KEY => self::API_KEY,
            PlatformSettings::BILLING_ENABLED => '1',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $payments
     */
    private function fakeGateway(array $payments = []): void
    {
        Http::fake([
            self::GATEWAY.'/api/v1/subscriptions/'.self::SUB_UUID.'*' => Http::response(['data' => [
                'id' => self::SUB_UUID,
                'status' => 'active',
                'payments' => $payments,
            ]]),
        ]);
    }

    public function test_financeiro_sem_billing_retorna_assinatura_null_e_pagamentos_vazios(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        Http::fake();

        $instituicao = $this->criarInstituicao();

        $this->getJson("/api/platform/instituicoes/{$instituicao->id}/financeiro")
            ->assertOk()
            ->assertJsonPath('data.assinatura', null)
            ->assertJsonPath('data.pagamentos', []);
    }

    public function test_financeiro_lista_assinatura_e_pagamentos_do_gateway(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        Sanctum::actingAs($this->criarSuperAdmin());
        $this->habilitarBilling();
        $this->fakeGateway([
            ['id' => 'pay-1', 'status' => 'paid', 'amount' => 199.90, 'method' => 'pix', 'due_date' => '2026-11-03', 'processed_at' => '2026-11-03T10:00:00Z'],
            ['id' => 'pay-2', 'status' => 'pending', 'amount' => 199.90, 'method' => 'pix', 'due_date' => '2026-12-03', 'invoice_url' => 'https://asaas.test/i/2'],
        ]);

        $instituicao = $this->criarInstituicao();
        $planoId = (int) PlanoAssinatura::query()->where('slug', 'profissional')->value('id');

        AssinaturaCobranca::query()->create([
            'id_instituicao' => $instituicao->id,
            'id_plano_assinatura' => $planoId,
            'gateway_subscription_uuid' => self::SUB_UUID,
            'method' => 'pix',
            'cycle' => AssinaturaCobranca::CYCLE_MONTHLY,
            'amount' => 199.90,
            'status' => AssinaturaCobranca::STATUS_ACTIVE,
            'customer_email' => 'admin@escola-fin.test',
            'next_due_date' => '2026-12-03',
        ]);

        $this->getJson("/api/platform/instituicoes/{$instituicao->id}/financeiro")
            ->assertOk()
            ->assertJsonPath('data.assinatura.status', AssinaturaCobranca::STATUS_ACTIVE)
            ->assertJsonPath('data.assinatura.method', 'pix')
            ->assertJsonPath('data.assinatura.cycle', AssinaturaCobranca::CYCLE_MONTHLY)
            ->assertJsonPath('data.assinatura.amount', 199.9)
            ->assertJsonPath('data.assinatura.customer_email', 'admin@escola-fin.test')
            ->assertJsonPath('data.assinatura.plano.slug', 'profissional')
            ->assertJsonCount(2, 'data.pagamentos')
            ->assertJsonPath('data.pagamentos.0.id', 'pay-2')
            ->assertJsonPath('data.pagamentos.0.tipo', 'mensalidade')
            ->assertJsonPath('data.pagamentos.0.status', 'pending')
            ->assertJsonPath('data.pagamentos.1.id', 'pay-1')
            ->assertJsonPath('data.pagamentos.1.pago_em', '2026-11-03T10:00:00Z');
    }

    public function test_financeiro_exige_permissao_visualizar_instituicoes(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar']]);
        $instituicao = $this->criarInstituicao();

        $this->getJson("/api/platform/instituicoes/{$instituicao->id}/financeiro")
            ->assertForbidden()
            ->assertJsonPath('code', 'sem_permissao_platform');
    }

    public function test_financeiro_com_apenas_visualizar_instituicoes_permite_acesso(): void
    {
        $this->logarCom(['instituicoes' => ['visualizar']]);
        Http::fake();
        $instituicao = $this->criarInstituicao();

        $this->getJson("/api/platform/instituicoes/{$instituicao->id}/financeiro")
            ->assertOk()
            ->assertJsonPath('data.assinatura', null)
            ->assertJsonPath('data.pagamentos', []);
    }
}
