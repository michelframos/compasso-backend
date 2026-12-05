<?php

namespace Tests\Unit;

use App\Modules\Core\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new HtmlSanitizer;
    }

    public function test_mantem_formatacao_permitida(): void
    {
        $html = '<h2>Título</h2><p>Texto <strong>forte</strong> e <em>ênfase</em>.</p><ul><li>Item</li></ul>';

        $this->assertSame($html, $this->sanitizer->sanitize($html));
    }

    public function test_remove_script_e_conteudo(): void
    {
        $saida = $this->sanitizer->sanitize('<p>Olá</p><script>alert(1)</script>');

        $this->assertSame('<p>Olá</p>', $saida);
        $this->assertStringNotContainsString('alert', $saida);
    }

    public function test_remove_atributos_de_evento_e_estilo(): void
    {
        $saida = $this->sanitizer->sanitize('<p onclick="x()" style="color:red" class="a">Oi</p>');

        $this->assertSame('<p>Oi</p>', $saida);
    }

    public function test_bloqueia_urls_perigosas(): void
    {
        $saida = $this->sanitizer->sanitize('<a href="javascript:alert(1)">x</a><a href="jav&#x09;ascript:alert(1)">y</a>');

        $this->assertStringNotContainsString('javascript', strtolower($saida));
        $this->assertStringNotContainsString('href', $saida);
    }

    public function test_preserva_links_seguros_e_forca_rel(): void
    {
        $saida = $this->sanitizer->sanitize('<a href="https://compasso.app" target="_blank">site</a><a href="mailto:a@b.com">mail</a>');

        $this->assertStringContainsString('href="https://compasso.app"', $saida);
        $this->assertStringContainsString('rel="noopener noreferrer"', $saida);
        $this->assertStringContainsString('href="mailto:a@b.com"', $saida);
    }

    public function test_desembrulha_tags_desconhecidas_mantendo_o_texto(): void
    {
        $this->assertSame('<p>texto</p>', $this->sanitizer->sanitize('<custom><p>texto</p></custom>'));
    }

    public function test_remove_iframe_imagem_e_comentarios(): void
    {
        $saida = $this->sanitizer->sanitize('<p>a</p><iframe src="x"></iframe><img src=x onerror=alert(1)><!-- c -->');

        $this->assertSame('<p>a</p>', $saida);
    }

    public function test_vazio_retorna_string_vazia(): void
    {
        $this->assertSame('', $this->sanitizer->sanitize(null));
        $this->assertSame('', $this->sanitizer->sanitize('   '));
    }
}
