<?php

namespace App\Modules\Notificacoes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;
use App\Modules\Notificacoes\Http\Requests\SalvarConfiguracaoNotificacaoRequest;
use App\Modules\Notificacoes\Http\Resources\ConfiguracaoNotificacaoResource;
use App\Modules\Notificacoes\Jobs\ProcessarNotificacoesAgendadas;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Models\NotificacaoDisparada;
use App\Modules\Notificacoes\Services\DisparoNotificacaoService;
use App\Modules\Notificacoes\Services\TemplateNotificacao;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Central de Notificações: catálogo de tipos, notificações incluídas pela escola e histórico de envios. */
class ConfiguracaoNotificacaoController extends Controller
{
    public function __construct(
        private readonly CatalogoTiposNotificacao $catalogo,
    ) {}

    /** GET /api/notificacoes/catalogo (inclui os tipos bloqueados pelo plano, com o motivo) */
    public function catalogo()
    {
        $instituicao = $this->catalogo->instituicaoAtual();

        return response()->json(array_values(array_map(
            function (TipoNotificacao $tipo) use ($instituicao) {
                $motivo = $this->catalogo->motivoBloqueio($tipo, $instituicao);

                return [
                    ...$tipo->paraArray(),
                    'exemplo' => $tipo->exemplo(),
                    'bloqueado' => $motivo !== null,
                    'motivo_bloqueio' => $motivo,
                ];
            },
            $this->catalogo->todos(),
        )));
    }

    /** GET /api/notificacoes/consumo */
    public function consumo(DisparoNotificacaoService $disparo)
    {
        return response()->json([
            'enviadas_hoje' => $disparo->enviadasHoje(),
            'cota' => $disparo->cotaDiaria(),
        ]);
    }

    /** GET /api/notificacoes/configuracoes */
    public function index()
    {
        $configs = ConfiguracaoNotificacao::query()
            ->withCount(['notificacoesDisparadas' => fn ($query) => $query->where('created_at', '>=', Carbon::now()->subDays(30))])
            ->orderBy('nome')
            ->get();

        return ConfiguracaoNotificacaoResource::collection($configs);
    }

    /** GET /api/notificacoes/configuracoes/{configuracao} */
    public function show(ConfiguracaoNotificacao $configuracao)
    {
        return new ConfiguracaoNotificacaoResource($configuracao);
    }

    /** POST /api/notificacoes/configuracoes */
    public function store(SalvarConfiguracaoNotificacaoRequest $request)
    {
        $config = ConfiguracaoNotificacao::create([
            'ativo' => true,
            ...$request->dados(),
        ]);

        return (new ConfiguracaoNotificacaoResource($config->refresh()))->response()->setStatusCode(201);
    }

    /** PUT /api/notificacoes/configuracoes/{configuracao} */
    public function update(SalvarConfiguracaoNotificacaoRequest $request, ConfiguracaoNotificacao $configuracao)
    {
        $configuracao->update($request->dados());

        return new ConfiguracaoNotificacaoResource($configuracao->refresh());
    }

    /** PATCH /api/notificacoes/configuracoes/{configuracao}/ativo */
    public function alterarAtivo(Request $request, ConfiguracaoNotificacao $configuracao)
    {
        $ativo = $request->validate(['ativo' => ['required', 'boolean']])['ativo'];

        if ($ativo && ! $this->tipoDisponivel($configuracao)) {
            return response()->json(['message' => 'Este tipo de notificação não está disponível no plano atual da escola.'], 422);
        }

        $configuracao->update(['ativo' => $ativo]);

        return new ConfiguracaoNotificacaoResource($configuracao);
    }

    /** DELETE /api/notificacoes/configuracoes/{configuracao} */
    public function destroy(ConfiguracaoNotificacao $configuracao)
    {
        $configuracao->delete();

        return response()->noContent();
    }

    /**
     * POST /api/notificacoes/preview
     * Mostra como a mensagem fica com os dados de exemplo do tipo, antes ou depois de salvar.
     */
    public function preview(Request $request)
    {
        $dados = $request->validate([
            'chave_tipo' => ['required', 'string', Rule::in($this->catalogo->chaves())],
            'template_mensagem' => ['nullable', 'string', 'max:2000'],
        ]);

        $tipo = $this->catalogo->tipo($dados['chave_tipo']);
        $template = trim((string) ($dados['template_mensagem'] ?? '')) ?: $tipo->templatePadrao();

        return response()->json([
            'mensagem' => TemplateNotificacao::renderizar($template, $tipo->exemplo()),
            'variaveis_desconhecidas' => TemplateNotificacao::variaveisDesconhecidas($tipo, $template),
        ]);
    }

    /** GET /api/notificacoes/historico */
    public function historico(Request $request)
    {
        $filtros = $request->validate([
            'chave_tipo' => ['nullable', 'string'],
            'configuracao_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['pendente', 'enviado', 'erro'])],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginado = NotificacaoDisparada::query()
            ->with('configuracaoNotificacao')
            ->when($filtros['configuracao_id'] ?? null, fn ($query, $id) => $query->where('configuracao_notificacao_id', $id))
            ->when($filtros['chave_tipo'] ?? null, fn ($query, $chave) => $query->whereHas(
                'configuracaoNotificacao',
                fn ($query) => $query->where('chave_tipo', $chave),
            ))
            ->when($filtros['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filtros['data_inicio'] ?? null, fn ($query, $data) => $query->where('created_at', '>=', Carbon::parse($data)->startOfDay()))
            ->when($filtros['data_fim'] ?? null, fn ($query, $data) => $query->where('created_at', '<=', Carbon::parse($data)->endOfDay()))
            ->latest('id')
            ->paginate($filtros['per_page'] ?? 20);

        $paginado->getCollection()->transform(fn (NotificacaoDisparada $registro) => [
            'id' => $registro->id,
            'configuracao_id' => $registro->configuracao_notificacao_id,
            'notificacao' => $registro->configuracaoNotificacao?->nome,
            'chave_tipo' => $registro->configuracaoNotificacao?->chave_tipo,
            'tipo' => $this->catalogo->tipo((string) $registro->configuracaoNotificacao?->chave_tipo)?->nome(),
            'canal' => $registro->canal,
            'destino' => $registro->numero_whatsapp ?? $registro->email,
            'status' => $registro->status,
            'erro' => $registro->erro,
            'tentativas' => $registro->tentativas,
            'criado_em' => $registro->created_at?->toIso8601String(),
            'disparado_em' => $registro->disparado_em?->toIso8601String(),
        ]);

        return response()->json($paginado);
    }

    /**
     * POST /api/notificacoes/disparar-agora
     * Roda já as notificações agendadas ativas (ou só a informada), ignorando o horário de envio.
     */
    public function dispararAgora(Request $request)
    {
        $idConfiguracao = $request->validate(['configuracao_id' => ['nullable', 'integer']])['configuracao_id'] ?? null;

        if ($idConfiguracao) {
            $config = ConfiguracaoNotificacao::findOrFail($idConfiguracao);
            if (! $this->catalogo->tipo($config->chave_tipo) instanceof TipoAgendado) {
                return response()->json(['message' => 'Somente notificações agendadas podem ser disparadas manualmente.'], 422);
            }
        }

        ProcessarNotificacoesAgendadas::dispatch(true, InstituicaoContext::id(), $idConfiguracao);

        return response()->json([
            'message' => 'Processamento de notificações iniciado com sucesso.',
        ]);
    }

    private function tipoDisponivel(ConfiguracaoNotificacao $config): bool
    {
        return array_key_exists($config->chave_tipo, $this->catalogo->disponiveisNaInstituicaoAtual());
    }
}
