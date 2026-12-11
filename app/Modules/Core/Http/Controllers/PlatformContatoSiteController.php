<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Contracts\ContatoSiteRepositoryInterface;
use App\Modules\Core\Http\Requests\Platform\UpdatePlatformContatoSiteRequest;
use App\Modules\Core\Http\Resources\PlatformContatoSiteResource;
use App\Modules\Core\UseCases\Platform\DeletePlatformContatoSiteUseCase;
use App\Modules\Core\UseCases\Platform\UpdatePlatformContatoSiteUseCase;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PlatformContatoSiteController extends Controller
{
    public function __construct(
        private readonly ContatoSiteRepositoryInterface $contatos,
        private readonly UpdatePlatformContatoSiteUseCase $updateContato,
        private readonly DeletePlatformContatoSiteUseCase $deleteContato,
    ) {}

    #[OA\Get(path: '/api/platform/contatos', summary: 'Listar mensagens do formulário de contato', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        $contatos = $this->contatos->paginate(
            search: $request->get('search'),
            status: $request->get('status'),
            perPage: (int) $request->get('per_page', 15),
        );

        return PlatformContatoSiteResource::collection($contatos)
            ->additional(['novos' => $this->contatos->contarNovos()]);
    }

    #[OA\Get(path: '/api/platform/contatos/{id}', summary: 'Exibir mensagem de contato', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function show(int $contato)
    {
        return new PlatformContatoSiteResource($this->contatos->findById($contato));
    }

    #[OA\Put(
        path: '/api/platform/contatos/{id}',
        summary: 'Atualizar status/observação do contato',
        security: [['sanctum' => []]],
        tags: ['Platform'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdatePlatformContatoSiteRequest')
        ),
        responses: [new OA\Response(response: 200, description: 'OK'), new OA\Response(response: 422, description: 'Erro de validação')]
    )]
    public function update(UpdatePlatformContatoSiteRequest $request, int $contato)
    {
        $model = $this->contatos->findById($contato);

        return new PlatformContatoSiteResource($this->updateContato->execute($model, $request->validated()));
    }

    #[OA\Delete(path: '/api/platform/contatos/{id}', summary: 'Excluir mensagem de contato', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 204, description: 'No Content')]
    )]
    public function destroy(int $contato)
    {
        $this->deleteContato->execute($this->contatos->findById($contato));

        return response()->json(null, 204);
    }
}
