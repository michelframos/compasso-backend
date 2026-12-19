<?php

namespace Tests\Feature;

use App\Enums\TurmaStatus;
use App\Models\Aluno;
use App\Models\Professor;
use App\Models\Responsavel;
use App\Modules\Academico\Models\Curso;
use App\Modules\Academico\Models\Nivel;
use App\Modules\Academico\Models\Turma;
use App\Modules\Academico\UseCases\Matricula\CreateMatriculaUseCase;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Financeiro\Models\CategoriaConta;
use App\Modules\Financeiro\Models\Conta;
use App\Modules\Financeiro\UseCases\Pagamento\RegistrarPagamentoUseCase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\FakeWhatsappGateway;
use Tests\Concerns\InteractsWithInstituicao;
use Tests\TestCase;

class NotificacoesEventosTest extends TestCase
{
    use FakeWhatsappGateway;
    use InteractsWithInstituicao;
    use RefreshDatabase;

    private const NUMERO_ANA = '5511988887777';

    private const NUMERO_RITA = '5511977776666';

    private Instituicao $instituicao;

    private Aluno $ana;

    private Turma $turma;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-25 10:00:00');
        $this->fakeWhatsapp();

        $this->instituicao = $this->instituicaoDefault();
        $usuarioAna = $this->criarUsuarioNaInstituicao($this->instituicao, 'aluno', [
            'nome' => 'Ana Lima',
            'whatsapp' => '(11) 98888-7777',
            'telefone' => null,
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
            $professor = Professor::create(['id_usuario' => $usuarioProfessor->id]);
            $this->turma = Turma::create([
                'id_curso' => $curso->id,
                'id_nivel' => $nivel->id,
                'id_professor' => $professor->id,
                'descricao' => 'Turma A',
                'maximo_alunos' => 10,
                'status' => TurmaStatus::EM_ANDAMENTO,
                'tipo_agendamento' => 'quantidade',
                'quantidade_aulas' => 10,
                'data_inicio' => '2026-04-01',
            ]);

            $this->ana = Aluno::create(['id_usuario' => $usuarioAna->id]);
            $rita = Responsavel::create(['id_usuario' => $usuarioRita->id]);
            $this->ana->responsaveis()->attach($rita->id, InstituicaoContext::pivotAttributes(['parentesco' => 'Mãe']));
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
        ]));
    }

    private function pagar(string $tipoConta = 'receita', float $valor = 100): void
    {
        $this->naInstituicao($this->instituicao, function () use ($tipoConta, $valor): void {
            $categoria = CategoriaConta::firstOrCreate(['nome' => 'Mensalidades'], ['tipo' => 'receita']);
            $conta = Conta::create([
                'id_categoria' => $categoria->id,
                'id_aluno' => $this->ana->id,
                'descricao' => 'Mensalidade de março',
                'valor' => 150,
                'data_vencimento' => '2026-03-20',
                'status' => 'pendente',
                'tipo' => $tipoConta,
            ]);

            app(RegistrarPagamentoUseCase::class)->execute($conta, [
                'valor_pago' => $valor,
                'data_pagamento' => '2026-03-25',
                'forma_pagamento' => 'pix',
            ]);
        });
    }

    public function test_pagamento_confirmado_avisa_com_valor_e_saldo(): void
    {
        $this->config('pagamento_confirmado', [
            'template_mensagem' => 'Olá {nome}! Recebemos {valor_pago} de {descricao}. Falta {saldo}.',
        ]);

        $this->pagar();

        $this->assertSame([self::NUMERO_ANA], $this->numerosNotificados());
        $this->assertSame(['Olá Ana Lima! Recebemos R$ 100,00 de Mensalidade de março. Falta R$ 50,00.'], $this->textosEnviados());
    }

    public function test_pagamento_de_despesa_ou_sem_notificacao_ativa_nao_envia(): void
    {
        $this->pagar();
        $this->assertSame([], $this->mensagensEnviadas);

        $this->config('pagamento_confirmado', ['ativo' => false]);
        $this->pagar();
        $this->assertSame([], $this->mensagensEnviadas);

        $this->config('pagamento_confirmado');
        $this->pagar('despesa');
        $this->assertSame([], $this->mensagensEnviadas);
    }

    public function test_varias_notificacoes_do_mesmo_tipo_disparam_cada_uma_com_seu_publico(): void
    {
        $this->config('pagamento_confirmado', ['publico' => ['aluno'], 'template_mensagem' => 'Aluno: {nome}']);
        $this->config('pagamento_confirmado', ['publico' => ['responsaveis'], 'template_mensagem' => 'Responsável: {nome}']);

        $this->pagar();

        $this->assertEqualsCanonicalizing([self::NUMERO_ANA, self::NUMERO_RITA], $this->numerosNotificados());
        $this->assertEqualsCanonicalizing(['Aluno: Ana Lima', 'Responsável: Rita Lima'], $this->textosEnviados());
    }

    public function test_evento_de_tipo_fora_do_plano_nao_envia(): void
    {
        $plano = PlanoAssinatura::query()->create([
            'slug' => 'plano-eventos',
            'nome' => 'Plano eventos',
            'preco_mensal' => 100,
            'modulos' => array_keys(config('platform.modulos_app')),
            'notificacoes' => ['boas_vindas_matricula'],
            'ativo' => true,
        ]);
        $this->instituicao->update([
            'assinatura_status' => Instituicao::ASSINATURA_ACTIVE,
            'id_plano_assinatura' => $plano->id,
            'assinatura_inicia_em' => '2026-01-01',
        ]);
        Cache::flush();
        $this->config('pagamento_confirmado');

        $this->pagar();

        $this->assertSame([], $this->mensagensEnviadas);
    }

    public function test_boas_vindas_na_matricula(): void
    {
        $this->config('boas_vindas_matricula', ['publico' => ['aluno', 'responsaveis']]);

        $this->naInstituicao($this->instituicao, fn () => app(CreateMatriculaUseCase::class)->execute([
            'id_aluno' => $this->ana->id,
            'id_turma' => $this->turma->id,
            'tipo' => 'turma',
            'data' => '2026-03-25',
            'status' => 'ativa',
        ]));

        $this->assertEqualsCanonicalizing([self::NUMERO_ANA, self::NUMERO_RITA], $this->numerosNotificados());
        $this->assertStringContainsString('Seja bem-vindo(a), Ana Lima!', $this->textosEnviados()[0]);
        $this->assertStringContainsString('Paula Prof', $this->textosEnviados()[0]);
    }
}
