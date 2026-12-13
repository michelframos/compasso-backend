<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\ConfiguracaoPlataforma;
use Illuminate\Support\Facades\Cache;

/**
 * Configurações globais da plataforma editáveis pelo super-admin (chave/valor).
 */
class PlatformSettings
{
    public const DEFAULT_TRIAL_DAYS = 'default_trial_days';

    public const MAX_ALUNOS_SEM_PLANO_PAGO = 'max_alunos_sem_plano_pago';

    public const EMAIL_CADASTRO_ASSUNTO = 'email_cadastro_assunto';

    public const EMAIL_CADASTRO_CORPO = 'email_cadastro_corpo';

    public const BILLING_GATEWAY_URL = 'billing_gateway_url';

    public const BILLING_GATEWAY_API_KEY = 'billing_gateway_api_key';

    public const BILLING_ENABLED = 'billing_enabled';

    public const CONTATO_EMAIL_DESTINO = 'contato_email_destino';

    private const CACHE_KEY = 'platform_settings';

    public function get(string $chave, ?string $default = null): ?string
    {
        $valor = $this->all()[$chave] ?? null;

        return filled($valor) ? $valor : $default;
    }

    public function set(string $chave, ?string $valor): void
    {
        ConfiguracaoPlataforma::query()->updateOrCreate(
            ['chave' => $chave],
            ['valor' => $valor],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, string|null>  $valores
     */
    public function setMany(array $valores): void
    {
        foreach ($valores as $chave => $valor) {
            $this->set($chave, $valor);
        }
    }

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => ConfiguracaoPlataforma::query()
            ->pluck('valor', 'chave')
            ->all());
    }

    /**
     * Máximo de alunos permitidos sem assinatura paga (gratuidade).
     */
    public function maxAlunosSemPlanoPago(): int
    {
        $configurado = $this->get(self::MAX_ALUNOS_SEM_PLANO_PAGO);

        if ($configurado !== null && (int) $configurado > 0) {
            return (int) $configurado;
        }

        return (int) config('platform.max_alunos_sem_plano_pago', 30);
    }

    public function emailCadastroAssunto(): string
    {
        return $this->get(self::EMAIL_CADASTRO_ASSUNTO, self::defaultEmailCadastroAssunto());
    }

    public function emailCadastroCorpo(): string
    {
        return $this->get(self::EMAIL_CADASTRO_CORPO, self::defaultEmailCadastroCorpo());
    }

    /**
     * E-mail que recebe as mensagens do formulário de contato do site.
     * Sem valor configurado, as mensagens ficam apenas no painel.
     */
    public function contatoEmailDestino(): ?string
    {
        return $this->get(self::CONTATO_EMAIL_DESTINO);
    }

    public function billingGatewayUrl(): ?string
    {
        $url = $this->get(self::BILLING_GATEWAY_URL) ?? config('services.billing.url');

        return filled($url) ? rtrim((string) $url, '/') : null;
    }

    public function billingGatewayApiKey(): ?string
    {
        $key = $this->get(self::BILLING_GATEWAY_API_KEY) ?? config('services.billing.api_key');

        return filled($key) ? (string) $key : null;
    }

    public function billingEnabled(): bool
    {
        $valor = $this->get(self::BILLING_ENABLED);

        if ($valor === null) {
            $valor = config('services.billing.enabled');
        }

        return filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Máscara da API Key: nunca expõe a chave completa (somente os 4 últimos caracteres).
     */
    public static function maskApiKey(?string $key): ?string
    {
        if (! filled($key)) {
            return null;
        }

        $sufixo = mb_substr($key, -4);
        $prefixo = str_starts_with($key, 'cpk_') ? 'cpk_' : '';

        return $prefixo.'****…'.$sufixo;
    }

    public static function defaultEmailCadastroAssunto(): string
    {
        return 'Bem-vindo(a) ao Compasso, {{escola_nome}}! Confirme seu cadastro';
    }

    public static function defaultEmailCadastroCorpo(): string
    {
        return <<<'HTML'
<p>Olá, <strong>{{responsavel_nome}}</strong>!</p>
<p>O cadastro da escola <strong>{{escola_nome}}</strong> (CNPJ {{escola_cnpj}}) foi realizado com sucesso.</p>
<p>Você tem <strong>{{trial_dias}} dias</strong> de uso gratuito, até {{trial_termina_em}}.</p>
<p>No primeiro acesso, informe o código de ativação abaixo:</p>
<h2>{{codigo_ativacao}}</h2>
<p>Acesse: <a href="{{link_login}}">{{link_login}}</a></p>
<p>Equipe Compasso</p>
HTML;
    }
}


