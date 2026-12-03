<?php

namespace App\Modules\Core\Http\Requests\Platform;

use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformPerfilRequest',
    required: ['nome', 'permissoes'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Suporte'),
        new OA\Property(property: 'descricao', type: 'string', nullable: true),
        new OA\Property(
            property: 'permissoes',
            type: 'object',
            description: 'Mapa tela => lista de permissões (visualizar, criar, editar, excluir)',
            example: ['instituicoes' => ['visualizar'], 'solicitacoes' => ['visualizar', 'editar']]
        ),
    ]
)]
class PlatformPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('perfil');

        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('platform_perfis', 'nome')->ignore($id)],
            'descricao' => ['nullable', 'string', 'max:255'],
            'permissoes' => ['present', 'array'],
            'permissoes.*' => ['array'],
            'permissoes.*.*' => ['string', Rule::in(PlatformPerfil::PERMISSOES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $permissoes = $this->input('permissoes', []);
            if (! is_array($permissoes)) {
                return;
            }

            foreach ($permissoes as $tela => $marcadas) {
                if (! array_key_exists($tela, PlatformPerfil::TELAS)) {
                    $validator->errors()->add("permissoes.{$tela}", 'Tela inválida.');

                    continue;
                }

                if (! is_array($marcadas) || $marcadas === []) {
                    continue;
                }

                if (! in_array(PlatformPerfil::PERMISSAO_VISUALIZAR, $marcadas, true)) {
                    $validator->errors()->add(
                        "permissoes.{$tela}",
                        'Criar, editar e excluir exigem a permissão de visualizar na mesma tela.'
                    );
                }
            }
        });
    }

    /**
     * @return array{nome: string, descricao: ?string, permissoes: array<string, list<string>>}
     */
    public function dados(): array
    {
        $validated = $this->validated();

        return [
            'nome' => $validated['nome'],
            'descricao' => $validated['descricao'] ?? null,
            'permissoes' => PlatformPerfil::normalizar($validated['permissoes'] ?? []),
        ];
    }
}
