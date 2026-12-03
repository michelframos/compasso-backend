<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\Platform\PlatformUsuarioRequest;
use App\Modules\Core\Http\Resources\PlatformUsuarioResource;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\PlatformUsuarioRegras;
use App\Modules\Core\UseCases\Platform\AlterarStatusPlatformUsuarioUseCase;
use App\Modules\Core\UseCases\Platform\CreatePlatformUsuarioUseCase;
use App\Modules\Core\UseCases\Platform\DeletePlatformUsuarioUseCase;
use App\Modules\Core\UseCases\Platform\ListPlatformUsuariosUseCase;
use App\Modules\Core\UseCases\Platform\UpdatePlatformUsuarioUseCase;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PlatformUsuarioController extends Controller
{
    public function __construct(
        private readonly ListPlatformUsuariosUseCase $listUsuarios,
        private readonly CreatePlatformUsuarioUseCase $createUsuario,
        private readonly UpdatePlatformUsuarioUseCase $updateUsuario,
        private readonly DeletePlatformUsuarioUseCase $deleteUsuario,
        private readonly AlterarStatusPlatformUsuarioUseCase $alterarStatus,
    ) {}

    private function encontrar(int $id): User
    {
        return PlatformUsuarioRegras::query()->with('platformPerfil')->findOrFail($id);
    }

    #[OA\Get(path: '/api/platform/usuarios', summary: 'Listar usuários do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        return PlatformUsuarioResource::collection(
            $this->listUsuarios->execute($request->get('search'), (int) $request->get('per_page', 15))
        );
    }

    #[OA\Post(path: '/api/platform/usuarios', summary: 'Criar usuário do painel (troca de senha obrigatória no 1º acesso)', security: [['sanctum' => []]], tags: ['Platform'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PlatformUsuarioRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 422, description: 'Erro de validação'),
        ]
    )]
    public function store(PlatformUsuarioRequest $request)
    {
        $usuario = $this->createUsuario->execute($request->validated(), $request->user());

        return (new PlatformUsuarioResource($usuario))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/api/platform/usuarios/{id}', summary: 'Exibir usuário do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function show(int $usuario)
    {
        return new PlatformUsuarioResource($this->encontrar($usuario));
    }

    #[OA\Put(path: '/api/platform/usuarios/{id}', summary: 'Atualizar usuário do painel', security: [['sanctum' => []]], tags: ['Platform'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PlatformUsuarioRequest')),
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 422, description: 'Erro de validação ou regra de proteção'),
        ]
    )]
    public function update(PlatformUsuarioRequest $request, int $usuario)
    {
        $atualizado = $this->updateUsuario->execute($this->encontrar($usuario), $request->validated(), $request->user());

        return new PlatformUsuarioResource($atualizado);
    }

    #[OA\Delete(path: '/api/platform/usuarios/{id}', summary: 'Excluir usuário do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [
            new OA\Response(response: 204, description: 'Sem conteúdo'),
            new OA\Response(response: 422, description: 'Regra de proteção'),
        ]
    )]
    public function destroy(Request $request, int $usuario)
    {
        $this->deleteUsuario->execute($this->encontrar($usuario), $request->user());

        return response()->json(null, 204);
    }

    #[OA\Post(path: '/api/platform/usuarios/{id}/ativar', summary: 'Reativar usuário do painel', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function ativar(Request $request, int $usuario)
    {
        return new PlatformUsuarioResource(
            $this->alterarStatus->execute($this->encontrar($usuario), true, $request->user())
        );
    }

    #[OA\Post(path: '/api/platform/usuarios/{id}/desativar', summary: 'Desativar usuário do painel e revogar tokens', security: [['sanctum' => []]], tags: ['Platform'],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 422, description: 'Regra de proteção'),
        ]
    )]
    public function desativar(Request $request, int $usuario)
    {
        return new PlatformUsuarioResource(
            $this->alterarStatus->execute($this->encontrar($usuario), false, $request->user())
        );
    }
}
