<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Exceptions\BillingGatewayException;
use App\Modules\Core\Http\Concerns\RespondsBillingGatewayErrors;
use App\Modules\Core\Http\Resources\AssinaturaCobrancaResource;
use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\UseCases\Assinatura\ListarPagamentosAssinaturaUseCase;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class PlatformInstituicaoFinanceiroController extends Controller
{
    use RespondsBillingGatewayErrors;

    public function __construct(
        private readonly ListarPagamentosAssinaturaUseCase $listarPagamentos,
    ) {}

    #[OA\Get(
        path: '/api/platform/instituicoes/{id}/financeiro',
        summary: 'Assinatura e histórico de pagamentos SaaS da escola (platform)',
        security: [['sanctum' => []]],
        tags: ['Platform'],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 502, description: 'Centralizador indisponível'),
        ]
    )]
    public function show(Instituicao $instituicao): JsonResponse
    {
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

        try {
            $pagamentos = $this->listarPagamentos->execute($instituicao);
        } catch (BillingGatewayException $e) {
            return $this->billingGatewayError($e);
        }

        return response()->json([
            'data' => [
                'assinatura' => $cobranca !== null
                    ? (new AssinaturaCobrancaResource($cobranca))->resolve()
                    : null,
                'pagamentos' => $pagamentos,
            ],
        ]);
    }
}
