<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Jobs\EncerrarDescontoCupomJob;
use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\CupomAssinatura;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\InstituicaoUsuario;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\Models\SolicitacaoAssinatura;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\Support\PlatformSettings;
use App\Modules\Core\UseCases\Assinatura\RestaurarPrecoAssinaturaCupomUseCase;
use Database\Seeders\PlanoAssinaturaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CupomAssinaturaTest extends TestCase
{
    use RefreshDatabase;

    private const GATEWAY = 'http://gateway.test';

    private const API_KEY = 'cpk_testkey1234567890';

    private const SUB_UUID = 'sub-uuid-0001';

    private const NOVA_SUB_UUID = 'sub-uuid-0002';

    // ---------------------------------------------------------------- helpers

    /**
     * @return array<string, mixed>
     */
    private function payloadCupom(array $overrides = []): array
    {
        return array_merge([
            'codigo' => 'bemvindo10',
            'tipo' => 'percentual',
            'valor' => 10,
            'inicia_em' => now()->subDay()->toDateString(),
            'expira_em' => now()->addMonth()->toDateString(),
            'max_usos' => null,
            'duracao_meses' => null,
            'ativo' => true,
        ], $overrides);
    }

    private function criarCupom(array $overrides = []): CupomAssinatura
    {
        return CupomAssinatura::query()->create(array_merge(
            $this->payloadCupom(['codigo' => 'BEMVINDO10']),
            $overrides,
        ));
    }

    private function logarSuperAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'is_super_admin' => true]);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @return array{instituicao: Instituicao, user: User, token: string}
     */
    private function criarInstituicaoComAdmin(string $slug = 'escola-cupom'): array
    {
        $instituicao = Instituicao::query()->create([
            'slug' => $slug,
            'nome_fantasia' => 'Escola '.$slug,
            'status' => Instituicao::STATUS_ATIVO,
            'assinatura_status' => Instituicao::ASSINATURA_TRIALING,
            'trial_ends_at' => now()->addDays(10),
            'trial_usa_padrao' => true,
            'razao_social' => 'Escola '.$slug.' LTDA',
            'cnpj' => $slug === 'escola-cupom' ? '11222333000181' : str_pad((string) crc32($slug), 14, '0', STR_PAD_LEFT),
            'email_contato' => 'financeiro@'.$slug.'.test',
            'whatsapp' => '11999998888',
            'rua' => 'Rua das Flores',
            'numero' => '100',
            'bairro' => 'Centro',
            'cep' => '01001-000',
        ]);

        $user = User::factory()->create([
            'email' => 'admin@'.$slug.'.test',
            'senha' => Hash::make('password'),
            'role' => 'admin',
        ]);

        InstituicaoUsuario::query()->create([
            'id_instituicao' => $instituicao->id,
            'id_usuario' => $user->id,
            'role' => 'admin',
            'status' => InstituicaoUsuario::STATUS_ATIVO,
        ]);

        $token = $user->createToken('test');
        $token->accessToken->update(['id_instituicao' => $instituicao->id]);

        return ['instituicao' => $instituicao, 'user' => $user, 'token' => $token->plainTextToken];
    }

    private function habilitarBilling(): void
    {
        app(PlatformSettings::class)->setMany([
            PlatformSettings::BILLING_GATEWAY_URL => self::GATEWAY,
            PlatformSettings::BILLING_GATEWAY_API_KEY => self::API_KEY,
            PlatformSettings::BILLING_ENABLED => '1',
        ]);
    }

    private function fakeGateway(): void
    {
        Http::fake([
            self::GATEWAY.'/api/v1/subscriptions' => Http::response(['success' => true, 'data' => ['id' => self::SUB_UUID, 'status' => 'pending']], 202),
        ]);
    }

    private function planoId(string $slug = 'profissional'): int
    {
        return (int) PlanoAssinatura::query()->where('slug', $slug)->value('id');
    }

    /**
     * @param  array{instituicao: Instituicao, token: string}  $ctx
     */
    private function postEscola(array $ctx, string $uri, array $payload)
    {
        // O guard guarda o usuário da requisição anterior; testes com mais de uma escola precisam limpá-lo.
        $this->app['auth']->forgetGuards();

        return $this->withToken($ctx['token'])
            ->withHeaders(['X-Tenant-Slug' => $ctx['instituicao']->slug])
            ->postJson($uri, $payload);
    }

    // ------------------------------------------------------------ CRUD platform

    public function test_super_admin_cria_lista_atualiza_e_exclui_cupom(): void
    {
        $this->logarSuperAdmin();

        $id = $this->postJson('/api/platform/cupons', $this->payloadCupom())
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'BEMVINDO10')
            ->assertJsonPath('data.tipo', 'percentual')
            ->assertJsonPath('data.situacao', 'vigente')
            ->assertJsonPath('data.usos_count', 0)
            ->json('data.id');

        $this->getJson('/api/platform/cupons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'BEMVINDO10');

        $this->putJson("/api/platform/cupons/{$id}", $this->payloadCupom([
            'codigo' => 'BEMVINDO10',
            'tipo' => 'valor',
            'valor' => 25.5,
            'max_usos' => 10,
            'duracao_meses' => 3,
            'ativo' => false,
        ]))
            ->assertOk()
            ->assertJsonPath('data.tipo', 'valor')
            ->assertJsonPath('data.valor', 25.5)
            ->assertJsonPath('data.max_usos', 10)
            ->assertJsonPath('data.duracao_meses', 3)
            ->assertJsonPath('data.situacao', 'inativo');

        $this->getJson("/api/platform/cupons/{$id}")->assertOk()->assertJsonPath('data.ativo', false);

        $this->deleteJson("/api/platform/cupons/{$id}")->assertNoContent();
        $this->assertSoftDeleted('cupons_assinatura', ['id' => $id]);
    }

    public function test_validacao_do_cadastro_de_cupom(): void
    {
        $this->logarSuperAdmin();

        $this->postJson('/api/platform/cupons', $this->payloadCupom(['valor' => 150]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('valor');

        $this->postJson('/api/platform/cupons', $this->payloadCupom(['valor' => 150, 'tipo' => 'valor']))
            ->assertCreated();

        $this->postJson('/api/platform/cupons', $this->payloadCupom([
            'codigo' => 'OUTRO',
            'inicia_em' => '2026-12-10',
            'expira_em' => '2026-12-01',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expira_em');

        $this->postJson('/api/platform/cupons', $this->payloadCupom(['codigo' => 'COM ESPACO']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');

        // Mesmo código com caixa diferente conta como duplicado.
        $this->postJson('/api/platform/cupons', $this->payloadCupom(['codigo' => 'bemvindo10']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo');

        $this->postJson('/api/platform/cupons', $this->payloadCupom(['codigo' => 'ZERO', 'valor' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('valor');
    }

    public function test_max_usos_nao_pode_ficar_abaixo_dos_usos_existentes(): void
    {
        $this->logarSuperAdmin();
        $this->seed(PlanoAssinaturaSeeder::class);
        $cupom = $this->criarCupom(['max_usos' => 5]);
        $ctx = $this->criarInstituicaoComAdmin();
        $cupom->usos()->create(['id_instituicao' => $ctx['instituicao']->id, 'valor_desconto' => 10]);
        $outra = $this->criarInstituicaoComAdmin('escola-dois');
        $cupom->usos()->create(['id_instituicao' => $outra['instituicao']->id, 'valor_desconto' => 10]);

        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_super_admin' => true]));

        $this->putJson("/api/platform/cupons/{$cupom->id}", $this->payloadCupom(['codigo' => 'BEMVINDO10', 'max_usos' => 1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_usos');
    }

    public function test_usuario_comum_nao_acessa_cupons_da_plataforma(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_super_admin' => false]));

        $this->getJson('/api/platform/cupons')->assertForbidden();
    }

    public function test_perfil_com_apenas_visualizar_nao_cria_cupom(): void
    {
        $perfil = PlatformPerfil::query()->create([
            'nome' => 'Leitura',
            'permissoes' => ['cupons' => ['visualizar']],
        ]);
        Sanctum::actingAs(User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $perfil->id,
        ]));

        $this->getJson('/api/platform/cupons')->assertOk();
        $this->postJson('/api/platform/cupons', $this->payloadCupom())->assertForbidden();
    }

    // ----------------------------------------------------------- validação/preview

    public function test_validar_cupom_percentual_retorna_previa_do_desconto(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->criarCupom(['duracao_meses' => 3]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
            'codigo' => ' bemvindo10 ',
            'id_plano_assinatura' => $this->planoId(),
        ])
            ->assertOk()
            ->assertJsonPath('data.codigo', 'BEMVINDO10')
            ->assertJsonPath('data.preco_original', 199.9)
            ->assertJsonPath('data.desconto', 19.99)
            ->assertJsonPath('data.preco_final', 179.91)
            ->assertJsonPath('data.duracao_meses', 3);

        $this->assertDatabaseCount('cupons_assinatura_usos', 0);
    }

    public function test_validar_cupom_de_valor_fixo(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->criarCupom(['tipo' => 'valor', 'valor' => 50]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
            'codigo' => 'BEMVINDO10',
            'id_plano_assinatura' => $this->planoId(),
        ])
            ->assertOk()
            ->assertJsonPath('data.desconto', 50)
            ->assertJsonPath('data.preco_final', 149.9);
    }

    public function test_validar_recusa_cupons_fora_das_regras(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $ctx = $this->criarInstituicaoComAdmin();

        $casos = [
            'DESCONHECIDO' => null,
            'INATIVO' => ['ativo' => false],
            'FUTURO' => ['inicia_em' => now()->addDays(2)->toDateString(), 'expira_em' => now()->addDays(9)->toDateString()],
            'VENCIDO' => ['inicia_em' => now()->subDays(9)->toDateString(), 'expira_em' => now()->subDay()->toDateString()],
            'ABAIXOMINIMO' => ['tipo' => 'valor', 'valor' => 196],
        ];

        foreach ($casos as $codigo => $dados) {
            if ($dados !== null) {
                $this->criarCupom(['codigo' => $codigo] + $dados);
            }

            $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
                'codigo' => $codigo,
                'id_plano_assinatura' => $this->planoId(),
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');
        }
    }

    public function test_cupom_nao_vale_para_escola_que_ja_possui_ou_possuiu_assinatura_paga(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom();
        $payload = ['id_plano_assinatura' => $this->planoId(), 'method' => 'pix', 'cupom' => 'BEMVINDO10'];

        $cenarios = [
            'ativa' => ['assinatura_status' => Instituicao::ASSINATURA_ACTIVE, 'id_plano_assinatura' => $this->planoId('basico')],
            'em atraso' => ['assinatura_status' => Instituicao::ASSINATURA_PAST_DUE, 'id_plano_assinatura' => $this->planoId('basico')],
            'cancelada' => ['assinatura_status' => Instituicao::ASSINATURA_CANCELED],
            'ja iniciada' => ['assinatura_inicia_em' => now()->subMonth()->toDateString()],
        ];

        foreach ($cenarios as $nome => $dados) {
            $ctx = $this->criarInstituicaoComAdmin('escola-'.str_replace(' ', '-', $nome));
            $ctx['instituicao']->forceFill($dados)->save();

            $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
                'codigo' => 'BEMVINDO10',
                'id_plano_assinatura' => $this->planoId(),
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');

            $this->postEscola($ctx, '/api/assinatura/checkout', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');

            $this->postEscola($ctx, '/api/assinatura/solicitar', [
                'id_plano_assinatura' => $this->planoId(),
                'cupom' => 'BEMVINDO10',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');
        }

        $this->assertDatabaseCount('cupons_assinatura_usos', 0);
        $this->assertDatabaseCount('assinaturas_cobranca', 0);
        $this->assertDatabaseCount('solicitacoes_assinatura', 0);
    }

    public function test_cupom_nao_vale_para_escola_com_assinatura_online_vigente_ou_solicitacao_aprovada(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->criarCupom();

        $online = $this->criarInstituicaoComAdmin('escola-online');
        AssinaturaCobranca::query()->create([
            'id_instituicao' => $online['instituicao']->id,
            'id_plano_assinatura' => $this->planoId('basico'),
            'method' => 'pix',
            'cycle' => AssinaturaCobranca::CYCLE_MONTHLY,
            'amount' => 99.9,
            'status' => AssinaturaCobranca::STATUS_ACTIVE,
        ]);

        $manual = $this->criarInstituicaoComAdmin('escola-manual');
        SolicitacaoAssinatura::query()->create([
            'id_instituicao' => $manual['instituicao']->id,
            'id_plano_assinatura' => $this->planoId('basico'),
            'id_usuario' => $manual['user']->id,
            'status' => SolicitacaoAssinatura::STATUS_APROVADA,
        ]);

        foreach ([$online, $manual] as $ctx) {
            $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
                'codigo' => 'BEMVINDO10',
                'id_plano_assinatura' => $this->planoId(),
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');
        }
    }

    public function test_escola_com_checkout_que_falhou_ainda_pode_usar_cupom(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->criarCupom();
        $ctx = $this->criarInstituicaoComAdmin();

        AssinaturaCobranca::query()->create([
            'id_instituicao' => $ctx['instituicao']->id,
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cycle' => AssinaturaCobranca::CYCLE_MONTHLY,
            'amount' => 199.9,
            'status' => AssinaturaCobranca::STATUS_FAILED,
        ]);

        $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
            'codigo' => 'BEMVINDO10',
            'id_plano_assinatura' => $this->planoId(),
        ])->assertOk();
    }

    public function test_cupom_vale_no_ultimo_dia_de_vigencia(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->criarCupom(['inicia_em' => now()->toDateString(), 'expira_em' => now()->toDateString()]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
            'codigo' => 'BEMVINDO10',
            'id_plano_assinatura' => $this->planoId(),
        ])->assertOk();
    }

    public function test_cupom_esgotado_e_escola_que_ja_usou_sao_recusados(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $cupom = $this->criarCupom(['max_usos' => 1]);
        $primeira = $this->criarInstituicaoComAdmin('escola-um');
        $segunda = $this->criarInstituicaoComAdmin('escola-dois');

        $cupom->usos()->create(['id_instituicao' => $primeira['instituicao']->id, 'valor_desconto' => 19.99]);

        foreach ([$primeira, $segunda] as $ctx) {
            $this->postEscola($ctx, '/api/assinatura/cupom/validar', [
                'codigo' => 'BEMVINDO10',
                'id_plano_assinatura' => $this->planoId(),
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cupom');
        }

        $cupom->update(['max_usos' => 2]);

        $this->postEscola($primeira, '/api/assinatura/cupom/validar', [
            'codigo' => 'BEMVINDO10',
            'id_plano_assinatura' => $this->planoId(),
        ])->assertUnprocessable();

        $this->postEscola($segunda, '/api/assinatura/cupom/validar', [
            'codigo' => 'BEMVINDO10',
            'id_plano_assinatura' => $this->planoId(),
        ])->assertOk();
    }

    // ------------------------------------------------------------------ checkout

    public function test_checkout_com_cupom_envia_valor_com_desconto_e_registra_uso(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $cupom = $this->criarCupom(['duracao_meses' => 3]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cupom' => 'bemvindo10',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 179.91)
            ->assertJsonPath('data.valor_original', 199.9)
            ->assertJsonPath('data.valor_desconto', 19.99)
            ->assertJsonPath('data.cupom.codigo', 'BEMVINDO10')
            ->assertJsonPath(
                'data.desconto_ate',
                now()->addMonthsNoOverflow(3)->toDateString(),
            );

        Http::assertSent(fn (Request $request): bool => $request->url() === self::GATEWAY.'/api/v1/subscriptions'
            && (float) $request['amount'] === 179.91);

        $this->assertDatabaseHas('cupons_assinatura_usos', [
            'id_cupom' => $cupom->id,
            'id_instituicao' => $ctx['instituicao']->id,
            'valor_desconto' => 19.99,
        ]);
    }

    public function test_checkout_com_cupom_anual_aplica_desconto_sobre_preco_anual(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom(['tipo' => 'percentual', 'valor' => 10]);
        $ctx = $this->criarInstituicaoComAdmin();

        PlanoAssinatura::query()->whereKey($this->planoId())->update(['preco_anual' => 1999]);

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cycle' => AssinaturaCobranca::CYCLE_YEARLY,
            'cupom' => 'BEMVINDO10',
        ])
            ->assertCreated()
            ->assertJsonPath('data.cycle', AssinaturaCobranca::CYCLE_YEARLY)
            ->assertJsonPath('data.amount', 1799.1)
            ->assertJsonPath('data.valor_original', 1999)
            ->assertJsonPath('data.valor_desconto', 199.9);
    }

    public function test_checkout_com_cupom_sem_duracao_nao_agenda_fim_do_desconto(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom();
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cupom' => 'BEMVINDO10',
        ])
            ->assertCreated()
            ->assertJsonPath('data.desconto_ate', null);
    }

    public function test_checkout_sem_cupom_mantem_preco_cheio(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom();
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 199.9)
            ->assertJsonPath('data.valor_original', null)
            ->assertJsonPath('data.cupom', null);

        $this->assertDatabaseCount('cupons_assinatura_usos', 0);
    }

    public function test_checkout_com_cupom_invalido_nao_cria_assinatura(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom(['ativo' => false]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cupom' => 'BEMVINDO10',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cupom');

        $this->assertDatabaseCount('assinaturas_cobranca', 0);
        Http::assertNothingSent();
    }

    public function test_falha_no_gateway_nao_consome_o_cupom(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        Http::fake([
            self::GATEWAY.'/api/v1/subscriptions' => Http::response(['success' => false, 'message' => 'erro'], 500),
        ]);
        $this->criarCupom(['max_usos' => 1]);
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/checkout', [
            'id_plano_assinatura' => $this->planoId(),
            'method' => 'pix',
            'cupom' => 'BEMVINDO10',
        ])->assertStatus(502);

        $this->assertDatabaseCount('assinaturas_cobranca', 0);
        $this->assertDatabaseCount('cupons_assinatura_usos', 0);
    }

    public function test_cupom_com_max_usos_nao_atende_segunda_escola(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $this->fakeGateway();
        $this->criarCupom(['max_usos' => 1]);
        $primeira = $this->criarInstituicaoComAdmin('escola-um');
        $segunda = $this->criarInstituicaoComAdmin('escola-dois');

        $payload = ['id_plano_assinatura' => $this->planoId(), 'method' => 'pix', 'cupom' => 'BEMVINDO10'];

        $this->postEscola($primeira, '/api/assinatura/checkout', $payload)->assertCreated();
        $this->postEscola($segunda, '/api/assinatura/checkout', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cupom');

        $this->assertDatabaseCount('cupons_assinatura_usos', 1);
    }

    // -------------------------------------------------------- solicitação manual

    public function test_solicitacao_manual_com_cupom_grava_uso_e_rejeicao_libera(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $cupom = $this->criarCupom();
        $ctx = $this->criarInstituicaoComAdmin();

        $this->postEscola($ctx, '/api/assinatura/solicitar', [
            'id_plano_assinatura' => $this->planoId(),
            'cupom' => 'bemvindo10',
        ])
            ->assertCreated()
            ->assertJsonPath('data.cupom.codigo', 'BEMVINDO10')
            ->assertJsonPath('data.cupom.desconto', 19.99);

        $solicitacao = SolicitacaoAssinatura::query()->firstOrFail();
        $this->assertSame($cupom->id, $solicitacao->id_cupom);
        $this->assertDatabaseCount('cupons_assinatura_usos', 1);

        $admin = $this->logarSuperAdmin();

        $this->getJson('/api/platform/solicitacoes')
            ->assertOk()
            ->assertJsonPath('data.0.cupom.codigo', 'BEMVINDO10')
            ->assertJsonPath('data.0.cupom.desconto', 19.99);

        $this->postJson("/api/platform/solicitacoes/{$solicitacao->id}/rejeitar", ['observacao' => 'não'])
            ->assertOk();

        $this->assertDatabaseCount('cupons_assinatura_usos', 0);
        $this->assertNotNull($admin);
    }

    // ----------------------------------------------------- fim do desconto (job)

    /**
     * @return array{ctx: array<string, mixed>, assinatura: AssinaturaCobranca}
     */
    private function criarAssinaturaComDesconto(string $descontoAte): array
    {
        $ctx = $this->criarInstituicaoComAdmin();
        $cupom = $this->criarCupom(['duracao_meses' => 3]);

        $assinatura = AssinaturaCobranca::query()->create([
            'id_instituicao' => $ctx['instituicao']->id,
            'id_plano_assinatura' => $this->planoId(),
            'id_cupom' => $cupom->id,
            'gateway_subscription_uuid' => self::SUB_UUID,
            'method' => 'pix',
            'cycle' => AssinaturaCobranca::CYCLE_MONTHLY,
            'amount' => 179.91,
            'valor_original' => 199.9,
            'valor_desconto' => 19.99,
            'desconto_ate' => $descontoAte,
            'status' => AssinaturaCobranca::STATUS_ACTIVE,
            'next_due_date' => now()->addDays(25)->toDateString(),
            'customer_email' => 'financeiro@escola-cupom.test',
        ]);

        return ['ctx' => $ctx, 'assinatura' => $assinatura];
    }

    /**
     * @param  list<array<string, mixed>>  $payments
     */
    private function fakeGatewayRestauracao(array $payments): void
    {
        Http::fake([
            self::GATEWAY.'/api/v1/subscriptions' => Http::response(['success' => true, 'data' => ['id' => self::NOVA_SUB_UUID, 'status' => 'pending']], 202),
            self::GATEWAY.'/api/v1/subscriptions/'.self::SUB_UUID.'/cancel' => Http::response(['success' => true, 'data' => ['id' => self::SUB_UUID, 'status' => 'canceled']], 202),
            self::GATEWAY.'/api/v1/subscriptions/'.self::SUB_UUID.'*' => Http::response(['data' => [
                'id' => self::SUB_UUID,
                'status' => 'active',
                'payments' => $payments,
            ]]),
        ]);
    }

    private function rodarJobFimDesconto(): void
    {
        (new EncerrarDescontoCupomJob)->handle(
            app(BillingGatewayClient::class),
            app(RestaurarPrecoAssinaturaCupomUseCase::class),
        );
    }

    public function test_job_recria_assinatura_com_preco_cheio_apos_ultima_cobranca_com_desconto(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        $descontoAte = now()->addDays(20)->toDateString();
        ['assinatura' => $antiga] = $this->criarAssinaturaComDesconto($descontoAte);
        $this->fakeGatewayRestauracao([
            ['id' => 'p1', 'status' => 'paid', 'due_date' => now()->subDays(10)->toDateString()],
        ]);

        $this->rodarJobFimDesconto();

        $this->assertSame(AssinaturaCobranca::STATUS_CANCELED, $antiga->fresh()->status);

        $nova = AssinaturaCobranca::query()->where('gateway_subscription_uuid', self::NOVA_SUB_UUID)->firstOrFail();
        $this->assertSame(AssinaturaCobranca::STATUS_ACTIVE, $nova->status);
        $this->assertSame('199.90', $nova->amount);
        $this->assertNull($nova->id_cupom);
        $this->assertNull($nova->desconto_ate);
        $this->assertSame($descontoAte, $nova->next_due_date->toDateString());

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::GATEWAY.'/api/v1/subscriptions'
            && (float) $request['amount'] === 199.9
            && $request['next_due_date'] === $descontoAte);

        // Segunda execução não faz nada: o desconto já foi encerrado.
        Http::fake();
        $this->rodarJobFimDesconto();
        Http::assertNothingSent();
    }

    public function test_job_nao_age_antes_da_ultima_cobranca_com_desconto(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        ['assinatura' => $assinatura] = $this->criarAssinaturaComDesconto(now()->addMonths(2)->toDateString());
        $this->fakeGatewayRestauracao([]);

        $this->rodarJobFimDesconto();

        $this->assertSame(AssinaturaCobranca::STATUS_ACTIVE, $assinatura->fresh()->status);
        $this->assertSame(1, AssinaturaCobranca::query()->count());
        Http::assertNothingSent();
    }

    public function test_job_aguarda_cobranca_com_desconto_ainda_em_aberto(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        ['assinatura' => $assinatura] = $this->criarAssinaturaComDesconto(now()->addDays(20)->toDateString());
        $this->fakeGatewayRestauracao([
            ['id' => 'p1', 'status' => 'overdue', 'due_date' => now()->subDays(10)->toDateString()],
        ]);

        $this->rodarJobFimDesconto();

        $this->assertSame(AssinaturaCobranca::STATUS_ACTIVE, $assinatura->fresh()->status);
        $this->assertSame(1, AssinaturaCobranca::query()->count());
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_falha_ao_cancelar_a_antiga_desfaz_a_nova_assinatura(): void
    {
        $this->seed(PlanoAssinaturaSeeder::class);
        $this->habilitarBilling();
        ['assinatura' => $assinatura] = $this->criarAssinaturaComDesconto(now()->addDays(20)->toDateString());
        Http::fake([
            self::GATEWAY.'/api/v1/subscriptions' => Http::response(['success' => true, 'data' => ['id' => self::NOVA_SUB_UUID, 'status' => 'pending']], 202),
            self::GATEWAY.'/api/v1/subscriptions/'.self::SUB_UUID.'/cancel' => Http::response(['success' => false], 500),
            self::GATEWAY.'/api/v1/subscriptions/'.self::NOVA_SUB_UUID.'/cancel' => Http::response(['success' => true, 'data' => ['id' => self::NOVA_SUB_UUID, 'status' => 'canceled']], 202),
            self::GATEWAY.'/api/v1/subscriptions/'.self::SUB_UUID.'*' => Http::response(['data' => [
                'id' => self::SUB_UUID,
                'status' => 'active',
                'payments' => [['id' => 'p1', 'status' => 'paid', 'due_date' => now()->subDays(10)->toDateString()]],
            ]]),
        ]);

        $this->rodarJobFimDesconto();

        $this->assertSame(AssinaturaCobranca::STATUS_ACTIVE, $assinatura->fresh()->status);
        $this->assertSame(1, AssinaturaCobranca::query()->count());
        Http::assertSent(fn (Request $request): bool => $request->url() === self::GATEWAY.'/api/v1/subscriptions/'.self::NOVA_SUB_UUID.'/cancel');
    }
}
