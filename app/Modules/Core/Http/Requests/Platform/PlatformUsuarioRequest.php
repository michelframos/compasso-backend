<?php

namespace App\Modules\Core\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PlatformUsuarioRequest',
    required: ['nome', 'email'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Maria Suporte'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'maria@compasso.local'),
        new OA\Property(property: 'senha', type: 'string', description: 'Obrigatória na criação'),
        new OA\Property(property: 'id_platform_perfil', type: 'integer', nullable: true, description: 'Sem perfil = acesso total'),
        new OA\Property(property: 'platform_ativo', type: 'boolean', example: true),
    ]
)]
class PlatformUsuarioRequest extends FormRequest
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
        $id = $this->route('usuario');
        $criando = $this->isMethod('POST');

        return [
            'nome' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('usuarios', 'email')
                    ->where('is_super_admin', true)
                    ->whereNull('deleted_at')
                    ->ignore($id),
            ],
            'senha' => [$criando ? 'required' : 'nullable', 'string', 'min:8', 'max:255'],
            'id_platform_perfil' => ['nullable', 'integer', Rule::exists('platform_perfis', 'id')],
            'platform_ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Já existe um usuário do painel com este e-mail.',
        ];
    }
}
