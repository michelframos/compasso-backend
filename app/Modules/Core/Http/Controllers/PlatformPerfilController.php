<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\Platform\PlatformPerfilRequest;
use App\Modules\Core\Http\Resources\PlatformPerfilResource;
use App\Modules\Core\Models\PlatformPerfil;
use App\Modules\Core\UseCases\Platform\CreatePlatformPerfilUseCase;
use App\Modules\Core\UseCases\Platform\DeletePlatformPerfilUseCase;
use App\Modules\Core\UseCases\Platform\ListPlatformPerfisUseCase;
use App\Modules\Core\UseCases\Platform\UpdatePlatformPerfilUseCase;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PlatformPerfilController extends Controller
{
    public function __construct(
        private readonly ListPlatformPerfisUseCase $listPerfis,
        private readonly CreatePlatformPerfilUseCase $createPerfil,
        private readonly UpdatePlatformPerfilUseCase $updatePerfil,
        private readonly DeletePlatformPerfilUseCase $deletePerfil,
    ) {}

    #[OA\Get(path: '/api/platform/perfis/telas', summary: 'Catálogo de telas e permissões do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function telas()
    {
        return response()->json([
            'telas' => collect(PlatformPerfil::TELAS)
                ->map(fn (string $label, string $chave): array => ['chave' => $chave, 'label' => $label])
                ->values(),
            'permissoes' => PlatformPerfil::PERMISSOES,
        ]);
    }

    #[OA\Get(path: '/api/platform/perfis', summary: 'Listar perfis do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        return PlatformPerfilResource::collection(
            $this->listPerfis->execute($request->get('search'), (int) $request->get('per_page', 15))
        );
    }

    #[OA\Post(path: '/api/platform/perfis', summary: 'Criar perfil do painel', security: [['sanctum' => []]], tags: ['Platform'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PlatformPerfilRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 422, description: 'Erro de validação'),
        ]
    )]
    public function store(PlatformPerfilRequest $request)
    {
        $perfil = $this->createPerfil->execute($request->dados(), $request->user());

        return (new PlatformPerfilResource($perfil))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/api/platform/perfis/{id}', summary: 'Exibir perfil do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function show(int $perfil)
    {
        return new PlatformPerfilResource(PlatformPerfil::query()->withCount('usuarios')->findOrFail($perfil));
    }

    #[OA\Put(path: '/api/platform/perfis/{id}', summary: 'Atualizar perfil do painel', security: [['sanctum' => []]], tags: ['Platform'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PlatformPerfilRequest')),
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 422, description: 'Erro de validação'),
        ]
    )]
    public function update(PlatformPerfilRequest $request, int $perfil)
    {
        $model = PlatformPerfil::query()->findOrFail($perfil);

        return new PlatformPerfilResource($this->updatePerfil->execute($model, $request->dados(), $request->user()));
    }

    #[OA\Delete(path: '/api/platform/perfis/{id}', summary: 'Excluir perfil do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [
            new OA\Response(response: 204, description: 'Sem conteúdo'),
            new OA\Response(response: 409, description: 'Perfil em uso'),
        ]
    )]
    public function destroy(int $perfil)
    {
        $this->deletePerfil->execute(PlatformPerfil::query()->findOrFail($perfil));

        return response()->json(null, 204);
    }
}
