<?php

namespace App\Modules\Core\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlatformConfiguracoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'default_trial_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:3650'],
            'max_alunos_sem_plano_pago' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'email_cadastro_assunto' => ['sometimes', 'required', 'string', 'max:255'],
            'email_cadastro_corpo' => ['sometimes', 'required', 'string', 'max:65000'],
            'contato_email_destino' => ['sometimes', 'nullable', 'email', 'max:255'],
            'billing_gateway_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'billing_enabled' => ['sometimes', 'boolean'],
            'billing_gateway_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'default_trial_days' => 'dias de gratuidade',
            'max_alunos_sem_plano_pago' => 'máximo de alunos sem plano pago',
            'email_cadastro_assunto' => 'assunto do e-mail',
            'email_cadastro_corpo' => 'corpo do e-mail',
            'contato_email_destino' => 'e-mail de destino do contato',
            'billing_gateway_url' => 'URL do centralizador',
            'billing_enabled' => 'billing online',
            'billing_gateway_api_key' => 'API Key do centralizador',
        ];
    }
}
