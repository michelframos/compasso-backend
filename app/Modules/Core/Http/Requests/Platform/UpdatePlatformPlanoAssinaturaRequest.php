<?php

namespace App\Modules\Core\Http\Requests\Platform;

use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlatformPlanoAssinaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('preco_anual') && in_array($this->input('preco_anual'), ['', null], true)) {
            $this->merge(['preco_anual' => null]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $planoId = $this->route('plano');

        return [
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:64',
                'alpha_dash',
                Rule::unique('planos_assinatura', 'slug')->ignore($planoId),
            ],
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'preco_mensal' => ['sometimes', 'required', 'numeric', 'min:0'],
            'preco_anual' => ['nullable', 'numeric', 'min:0'],
            'limite_alunos' => ['nullable', 'integer', 'min:1'],
            'modulos' => ['sometimes', 'nullable', 'array'],
            'modulos.*' => ['string', 'in:'.implode(',', array_keys(config('platform.modulos_app', [])))],
            'notificacoes' => ['sometimes', 'nullable', 'array'],
            'notificacoes.*' => ['string', Rule::in(app(CatalogoTiposNotificacao::class)->chaves())],
            'cota_whatsapp_diaria' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
