<?php

namespace Tests\Feature;

use App\Enums\TurmaStatus;
use App\Models\Aluno;
use App\Models\Professor;
use App\Models\Responsavel;
use App\Models\User;
use App\Modules\Academico\Models\AulaPresenca;
use App\Modules\Academico\Models\AulaTurma;
use App\Modules\Academico\Models\Curso;
use App\Modules\Academico\Models\Matricula;
use App\Modules\Academico\Models\Nivel;
use App\Modules\Academico\Models\Turma;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Financeiro\Models\CategoriaConta;
use App\Modules\Financeiro\Models\Conta;
use App\Modules\Notificacoes\Jobs\ProcessarNotificacoesAgendadas;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoWhatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\FakeWhatsappGateway;
use Tests\Concerns\InteractsWithInstituicao;
use Tests\TestCase;

class NotificacoesAgendadasTest extends TestCase
{
    use FakeWhatsappGateway;
    use InteractsWithInstituicao;
    use RefreshDatabase;

    private const NUMERO_ANA = '5511988887777';

    private const NUMERO_RITA = '5511977776666';

    private Instituicao $instituicao;

    private Aluno $ana;

    private Turma $turma;

    private Professor $professor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-25 07:00:00');
        $this->fakeWhatsapp();

        $this->instituicao = $this->instituicaoDefault();
        $usuarioAna = $this->criarUsuarioNaInstituicao($this->instituicao, 'aluno', [
            'nome' => 'Ana Lima',
            'whatsapp' => '(11) 98888-7777',
            'telefone' => null,
            'data_aniversario' => '2012-03-25',
        ]);
        $usuarioRita = $this->criarUsuarioNaInstituicao($this->instituicao, 'responsavel', [
            'nome' => 'Rita Lima',
            'whatsapp' => '(11) 97777-6666',
            'telefone' => null,
        ]);
        $usuarioProfessor = $this->criarUsuarioNaInstituicao($this->instituicao, 'professor', ['nome' => 'Paula Prof']);

        $this->naInstituicao($this->instituicao, function () use ($usuarioAna, $usuarioRita, $usuarioProfessor): void {
            $curso = Curso::create(['nome' => 'Violão', 'descricao' => 'Cordas']);
            $nivel = Nivel::create(['nome' => 'Básico']);
            $this->professor = Professor::create(['id_usuario' => $usuarioProfessor->id]);
            $this->turma = Turma::create([
                'id_curso' => $curso->id,
                'id_nivel' => $nivel->id,
                'id_professor' => $this->professor->id,
                'descricao' => 'Turma A',
                'maximo_alunos' => 10,
                'status' => TurmaStatus::EM_ANDAMENTO,
                'tipo_agendamento' => 'quantidade',
                'quantidade_aulas' => 10,
                'data_inicio' => '2026-02-01',
            ]);

            $this->ana = Aluno::create(['id_usuario' => $usuarioAna->id]);
            $rita = Responsavel::create(['id_usuario' => $usuarioRita->id]);
            $this->ana->responsaveis()->attach($rita->id, InstituicaoContext::pivotAttributes(['parentesco' => 'Mãe']));

            Matricula::create(['id_aluno' => $this->ana->id, 'id_turma' => $this->turma->id, 'tipo' => 'turma', 'data' => '2026-02-01', 'status' => 'ativa']);
        });

        $this->conectarWhatsapp($this->instituicao);
    }

    private function config(string $chave, array $dados = []): ConfiguracaoNotificacao
    {
        return $this->naInstituicao($this->instituicao, fn () => ConfiguracaoNotificacao::create($dados + [
            'chave_tipo' => $chave,
            'nome' => $chave,
            'ativo' => true,
            'publico' => ['aluno'],
            'dias_antecedencia' => 1,
            'intervalo_repeticao' => 1,
            'horario_envio' => '08:00',
        ]));
    }

    private function conta(string $vencimento, string $status = 'pendente'): Conta
    {
        return $this->naInstituicao($this->instituicao, function () use ($vencimento, $status): Conta {
            $categoria = CategoriaConta::firstOrCreate(['nome' => 'Mensalidades'], ['tipo' => 'receita']);

            return Conta::create([
                'id_categoria' => $categoria->id,
                'id_aluno' => $this->ana->id,
                'descricao' => 'Mensalidade',
                'valor' => 150,
                'data_vencimento' => $vencimento,
                'status' => $status,
                'tipo' => 'receita',
            ]);
        });
    }

    private function processar(bool $manual = false, ?int $idConfiguracao = null): void
    {
        $this->app->call([new ProcessarNotificacoesAgendadas($manual, $this->instituicao->id, $idConfiguracao), 'handle']);
    }

    public function test_vencimento_respeita_horario_e_nao_repete_no_mesmo_dia(): void
    {
        $config = $this->config('conta_vencimento', [
            'publico' => ['responsaveis'],
            'dias_antecedencia' => 3,
            'template_mensagem' => 'Olá {nome}, a parcela de {valor} de {aluno} vence em {vencimento}.',
        ]);
        $this->conta('2026-03-27');
        $this->conta('2026-04-10');

        $this->processar();
        $this->assertSame([], $this->mensagensEnviadas);

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();

        $this->assertSame([self::NUMERO_RITA], $this->numerosNotificados());
        $this->assertSame(['Olá Rita Lima, a parcela de R$ 150,00 de Ana Lima vence em 27/03/2026.'], $this->textosEnviados());
        $this->assertTrue($config->fresh()->ultimo_processamento->isToday());

        $this->travelTo('2026-03-25 08:01:00');
        $this->processar();

        $this->assertCount(1, $this->mensagensEnviadas);
    }

    public function test_atraso_respeita_intervalo_e_maximo_de_envios(): void
    {
        $this->config('conta_atraso', ['intervalo_repeticao' => 2, 'max_repeticoes' => 2]);
        $this->conta('2026-03-20');
        $this->conta('2026-03-20', 'pago');

        $enviosNoDia = function (string $momento): int {
            $antes = count($this->mensagensEnviadas);
            $this->travelTo($momento);
            $this->processar();

            return count($this->mensagensEnviadas) - $antes;
        };

        $this->assertSame(1, $enviosNoDia('2026-03-25 08:00:00'));
        $this->assertSame(0, $enviosNoDia('2026-03-26 08:00:00'));
        $this->assertSame(1, $enviosNoDia('2026-03-27 08:00:00'));
        $this->assertSame(0, $enviosNoDia('2026-03-29 08:00:00'));

        $this->assertStringContainsString('atraso de 5 dias', $this->textosEnviados()[0]);
    }

    public function test_lembrete_de_aula_pega_aulas_criadas_depois_do_lote_do_dia(): void
    {
        $this->config('aula_lembrete');
        $novaAula = fn (string $hora) => $this->naInstituicao($this->instituicao, fn () => AulaTurma::create([
            'id_turma' => $this->turma->id,
            'id_professor' => $this->professor->id,
            'data' => '2026-03-26',
            'hora_inicio' => $hora,
            'hora_termino' => '23:00',
            'status' => 'agendada',
            'tipo' => 'regular',
        ]));

        $novaAula('10:00');
        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();
        $this->assertCount(1, $this->mensagensEnviadas);

        $this->travelTo('2026-03-25 09:00:00');
        $novaAula('15:00');
        $this->travelTo('2026-03-25 09:01:00');
        $this->processar();

        $this->assertCount(2, $this->mensagensEnviadas);
        $this->assertStringContainsString('às 15:00', $this->textosEnviados()[1]);
    }

    public function test_faltas_consecutivas_avisa_uma_vez_ao_atingir_o_minimo(): void
    {
        $this->config('faltas_consecutivas', ['publico' => ['responsaveis'], 'parametros' => ['quantidade_faltas' => 2]]);

        $this->naInstituicao($this->instituicao, function (): void {
            foreach (['2026-03-18' => 'presente', '2026-03-20' => 'ausente', '2026-03-23' => 'ausente'] as $data => $status) {
                $aula = AulaTurma::create([
                    'id_turma' => $this->turma->id,
                    'id_professor' => $this->professor->id,
                    'data' => $data,
                    'hora_inicio' => '10:00',
                    'hora_termino' => '11:00',
                    'status' => 'concluida',
                    'tipo' => 'regular',
                ]);
                AulaPresenca::create(['id_aula_turma' => $aula->id, 'id_aluno' => $this->ana->id, 'status' => $status]);
            }
        });

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();
        $this->processar(manual: true);

        $this->assertSame([self::NUMERO_RITA], $this->numerosNotificados());
        $this->assertSame('Olá Rita Lima, sentimos falta de Ana Lima nas últimas 2 aulas. Está tudo bem? Conte com a gente!', $this->textosEnviados()[0]);
    }

    public function test_aniversario_envia_uma_vez_por_ano(): void
    {
        $config = $this->config('aniversario');

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();
        $this->processar(manual: true, idConfiguracao: $config->id);

        $this->assertSame([self::NUMERO_ANA], $this->numerosNotificados());

        $this->travelTo('2027-03-25 08:00:00');
        $this->processar();

        $this->assertCount(2, $this->mensagensEnviadas);
    }

    public function test_nada_e_enviado_com_whatsapp_desconectado_ou_notificacao_inativa(): void
    {
        $this->config('aniversario', ['ativo' => false]);
        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();
        $this->assertSame([], $this->mensagensEnviadas);

        $this->config('aniversario');
        $this->naInstituicao($this->instituicao, fn () => ConfiguracaoWhatsapp::query()->update(['status' => 'disconnected']));
        $this->processar();
        $this->assertSame([], $this->mensagensEnviadas);
    }

    private function colocarNoPlano(array $notificacoes, ?int $cota = null): void
    {
        $plano = PlanoAssinatura::query()->create([
            'slug' => 'plano-agendadas',
            'nome' => 'Plano agendadas',
            'preco_mensal' => 100,
            'modulos' => array_keys(config('platform.modulos_app')),
            'notificacoes' => $notificacoes,
            'cota_whatsapp_diaria' => $cota,
            'ativo' => true,
        ]);
        $this->instituicao->update([
            'assinatura_status' => Instituicao::ASSINATURA_ACTIVE,
            'id_plano_assinatura' => $plano->id,
            'assinatura_inicia_em' => '2026-01-01',
        ]);
        Cache::flush();
    }

    public function test_tipo_fora_do_plano_nao_e_enviado(): void
    {
        $this->colocarNoPlano(['aula_lembrete']);
        $this->config('aniversario');

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();
        $this->processar(manual: true);

        $this->assertSame([], $this->mensagensEnviadas);
    }

    public function test_cota_diaria_do_plano_limita_os_envios(): void
    {
        $this->colocarNoPlano(['aniversario'], cota: 1);
        $this->config('aniversario', ['nome' => 'Parabéns 1']);
        $this->config('aniversario', ['nome' => 'Parabéns 2']);

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();

        $this->assertCount(1, $this->mensagensEnviadas);
    }

    public function test_mensagem_leva_parametros_na_ordem_das_variaveis_para_a_api_oficial(): void
    {
        $this->config('aniversario', ['template_externo_nome' => 'feliz_aniversario', 'template_idioma' => 'pt_BR']);

        $this->travelTo('2026-03-25 08:00:00');
        $this->processar();

        $mensagem = $this->mensagensEnviadas[0]['mensagem'];
        $this->assertSame('aniversario', $mensagem->chaveTipo);
        $this->assertSame('feliz_aniversario', $mensagem->templateExterno);
        $this->assertSame('pt_BR', $mensagem->idioma);
        $this->assertSame('Ana Lima', $mensagem->parametros[0]);
        $this->assertSame('Ana Lima', $mensagem->parametros[1]);
    }
}
