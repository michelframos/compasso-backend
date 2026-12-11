<?php

namespace App\Modules\Core\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitiza HTML rico (termos/política) por allowlist de tags e atributos.
 *
 * Tags desconhecidas são "desembrulhadas" (mantém o texto); tags perigosas
 * (script, style, iframe…) são removidas com todo o conteúdo. Atributos de
 * evento (on*) e URLs com esquema perigoso (javascript:, data:…) são descartados.
 */
class HtmlSanitizer
{
    /** @var array<string, list<string>> tag => atributos permitidos */
    private const PERMITIDAS = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'code' => [], 'pre' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'target', 'rel'],
    ];

    /** @var list<string> */
    private const REMOVER = [
        'script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'form',
        'input', 'button', 'textarea', 'select', 'svg', 'math', 'noscript',
        'template', 'base', 'frame', 'frameset', 'applet', 'audio', 'video',
        'img', 'source', 'canvas',
    ];

    private const ESQUEMAS_PERMITIDOS = ['http', 'https', 'mailto', 'tel'];

    public function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $raiz = $dom->getElementsByTagName('div')->item(0);

        if (! $raiz instanceof DOMElement) {
            return '';
        }

        $this->limpar($raiz);

        $saida = '';
        foreach ($raiz->childNodes as $filho) {
            $saida .= $dom->saveHTML($filho);
        }

        return trim($saida);
    }

    private function limpar(DOMNode $no): void
    {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho instanceof DOMComment) {
                $no->removeChild($filho);

                continue;
            }

            if (! $filho instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($filho->nodeName);

            if (in_array($tag, self::REMOVER, true)) {
                $no->removeChild($filho);

                continue;
            }

            $this->limpar($filho);

            if (! array_key_exists($tag, self::PERMITIDAS)) {
                // Desembrulha: mantém o conteúdo já higienizado no lugar da tag.
                while ($filho->firstChild !== null) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);

                continue;
            }

            $this->limparAtributos($filho, $tag);
        }
    }

    private function limparAtributos(DOMElement $elemento, string $tag): void
    {
        $permitidos = self::PERMITIDAS[$tag];

        foreach (iterator_to_array($elemento->attributes) as $atributo) {
            $nome = strtolower($atributo->nodeName);

            if (! in_array($nome, $permitidos, true)) {
                $elemento->removeAttribute($atributo->nodeName);

                continue;
            }

            if ($nome === 'href' && ! $this->urlSegura($atributo->nodeValue ?? '')) {
                $elemento->removeAttribute($atributo->nodeName);
            }

            if ($nome === 'target' && $atributo->nodeValue !== '_blank') {
                $elemento->removeAttribute($atributo->nodeName);
            }
        }

        if ($tag === 'a') {
            if ($elemento->getAttribute('target') === '_blank') {
                $elemento->setAttribute('rel', 'noopener noreferrer');
            } else {
                $elemento->removeAttribute('rel');
            }
        }
    }

    private function urlSegura(string $url): bool
    {
        // Remove caracteres de controle/espaços usados para disfarçar "java\tscript:".
        $normalizada = preg_replace('/[\x00-\x20\x7F]+/u', '', $url) ?? '';

        if ($normalizada === '' || $normalizada[0] === '#' || $normalizada[0] === '/') {
            return true;
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $normalizada, $m) === 1) {
            return in_array(strtolower($m[1]), self::ESQUEMAS_PERMITIDOS, true);
        }

        // URL relativa sem esquema.
        return true;
    }
}
