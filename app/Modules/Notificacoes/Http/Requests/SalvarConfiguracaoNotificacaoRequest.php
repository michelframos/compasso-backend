<?php

namespace App\Modules\Notificacoes\Http\Requests;

use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Inclusão e alteração de uma notificação da Central. As regras dependem do tipo do catálogo:
 * só os campos comuns e parâmetros que o tipo declara são aceitos. O tipo não muda depois de incluído.
 */
class SalvarConfiguracaoNotificacaoRequest extends FormRequest
{
    private const REGRAS_CAMPOS_COMUNS = [
        'dias_antecedencia' => ['required', 'integer', 'min:0', 'max:365'],
        'intervalo_repeticao' => ['required', 'integer', 'min:1', 'max:365'],
        'max_repeticoes' => ['nullable', 'integer', 'min:1', 'max:100'],
        'horario_envio' => ['required', 'date_format:H:i'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function configuracao(): ?ConfiguracaoNotificacao
    {
        $configuracao = $this->route('configuracao');

        return $configuracao instanceof ConfiguracaoNotificacao ? $configuracao : null;
    }

    public function tipo(): ?TipoNotificacao
    {
        $chave = $this->configuracao()?->chave_tipo ?? $this->input('chave_tipo');

        return is_string($chave) ? app(CatalogoTiposNotificacao::class)->tipo($chave) : null;
    }

    public function rules(): array
    {
        $disponiveis = array_keys(app(CatalogoTiposNotificacao::class)->disponiveisNaInstituicaoAtual());

        $regras = [
            'chave_tipo' => $this->configuracao() ? ['exclude'] : ['required', 'string', Rule::in($disponiveis)],
            'nome' => ['required', 'string', 'max:120'],
            'ativo' => ['sometimes', 'boolean'],
            'template_mensagem' => ['nullable', 'string', 'max:2000'],
            'template_externo_nome' => ['nullable', 'string', 'max:255'],
            'template_idioma' => ['nullable', 'string', 'max:10'],
        ];

        $tipo = $this->tipo();
        if (! $tipo) {
            return $regras;
        }

        $regras['publico'] = ['required', 'array', 'min:1'];
        $regras['publico.*'] = ['string', 'distinct', Rule::in($tipo->publicosPermitidos())];

        foreach (array_keys($tipo->camposComuns()) as $campo) {
            $regras[$campo] = self::REGRAS_CAMPOS_COMUNS[$campo] ?? ['nullable'];
        }

        foreach ($tipo->parametros() as $parametro) {
            $min = isset($parametro['min']) ? ['min:'.$parametro['min']] : [];
            $regras['parametros.'.$parametro['chave']] = match ($parametro['tipo']) {
                'inteiro' => ['required', 'integer', ...$min],
                'decimal' => ['required', 'numeric', ...$min],
                'booleano' => ['required', 'boolean'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        return $regras;
    }

    public function attributes(): array
    {
        $tipo = $this->tipo();
        if (! $tipo) {
            return [];
        }

        $nomes = $tipo->camposComuns();
        foreach ($tipo->parametros() as $parametro) {
            $nomes['parametros.'.$parametro['chave']] = $parametro['rotulo'];
        }

        return $nomes;
    }

    /** Somente o que o tipo usa, com parâmetros convertidos para o tipo declarado. */
    public function dados(): array
    {
        $tipo = $this->tipo();
        $validado = $this->validated();

        $dados = collect($validado)->only([
            'chave_tipo', 'nome', 'ativo', 'publico', 'template_mensagem', 'template_externo_nome', 'template_idioma',
            ...array_keys($tipo->camposComuns()),
        ])->all();

        if (! $tipo->usaTemplate()) {
            $dados['template_mensagem'] = null;
        }

        $dados['parametros'] = collect($tipo->parametros())->mapWithKeys(fn (array $parametro) => [
            $parametro['chave'] => match ($parametro['tipo']) {
                'inteiro' => (int) data_get($validado, 'parametros.'.$parametro['chave']),
                'decimal' => (float) data_get($validado, 'parametros.'.$parametro['chave']),
                'booleano' => (bool) data_get($validado, 'parametros.'.$parametro['chave']),
                default => data_get($validado, 'parametros.'.$parametro['chave']),
            },
        ])->all() ?: null;

        return $dados;
    }
}
