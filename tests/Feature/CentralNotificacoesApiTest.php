<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Notificacoes\Jobs\ProcessarNotificacoesAgendadas;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Models\NotificacaoDisparada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithInstituicao;
use Tests\TestCase;

class CentralNotificacoesApiTest extends TestCase
{
    use InteractsWithInstituicao;
    use RefreshDatabase;

    private Instituicao $instituicao;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instituicao = $this->instituicaoDefault();
        $this->admin = $this->criarUsuarioNaInstituicao($this->instituicao, 'admin');
    }

    private function api(?User $usuario = null, ?Instituicao $instituicao = null): static
    {
        return $this->comoUsuario($usuario ?? $this->admin, $instituicao ?? $this->instituicao);
    }

    private function payloadVencimento(array $dados = []): array
    {
        return $dados + [
            'chave_tipo' => 'conta_vencimento',
            'nome' => 'Vencimento em 3 dias',
            'publico' => ['responsaveis'],
            'dias_antecedencia' => 3,
            'intervalo_repeticao' => 1,
            'max_repeticoes' => 2,
            'horario_envio' => '09:30',
            'template_mensagem' => 'Olá {nome}, a parcela de {valor} vence em {vencimento}.',
        ];
    }

    public function test_catalogo_lista_tipos_com_metadados(): void
    {
        $catalogo = collect($this->api()->getJson('/api/notificacoes/catalogo')->assertOk()->json())->keyBy('chave');

        $this->assertTrue($catalogo->has('conta_vencimento'));
        $this->assertTrue($catalogo->has('aniversario'));
        $this->assertSame('agendado', $catalogo['conta_vencimento']['gatilho']);
        $this->assertSame('financeiro', $catalogo['conta_vencimento']['categoria']);
        $this->assertNotEmpty($catalogo['conta_vencimento']['variaveis']);
        $this->assertNotEmpty($catalogo['conta_vencimento']['exemplo']);
        $this->assertSame('evento', $catalogo['pagamento_confirmado']['gatilho']);
    }

    /** @return array{0: Instituicao, 1: User} */
    private function escolaComPlano(array $plano): array
    {
        $plano = PlanoAssinatura::query()->create($plano + [
            'slug' => 'plano-notif',
            'nome' => 'Plano Notif',
            'preco_mensal' => 50,
            'limite_alunos' => 20,
            'ativo' => true,
        ]);
        $escola = Instituicao::query()->create([
            'slug' => 'escola-plano-notif',
            'nome_fantasia' => 'Escola Plano Notif',
            'status' => Instituicao::STATUS_ATIVO,
            'assinatura_status' => Instituicao::ASSINATURA_ACTIVE,
            'id_plano_assinatura' => $plano->id,
            'assinatura_inicia_em' => now()->toDateString(),
        ]);

        return [$escola, $this->criarUsuarioNaInstituicao($escola, 'admin')];
    }

    public function test_catalogo_mostra_tipos_bloqueados_com_o_motivo(): void
    {
        [$escola, $admin] = $this->escolaComPlano([
            'modulos' => ['leads'],
            'notificacoes' => ['aula_lembrete', 'conta_vencimento'],
        ]);

        $catalogo = collect($this->api($admin, $escola)->getJson('/api/notificacoes/catalogo')->assertOk()->json())->keyBy('chave');

        $this->assertFalse($catalogo['aula_lembrete']['bloqueado']);
        $this->assertNull($catalogo['aula_lembrete']['motivo_bloqueio']);
        $this->assertTrue($catalogo['conta_vencimento']['bloqueado']);
        $this->assertSame('Requer o módulo Financeiro', $catalogo['conta_vencimento']['motivo_bloqueio']);
        $this->assertTrue($catalogo['aniversario']['bloqueado']);
        $this->assertSame('Não incluída no seu plano', $catalogo['aniversario']['motivo_bloqueio']);

        $this->api($admin, $escola)
            ->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento())
            ->assertStatus(422)
            ->assertJsonValidationErrors('chave_tipo');
        $this->api($admin, $escola)
            ->postJson('/api/notificacoes/configuracoes', ['chave_tipo' => 'aniversario', 'nome' => 'Parabéns', 'publico' => ['aluno'], 'horario_envio' => '09:00'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('chave_tipo');
        $this->api($admin, $escola)
            ->postJson('/api/notificacoes/configuracoes', ['chave_tipo' => 'aula_lembrete', 'nome' => 'Lembrete', 'publico' => ['aluno'], 'dias_antecedencia' => 1, 'intervalo_repeticao' => 1, 'horario_envio' => '09:00'])
            ->assertCreated();
    }

    public function test_notificacao_salva_fora_do_plano_aparece_marcada(): void
    {
        [$escola, $admin] = $this->escolaComPlano(['modulos' => [], 'notificacoes' => ['aula_lembrete']]);
        $this->naInstituicao($escola, fn () => ConfiguracaoNotificacao::create([
            'chave_tipo' => 'aniversario',
            'nome' => 'Parabéns',
            'publico' => ['aluno'],
            'ativo' => true,
        ]));

        $this->api($admin, $escola)->getJson('/api/notificacoes/configuracoes')
            ->assertOk()
            ->assertJsonPath('data.0.tipo.disponivel', false)
            ->assertJsonPath('data.0.tipo.motivo_bloqueio', 'Não incluída no seu plano');
    }

    public function test_gratuidade_libera_todos_os_tipos(): void
    {
        $bloqueados = collect($this->api()->getJson('/api/notificacoes/catalogo')->assertOk()->json())->where('bloqueado', true);

        $this->assertCount(0, $bloqueados);
    }

    public function test_consumo_mostra_envios_do_dia_e_cota_do_plano(): void
    {
        [$escola, $admin] = $this->escolaComPlano(['modulos' => [], 'notificacoes' => ['aula_lembrete'], 'cota_whatsapp_diaria' => 5]);
        $this->naInstituicao($escola, function (): void {
            $config = ConfiguracaoNotificacao::create(['chave_tipo' => 'aula_lembrete', 'nome' => 'Lembrete', 'publico' => ['aluno'], 'ativo' => true]);
            foreach ([now(), now(), now()->subDay()] as $i => $quando) {
                $registro = NotificacaoDisparada::create([
                    'configuracao_notificacao_id' => $config->id,
                    'referencia_type' => 'aula',
                    'referencia_id' => $i + 1,
                    'canal' => 'whatsapp',
                    'numero_whatsapp' => '551199999000'.$i,
                    'status' => 'enviado',
                    'tentativas' => 1,
                ]);
                $registro->forceFill(['created_at' => $quando])->save();
            }
        });

        $this->api($admin, $escola)->getJson('/api/notificacoes/consumo')
            ->assertOk()
            ->assertExactJson(['enviadas_hoje' => 2, 'cota' => 5]);
    }

    public function test_consumo_usa_cota_padrao_quando_o_plano_nao_define(): void
    {
        config(['services.whatsapp.cota_diaria' => 777]);
        [$escola, $admin] = $this->escolaComPlano(['modulos' => [], 'notificacoes' => []]);

        $this->api($admin, $escola)->getJson('/api/notificacoes/consumo')->assertOk()->assertJsonPath('cota', 777);
    }

    public function test_inclui_varias_notificacoes_do_mesmo_tipo(): void
    {
        $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento())
            ->assertCreated()
            ->assertJsonPath('data.chave_tipo', 'conta_vencimento')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.horario_envio', '09:30')
            ->assertJsonPath('data.tipo.nome', 'Aviso de vencimento');

        $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento([
            'nome' => 'Vencimento no dia',
            'dias_antecedencia' => 0,
        ]))->assertCreated();

        $lista = $this->api()->getJson('/api/notificacoes/configuracoes')->assertOk()->json('data');

        $this->assertCount(2, $lista);
        $this->assertSame(['Vencimento em 3 dias', 'Vencimento no dia'], collect($lista)->pluck('nome')->sort()->values()->all());
        $this->assertDatabaseHas('configuracoes_notificacoes', [
            'nome' => 'Vencimento no dia',
            'id_instituicao' => $this->instituicao->id,
        ]);
    }

    public function test_valida_publico_e_campos_do_tipo(): void
    {
        $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento([
            'publico' => ['gestor'],
            'dias_antecedencia' => 999,
            'horario_envio' => '25:00',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['publico.0', 'dias_antecedencia', 'horario_envio']);

        $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento(['chave_tipo' => 'nao_existe']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('chave_tipo');
    }

    public function test_parametros_do_tipo_sao_validados_e_salvos(): void
    {
        $this->api()->postJson('/api/notificacoes/configuracoes', [
            'chave_tipo' => 'faltas_consecutivas',
            'nome' => 'Duas faltas',
            'publico' => ['aluno', 'responsaveis'],
            'horario_envio' => '10:00',
            'parametros' => ['quantidade_faltas' => 1],
        ])->assertStatus(422)->assertJsonValidationErrors('parametros.quantidade_faltas');

        $this->api()->postJson('/api/notificacoes/configuracoes', [
            'chave_tipo' => 'faltas_consecutivas',
            'nome' => 'Duas faltas',
            'publico' => ['aluno', 'responsaveis'],
            'horario_envio' => '10:00',
            'parametros' => ['quantidade_faltas' => 2],
        ])->assertCreated()->assertJsonPath('data.parametros.quantidade_faltas', 2);
    }

    public function test_altera_sem_trocar_o_tipo(): void
    {
        $id = $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento())->json('data.id');

        $this->api()->putJson("/api/notificacoes/configuracoes/{$id}", $this->payloadVencimento([
            'chave_tipo' => 'aniversario',
            'nome' => 'Vencimento alterado',
            'dias_antecedencia' => 5,
        ]))
            ->assertOk()
            ->assertJsonPath('data.nome', 'Vencimento alterado')
            ->assertJsonPath('data.dias_antecedencia', 5)
            ->assertJsonPath('data.chave_tipo', 'conta_vencimento');
    }

    public function test_ativa_inativa_e_exclui(): void
    {
        $id = $this->api()->postJson('/api/notificacoes/configuracoes', $this->payloadVencimento())->json('data.id');

        $this->api()->patchJson("/api/notificacoes/configuracoes/{$id}/ativo", ['ativo' => false])
            ->assertOk()
            ->assertJsonPath('data.ativo', false);
        $this->api()->patchJson("/api/notificacoes/configuracoes/{$id}/ativo", ['ativo' => true])
            ->assertOk()
            ->assertJsonPath('data.ativo', true);

        $this->api()->deleteJson("/api/notificacoes/configuracoes/{$id}")->assertNoContent();

        $this->assertSoftDeleted('configuracoes_notificacoes', ['id' => $id]);
        $this->assertCount(0, $this->api()->getJson('/api/notificacoes/configuracoes')->json('data'));
    }

    public function test_nao_acessa_notificacao_de_outra_escola(): void
    {
        $outra = Instituicao::create([
            'slug' => 'escola-notif-crud',
            'nome_fantasia' => 'Outra Escola',
            'status' => Instituicao::STATUS_ATIVO,
        ]);
        $config = $this->naInstituicao($outra, fn () => ConfiguracaoNotificacao::create([
            'chave_tipo' => 'aula_lembrete',
            'nome' => 'Da outra escola',
            'publico' => ['aluno'],
            'ativo' => true,
        ]));

        $this->api()->getJson('/api/notificacoes/configuracoes')->assertOk()->assertJsonCount(0, 'data');
        $this->api()->getJson("/api/notificacoes/configuracoes/{$config->id}")->assertNotFound();
        $this->api()->patchJson("/api/notificacoes/configuracoes/{$config->id}/ativo", ['ativo' => false])->assertNotFound();
        $this->api()->deleteJson("/api/notificacoes/configuracoes/{$config->id}")->assertNotFound();

        $this->assertTrue($config->fresh()->ativo);
    }

    public function test_professor_nao_acessa_a_central(): void
    {
        $professor = $this->criarUsuarioNaInstituicao($this->instituicao, 'professor');

        $this->api($professor)->getJson('/api/notificacoes/configuracoes')->assertForbidden();
    }

    public function test_preview_renderiza_exemplo_e_aponta_variaveis_desconhecidas(): void
    {
        $this->api()->postJson('/api/notificacoes/preview', [
            'chave_tipo' => 'conta_vencimento',
            'template_mensagem' => 'Oi {nome}, valor {valor}. {inexistente}',
        ])
            ->assertOk()
            ->assertJsonPath('variaveis_desconhecidas', ['inexistente'])
            ->assertJsonPath('mensagem', fn (string $mensagem) => str_starts_with($mensagem, 'Oi Maria Souza, valor R$'));
    }

    public function test_historico_filtra_por_situacao(): void
    {
        $this->naInstituicao($this->instituicao, function (): void {
            $config = ConfiguracaoNotificacao::create([
                'chave_tipo' => 'aula_lembrete',
                'nome' => 'Lembrete',
                'publico' => ['aluno'],
                'ativo' => true,
            ]);
            foreach (['enviado', 'erro', 'enviado'] as $i => $status) {
                NotificacaoDisparada::create([
                    'configuracao_notificacao_id' => $config->id,
                    'referencia_type' => 'aula',
                    'referencia_id' => $i + 1,
                    'canal' => 'whatsapp',
                    'numero_whatsapp' => '551199999000'.$i,
                    'status' => $status,
                    'tentativas' => 1,
                ]);
            }
        });

        $this->api()->getJson('/api/notificacoes/historico')->assertOk()->assertJsonPath('total', 3);

        $this->api()->getJson('/api/notificacoes/historico?status=erro')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.notificacao', 'Lembrete')
            ->assertJsonPath('data.0.tipo', 'Lembrete de aula');
    }

    public function test_disparar_agora_aceita_somente_notificacao_agendada(): void
    {
        Queue::fake();

        [$agendada, $evento] = $this->naInstituicao($this->instituicao, fn () => [
            ConfiguracaoNotificacao::create(['chave_tipo' => 'aula_lembrete', 'nome' => 'Lembrete', 'publico' => ['aluno'], 'ativo' => true]),
            ConfiguracaoNotificacao::create(['chave_tipo' => 'pagamento_confirmado', 'nome' => 'Pagamento', 'publico' => ['aluno'], 'ativo' => true]),
        ]);

        $this->api()->postJson('/api/notificacoes/disparar-agora', ['configuracao_id' => $evento->id])->assertStatus(422);
        Queue::assertNothingPushed();

        $this->api()->postJson('/api/notificacoes/disparar-agora', ['configuracao_id' => $agendada->id])->assertOk();
        Queue::assertPushed(ProcessarNotificacoesAgendadas::class, 1);
    }
}
