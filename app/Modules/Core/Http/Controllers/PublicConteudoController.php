<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Contracts\FaqRepositoryInterface;
use App\Modules\Core\Contracts\PaginaSiteRepositoryInterface;
use App\Modules\Core\Http\Requests\Public\PublicContatoRequest;
use App\Modules\Core\Http\Resources\PublicFaqResource;
use App\Modules\Core\Http\Resources\PublicPaginaSiteResource;
use App\Modules\Core\UseCases\Public\EnviarContatoSiteUseCase;
use OpenApi\Attributes as OA;

/**
 * Conteúdo público do site gerenciável pelo painel: FAQ, páginas legais e contato.
 */
class PublicConteudoController extends Controller
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
        private readonly PaginaSiteRepositoryInterface $paginas,
        private readonly EnviarContatoSiteUseCase $enviarContato,
    ) {}

    #[OA\Get(
        path: '/api/public/faqs',
        summary: 'Lista perguntas frequentes ativas (público)',
        tags: ['Public'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function faqs()
    {
        return PublicFaqResource::collection($this->faqs->ativosParaVitrine());
    }

    #[OA\Get(
        path: '/api/public/paginas/{pagina}',
        summary: 'Página legal publicada (termos|privacidade)',
        tags: ['Public'],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 404, description: 'Inexistente ou sem conteúdo publicado'),
        ]
    )]
    public function pagina(string $pagina)
    {
        $registro = $this->paginas->findBySlug($pagina);

        abort_unless($registro->estaPublicada(), 404);

        return new PublicPaginaSiteResource($registro);
    }

    #[OA\Post(
        path: '/api/public/contato',
        summary: 'Envia mensagem pelo formulário de contato',
        tags: ['Public'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/PublicContatoRequest')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Mensagem registrada'),
            new OA\Response(response: 422, description: 'Validação'),
            new OA\Response(response: 429, description: 'Rate limit'),
        ]
    )]
    public function contato(PublicContatoRequest $request)
    {
        $this->enviarContato->execute($request->validated(), $request->ip());

        return response()->json([
            'message' => 'Mensagem enviada com sucesso. Entraremos em contato em breve.',
        ], 201);
    }
}
