<?php

namespace App\Modules\Notificacoes\Services;

use App\Modules\Notificacoes\Catalogo\TipoNotificacao;

final class TemplateNotificacao
{
    /** @param  array<string, string>  $variaveis */
    public static function renderizar(string $template, array $variaveis): string
    {
        $substituicoes = [];
        foreach ($variaveis as $nome => $valor) {
            $substituicoes['{'.$nome.'}'] = (string) $valor;
        }

        return strtr($template, $substituicoes);
    }

    /**
     * Valores na ordem das variáveis do tipo: é o mapeamento para os parâmetros posicionais da Meta.
     *
     * @param  array<string, string>  $variaveis
     * @return list<string>
     */
    public static function parametrosOrdenados(TipoNotificacao $tipo, array $variaveis): array
    {
        return array_map(fn (string $nome) => (string) ($variaveis[$nome] ?? ''), array_keys($tipo->variaveis()));
    }

    /** @return list<string> placeholders do texto que o tipo não preenche (ficariam literais na mensagem) */
    public static function variaveisDesconhecidas(TipoNotificacao $tipo, string $template): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $template, $encontradas);

        return array_values(array_diff(array_unique($encontradas[1]), array_keys($tipo->variaveis())));
    }
}
