<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Contracts\PaginaSiteRepositoryInterface;
use App\Modules\Core\Http\Requests\Platform\UpdatePlatformPaginaSiteRequest;
use App\Modules\Core\Http\Resources\PlatformPaginaSiteResource;
use App\Modules\Core\UseCases\Platform\UpdatePlatformPaginaSiteUseCase;
use OpenApi\Attributes as OA;

class PlatformPaginaSiteController extends Controller
{
    public function __construct(
        private readonly PaginaSiteRepositoryInterface $paginas,
        private readonly UpdatePlatformPaginaSiteUseCase $updatePagina,
    ) {}

    #[OA\Get(path: '/api/platform/paginas', summary: 'Listar páginas legais do site (termos e privacidade)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index()
    {
        return PlatformPaginaSiteResource::collection($this->paginas->all());
    }

    #[OA\Get(path: '/api/platform/paginas/{pagina}', summary: 'Exibir página legal (termos|privacidade)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK'), new OA\Response(response: 404, description: 'Slug inexistente')]
    )]
    public function show(string $pagina)
    {
        return new PlatformPaginaSiteResource($this->paginas->findBySlug($pagina));
    }

    #[OA\Put(
        path: '/api/platform/paginas/{pagina}',
        summary: 'Atualizar página legal (HTML sanitizado no servidor)',
        security: [['sanctum' => []]],
        tags: ['Platform'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdatePlatformPaginaSiteRequest')
        ),
        responses: [new OA\Response(response: 200, description: 'OK'), new OA\Response(response: 422, description: 'Erro de validação')]
    )]
    public function update(UpdatePlatformPaginaSiteRequest $request, string $pagina)
    {
        $registro = $this->paginas->findBySlug($pagina);

        return new PlatformPaginaSiteResource($this->updatePagina->execute($registro, $request->validated()));
    }
}
