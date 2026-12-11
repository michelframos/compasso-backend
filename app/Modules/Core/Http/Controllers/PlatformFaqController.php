<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Http\Requests\Platform\StorePlatformFaqRequest;
use App\Modules\Core\Http\Requests\Platform\UpdatePlatformFaqRequest;
use App\Modules\Core\Http\Resources\PlatformFaqResource;
use App\Modules\Core\UseCases\Platform\CreatePlatformFaqUseCase;
use App\Modules\Core\UseCases\Platform\DeletePlatformFaqUseCase;
use App\Modules\Core\UseCases\Platform\UpdatePlatformFaqUseCase;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PlatformFaqController extends Controller
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
        private readonly CreatePlatformFaqUseCase $createFaq,
        private readonly UpdatePlatformFaqUseCase $updateFaq,
        private readonly DeletePlatformFaqUseCase $deleteFaq,
    ) {}

    #[OA\Get(path: '/api/platform/faqs', summary: 'Listar perguntas frequentes (platform)', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        $ativo = $request->has('ativo') ? $request->boolean('ativo') : null;

        $faqs = $this->faqs->paginate(
            search: $request->get('search'),
            ativo: $ativo,
            withTrashed: $request->boolean('with_trashed'),
            perPage: (int) $request->get('per_page', 15),
        );

        return PlatformFaqResource::collection($faqs);
    }

    #[OA\Post(
        path: '/api/platform/faqs',
        summary: 'Criar pergunta frequente',
        security: [['sanctum' => []]],
        tags: ['Platform'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/StorePlatformFaqRequest')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 422, description: 'Erro de validação'),
        ]
    )]
    public function store(StorePlatformFaqRequest $request)
    {
        $faq = $this->createFaq->execute($request->validated());

        return (new PlatformFaqResource($faq))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(path: '/api/platform/faqs/{id}', summary: 'Exibir pergunta frequente', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function show(int $faq)
    {
        return new PlatformFaqResource($this->faqs->findById($faq));
    }

    #[OA\Put(path: '/api/platform/faqs/{id}', summary: 'Atualizar pergunta frequente', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function update(UpdatePlatformFaqRequest $request, int $faq)
    {
        $model = $this->faqs->findById($faq);

        return new PlatformFaqResource($this->updateFaq->execute($model, $request->validated()));
    }

    #[OA\Delete(path: '/api/platform/faqs/{id}', summary: 'Excluir pergunta frequente', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 204, description: 'No Content')]
    )]
    public function destroy(int $faq)
    {
        $this->deleteFaq->execute($this->faqs->findById($faq));

        return response()->json(null, 204);
    }
}
