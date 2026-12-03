<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Contracts\CupomAssinaturaRepositoryInterface;
use App\Modules\Core\Http\Requests\Platform\PlatformCupomAssinaturaRequest;
use App\Modules\Core\Http\Resources\PlatformCupomAssinaturaResource;
use App\Modules\Core\UseCases\Platform\CreatePlatformCupomAssinaturaUseCase;
use App\Modules\Core\UseCases\Platform\DeletePlatformCupomAssinaturaUseCase;
use App\Modules\Core\UseCases\Platform\UpdatePlatformCupomAssinaturaUseCase;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PlatformCupomAssinaturaController extends Controller
{
    public function __construct(
        private readonly CupomAssinaturaRepositoryInterface $cupons,
        private readonly CreatePlatformCupomAssinaturaUseCase $createCupom,
        private readonly UpdatePlatformCupomAssinaturaUseCase $updateCupom,
        private readonly DeletePlatformCupomAssinaturaUseCase $deleteCupom,
    ) {}

    #[OA\Get(path: '/api/platform/cupons', summary: 'Listar cupons de assinatura (platform)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        $ativo = $request->has('ativo') ? $request->boolean('ativo') : null;

        $cupons = $this->cupons->paginate(
            search: $request->get('search'),
            ativo: $ativo,
            tipo: $request->get('tipo'),
            withTrashed: $request->boolean('with_trashed'),
            perPage: (int) $request->get('per_page', 15),
        );

        return PlatformCupomAssinaturaResource::collection($cupons);
    }

    #[OA\Post(
        path: '/api/platform/cupons',
        summary: 'Criar cupom de assinatura',
        security: [['sanctum' => []]],
        tags: ['Platform'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/PlatformCupomAssinaturaRequest')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/PlatformCupomAssinaturaResource')),
            new OA\Response(response: 422, description: 'Erro de validação'),
        ]
    )]
    public function store(PlatformCupomAssinaturaRequest $request)
    {
        $cupom = $this->createCupom->execute($request->validated());

        return (new PlatformCupomAssinaturaResource($cupom))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(path: '/api/platform/cupons/{id}', summary: 'Exibir cupom de assinatura (platform)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function show(int $cupom, Request $request)
    {
        return new PlatformCupomAssinaturaResource(
            $this->cupons->findById($cupom, withTrashed: $request->boolean('with_trashed'))
        );
    }

    #[OA\Put(path: '/api/platform/cupons/{id}', summary: 'Atualizar cupom de assinatura (platform)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function update(PlatformCupomAssinaturaRequest $request, int $cupom)
    {
        $model = $this->cupons->findById($cupom);

        return new PlatformCupomAssinaturaResource(
            $this->updateCupom->execute($model, $request->validated())
        );
    }

    #[OA\Delete(path: '/api/platform/cupons/{id}', summary: 'Excluir cupom de assinatura (platform)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 204, description: 'No Content')]
    )]
    public function destroy(int $cupom)
    {
        $this->deleteCupom->execute($this->cupons->findById($cupom));

        return response()->json(null, 204);
    }
}
