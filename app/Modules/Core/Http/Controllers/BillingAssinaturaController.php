<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Exceptions\BillingGatewayException;
use App\Modules\Core\Http\Concerns\RespondsBillingGatewayErrors;
use App\Modules\Core\Http\Requests\Assinatura\CheckoutAssinaturaRequest;
use App\Modules\Core\Http\Requests\Assinatura\MudarPlanoAssinaturaRequest;
use App\Modules\Core\Http\Requests\Assinatura\UpdateDestinoSaqueRequest;
use App\Modules\Core\Http\Requests\Assinatura\ValidarCupomAssinaturaRequest;
use App\Modules\Core\Http\Resources\AssinaturaCobrancaResource;
use App\Modules\Core\Http\Resources\InstituicaoResource;
use App\Modules\Core\Http\Resources\UserResource;
use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Core\Support\InstituicaoSubscriptionGuard;
use App\Modules\Core\Support\InstituicaoTokenService;
use App\Modules\Core\UseCases\Instituicao\ListUserInstituicoesUseCase;
use App\Modules\Core\UseCases\Assinatura\AtualizarDestinoSaqueSubcontaUseCase;
use App\Modules\Core\UseCases\Assinatura\CancelarAssinaturaOnlineUseCase;
use App\Modules\Core\UseCases\Assinatura\CheckoutAssinaturaUseCase;
use App\Modules\Core\UseCases\Assinatura\ListarPagamentosAssinaturaUseCase;
use App\Modules\Core\UseCases\Assinatura\MudarPlanoAssinaturaUseCase;
use App\Modules\Core\UseCases\Assinatura\ProvisionarSubcontaEscolaUseCase;
use App\Modules\Core\UseCases\Assinatura\SimularMudancaPlanoUseCase;
use App\Modules\Core\UseCases\Assinatura\SyncAssinaturaCobrancaUseCase;
use App\Modules\Core\UseCases\Assinatura\SyncSubcontaEscolaUseCase;
use App\Modules\Core\UseCases\Assinatura\ValidarCupomAssinaturaUseCase;
use App\Modules\Notificacoes\Services\NotificacoesForaDoPlanoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class BillingAssinaturaController extends Controller
{
    use RespondsBillingGatewayErrors;

    public function __construct(
        private readonly BillingGatewayClient $gateway,
        private readonly CheckoutAssinaturaUseCase $checkoutUseCase,
        private readonly ValidarCupomAssinaturaUseCase $validarCupomUseCase,
        private readonly SyncAssinaturaCobrancaUseCase $syncAssinatura,
        private readonly CancelarAssinaturaOnlineUseCase $cancelarUseCase,
        private readonly SimularMudancaPlanoUseCase $simularMudancaPlanoUseCase,
        private readonly MudarPlanoAssinaturaUseCase $mudarPlanoUseCase,
        private readonly ListarPagamentosAssinaturaUseCase $listarPagamentosUseCase,
        private readonly ProvisionarSubcontaEscolaUseCase $provisionarSubcontaUseCase,
        private readonly SyncSubcontaEscolaUseCase $syncSubconta,
        private readonly AtualizarDestinoSaqueSubcontaUseCase $atualizarSaqueUseCase,
        private readonly InstituicaoSubscriptionGuard $subscriptionGuard,
        private readonly InstituicaoTokenService $tokenService,
        private readonly ListUserInstituicoesUseCase $listInstituicoes,
    ) {}

    #[OA\Get(
        path: '/api/assinatura/atual',
        summary: 'Assinatura atual da escola (plano, status, trial, cobrança aberta e subconta)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function atual(): JsonResponse
    {
        $instituicao = $this->instituicaoAtual()->load('planoAssinatura');

        $cobranca = AssinaturaCobranca::query()
            ->with(['plano', 'cupom'])
            ->where('id_instituicao', $instituicao->id)
            ->naoFinais()
            ->latest('id')
            ->first()
            ?? AssinaturaCobranca::query()
                ->with(['plano', 'cupom'])
                ->where('id_instituicao', $instituicao->id)
                ->latest('id')
                ->first();

        $plano = $instituicao->planoAssinatura;

        return response()->json(['data' => [
            'billing_disponivel' => $this->gateway->isAvailable(),
            'assinatura_status' => $instituicao->assinatura_status,
            'assinatura_inicia_em' => $instituicao->assinatura_inicia_em?->toDateString(),
            'trial_ends_at' => $instituicao->trial_ends_at?->toIso8601String(),
            'plano' => $plano === null ? null : [
                'id' => $plano->id,
                'slug' => $plano->slug,
                'nome' => $plano->nome,
                'preco' => $instituicao->precoEfetivo(
                    $plano,
                    $cobranca?->cycle ?? AssinaturaCobranca::CYCLE_MONTHLY,
                ) ?? (float) $plano->preco_mensal,
                'preco_mensal' => $instituicao->precoEfetivo($plano, AssinaturaCobranca::CYCLE_MONTHLY)
                    ?? (float) $plano->preco_mensal,
                'preco_anual' => $instituicao->precoEfetivo($plano, AssinaturaCobranca::CYCLE_YEARLY),
                'limite_alunos' => $plano->limite_alunos,
            ],
            'cobranca' => $cobranca === null ? null : (new AssinaturaCobrancaResource($cobranca))->resolve(),
            'invoice_url' => $cobranca?->invoice_url,
            'subconta' => $this->subcontaPayload($instituicao),
        ]]);
    }

    #[OA\Get(
        path: '/api/assinatura/pagamentos',
        summary: 'Histórico de cobranças da assinatura (mensalidades e ajuste de plano)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [
            new OA\Response(response: 200, description: 'Histórico'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function pagamentos(): JsonResponse
    {
        try {
            $pagamentos = $this->listarPagamentosUseCase->execute($this->instituicaoAtual());
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return response()->json(['data' => $pagamentos]);
    }

    #[OA\Post(
        path: '/api/assinatura/regularizar/upgrade',
        summary: 'Converte a sessão restrita de regularização em acesso completo (quando a assinatura está ativa)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [
            new OA\Response(response: 200, description: 'Acesso completo liberado'),
            new OA\Response(response: 403, description: 'Assinatura ainda bloqueada'),
        ]
    )]
    public function regularizarUpgrade(Request $request): JsonResponse
    {
        $instituicao = $this->instituicaoAtual();

        $blocked = $this->subscriptionGuard->check($instituicao);

        if ($blocked !== null) {
            return response()->json($blocked, 403);
        }

        $user = $request->user();
        $request->user()->currentAccessToken()?->delete();

        return (new UserResource($user))->additional([
            'token' => $this->tokenService->create($user, $instituicao)->plainTextToken,
            'tenant' => new InstituicaoResource($instituicao),
            'tenants' => InstituicaoResource::collection($this->listInstituicoes->execute($user)),
            'regularizacao' => false,
        ])->response();
    }

    #[OA\Post(
        path: '/api/assinatura/checkout',
        summary: 'Inicia a assinatura online (cria a assinatura no centralizador)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CheckoutAssinaturaRequest')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Checkout criado', content: new OA\JsonContent(ref: '#/components/schemas/AssinaturaCobrancaResource')),
            new OA\Response(response: 422, description: 'Validação / billing indisponível'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function checkout(CheckoutAssinaturaRequest $request): JsonResponse
    {
        try {
            $assinatura = $this->checkoutUseCase->execute($request->user(), $request->validated());
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return (new AssinaturaCobrancaResource($assinatura))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Post(
        path: '/api/assinatura/cupom/validar',
        summary: 'Valida um cupom para o plano escolhido e devolve a prévia do desconto',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ValidarCupomAssinaturaRequest')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Cupom válido (preço original, desconto e preço final)'),
            new OA\Response(response: 422, description: 'Cupom inválido, expirado, esgotado ou já utilizado'),
        ]
    )]
    public function validarCupom(ValidarCupomAssinaturaRequest $request): JsonResponse
    {
        $preview = $this->validarCupomUseCase->execute(
            $request->validated('codigo'),
            (int) $request->validated('id_plano_assinatura'),
            $request->validated('cycle') ?? AssinaturaCobranca::CYCLE_MONTHLY,
        );

        return response()->json(['data' => $preview]);
    }

    #[OA\Get(
        path: '/api/assinatura/checkout/{id}',
        summary: 'Consulta o checkout (status local; use ?sync=1 para sincronizar com o centralizador)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(ref: '#/components/schemas/AssinaturaCobrancaResource')),
            new OA\Response(response: 404, description: 'Não encontrado'),
        ]
    )]
    public function showCheckout(Request $request, AssinaturaCobranca $assinaturaCobranca): AssinaturaCobrancaResource
    {
        abort_unless($assinaturaCobranca->id_instituicao === InstituicaoContext::id(), 404);

        if ($request->boolean('sync') && ! $assinaturaCobranca->isFinal() && $this->gateway->isAvailable()) {
            try {
                $assinaturaCobranca = $this->syncAssinatura->execute($assinaturaCobranca);
            } catch (BillingGatewayException) {
                // Mantém o estado local; o job agendado tentará novamente.
            }
        }

        return new AssinaturaCobrancaResource($assinaturaCobranca->loadMissing(['plano', 'cupom']));
    }

    #[OA\Post(
        path: '/api/assinatura/cancelar',
        summary: 'Cancela a assinatura online da escola',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [
            new OA\Response(response: 200, description: 'Cancelada', content: new OA\JsonContent(ref: '#/components/schemas/AssinaturaCobrancaResource')),
            new OA\Response(response: 422, description: 'Nenhuma assinatura para cancelar'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function cancelar(): JsonResponse|AssinaturaCobrancaResource
    {
        try {
            $assinatura = $this->cancelarUseCase->execute($this->instituicaoAtual());
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return new AssinaturaCobrancaResource($assinatura);
    }

    #[OA\Post(
        path: '/api/assinatura/mudar-plano/simular',
        summary: 'Simula a troca de plano (ajuste proporcional e próxima cobrança), sem alterar nada',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/MudarPlanoAssinaturaRequest')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Simulação'),
            new OA\Response(response: 422, description: 'Troca indisponível / plano inválido'),
        ]
    )]
    public function simularMudancaPlano(MudarPlanoAssinaturaRequest $request): JsonResponse
    {
        $s = $this->simularMudancaPlanoUseCase->execute(
            $this->instituicaoAtual(),
            (int) $request->validated('id_plano_assinatura'),
        );

        return response()->json(['data' => $this->simulacaoPayload($s)]);
    }

    #[OA\Post(
        path: '/api/assinatura/mudar-plano',
        summary: 'Troca o plano da assinatura online (vale na hora; diferença proporcional cobrada na próxima mensalidade)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/MudarPlanoAssinaturaRequest')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Plano trocado', content: new OA\JsonContent(ref: '#/components/schemas/AssinaturaCobrancaResource')),
            new OA\Response(response: 422, description: 'Troca indisponível / plano inválido'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function mudarPlano(MudarPlanoAssinaturaRequest $request): JsonResponse
    {
        try {
            $assinatura = $this->mudarPlanoUseCase->execute(
                $request->user(),
                $this->instituicaoAtual(),
                (int) $request->validated('id_plano_assinatura'),
            );
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return (new AssinaturaCobrancaResource($assinatura))
            ->response()
            ->setStatusCode(200);
    }

    #[OA\Get(
        path: '/api/assinatura/subconta',
        summary: 'Status da subconta de recebimentos da escola',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function subconta(): JsonResponse
    {
        $instituicao = $this->instituicaoAtual();

        if (
            $instituicao->gateway_subaccount_status === Instituicao::SUBCONTA_PENDING
            && filled($instituicao->gateway_subaccount_uuid)
            && $this->gateway->isAvailable()
        ) {
            try {
                $instituicao = $this->syncSubconta->execute($instituicao);
            } catch (BillingGatewayException) {
                // Mantém o status local.
            }
        }

        return response()->json(['data' => $this->subcontaPayload($instituicao)]);
    }

    #[OA\Post(
        path: '/api/assinatura/subconta',
        summary: 'Cria ou retenta a subconta da escola (trial, active ou past_due)',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        responses: [
            new OA\Response(response: 200, description: 'Subconta solicitada'),
            new OA\Response(response: 422, description: 'Assinatura cancelada / dados incompletos'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function provisionarSubconta(Request $request): JsonResponse
    {
        $instituicao = $this->instituicaoAtual();

        if (! in_array($instituicao->assinatura_status, [
            Instituicao::ASSINATURA_TRIALING,
            Instituicao::ASSINATURA_ACTIVE,
            Instituicao::ASSINATURA_PAST_DUE,
        ], true)) {
            throw ValidationException::withMessages([
                'assinatura' => ['A subconta só pode ser criada durante o trial ou com a assinatura ativa/em atraso.'],
            ]);
        }

        try {
            $instituicao = $this->provisionarSubcontaUseCase->execute($instituicao, $request->user());
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return response()->json(['data' => $this->subcontaPayload($instituicao)]);
    }

    #[OA\Put(
        path: '/api/assinatura/subconta/saque',
        summary: 'Cadastra o destino de saque (PIX) da subconta',
        security: [['sanctum' => []]],
        tags: ['Assinatura'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdateDestinoSaqueRequest')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Destino atualizado'),
            new OA\Response(response: 422, description: 'Validação / subconta inativa'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function atualizarSaque(UpdateDestinoSaqueRequest $request): JsonResponse
    {
        try {
            $this->atualizarSaqueUseCase->execute($this->instituicaoAtual(), $request->validated());
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return response()->json([
            'message' => 'Destino de saque atualizado.',
            'data' => ['pix_key_type' => $request->validated('pix_key_type')],
        ]);
    }

    /**
     * @param  array<string, mixed>  $s
     * @return array<string, mixed>
     */
    private function simulacaoPayload(array $s): array
    {
        return [
            'tipo' => $s['tipo'],
            'plano' => [
                'id' => $s['plano']->id,
                'slug' => $s['plano']->slug,
                'nome' => $s['plano']->nome,
                'preco' => $s['preco_novo'],
            ],
            'preco_atual' => $s['preco_atual'],
            'preco_novo' => $s['preco_novo'],
            'dias_ciclo' => $s['dias_ciclo'],
            'dias_restantes' => $s['dias_restantes'],
            'ajuste' => $s['ajuste'],
            'valor_cobrado' => $s['valor_cobrado'],
            'dias_credito' => $s['dias_credito'],
            'vencimento_ajuste' => $s['vencimento_ajuste'],
            'proxima_cobranca' => $s['proxima_cobranca'],
            'notificacoes_fora_do_novo_plano' => app(NotificacoesForaDoPlanoService::class)->para($s['plano']),
        ];
    }

    private function instituicaoAtual(): Instituicao
    {
        return Instituicao::query()->findOrFail(InstituicaoContext::id());
    }

    /**
     * @return array<string, mixed>
     */
    private function subcontaPayload(Instituicao $instituicao): array
    {
        return [
            'status' => $instituicao->gateway_subaccount_status ?? Instituicao::SUBCONTA_NONE,
            'ativa' => $instituicao->subcontaAtiva(),
            'last_error' => $instituicao->gateway_subaccount_last_error,
            'meios_cobranca_online' => $instituicao->meiosCobrancaOnline(),
        ];
    }
}
