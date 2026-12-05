<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\ContatoSite;
use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformPaginaContatoTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(?PlatformPerfil $perfil = null): User
    {
        return User::factory()->create([
            'email' => 'super-site-'.uniqid().'@test.com',
            'senha' => Hash::make('password'),
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $perfil?->id,
        ]);
    }

    public function test_lista_paginas_legais_fixas(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $slugs = collect($this->getJson('/api/platform/paginas')->assertOk()->json('data'))->pluck('slug');

        $this->assertEqualsCanonicalizing(['termos', 'privacidade'], $slugs->all());
    }

    public function test_atualiza_pagina_sanitizando_html_e_publica(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $this->putJson('/api/platform/paginas/termos', [
            'titulo' => 'Termos de uso',
            'conteudo' => '<h2>Regras</h2><p onclick="x()">Texto</p><script>alert(1)</script>',
        ])
            ->assertOk()
            ->assertJsonPath('data.publicada', true)
            ->assertJsonPath('data.conteudo', '<h2>Regras</h2><p>Texto</p>');

        $this->getJson('/api/public/paginas/termos')
            ->assertOk()
            ->assertJsonPath('data.conteudo', '<h2>Regras</h2><p>Texto</p>');
    }

    public function test_conteudo_vazio_despublica_a_pagina(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->putJson('/api/platform/paginas/privacidade', ['conteudo' => '<p>Algo</p>'])->assertOk();
        $this->putJson('/api/platform/paginas/privacidade', ['conteudo' => '<p> </p>'])
            ->assertOk()
            ->assertJsonPath('data.publicada', false);

        $this->getJson('/api/public/paginas/privacidade')->assertNotFound();
    }

    public function test_slug_invalido_retorna_404_no_painel(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->getJson('/api/platform/paginas/outra')->assertNotFound();
        $this->putJson('/api/platform/paginas/outra', ['conteudo' => 'x'])->assertNotFound();
    }

    public function test_contatos_listagem_filtro_status_e_atualizacao(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $novo = ContatoSite::query()->create([
            'nome' => 'Ana', 'email' => 'ana@x.test', 'mensagem' => 'Quero saber mais sobre o plano.',
            'status' => 'novo',
        ]);
        ContatoSite::query()->create([
            'nome' => 'Bia', 'email' => 'bia@x.test', 'mensagem' => 'Já respondida anteriormente.',
            'status' => 'respondido',
        ]);

        $this->getJson('/api/platform/contatos?status=novo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'Ana')
            ->assertJsonPath('novos', 1);

        $this->putJson("/api/platform/contatos/{$novo->id}", [
            'status' => 'lido',
            'observacao_interna' => 'Ligar amanhã.',
            'mensagem' => 'tentativa de alterar',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'lido')
            ->assertJsonPath('data.observacao_interna', 'Ligar amanhã.')
            ->assertJsonPath('data.mensagem', 'Quero saber mais sobre o plano.');

        $this->putJson("/api/platform/contatos/{$novo->id}", ['status' => 'invalido'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->deleteJson("/api/platform/contatos/{$novo->id}")->assertStatus(204);
        $this->assertSoftDeleted('contatos_site', ['id' => $novo->id]);
    }

    public function test_perfil_sem_permissao_nao_acessa_telas_do_site(): void
    {
        $perfil = PlatformPerfil::query()->create([
            'nome' => 'Só escolas',
            'permissoes' => ['instituicoes' => ['visualizar']],
        ]);
        Sanctum::actingAs($this->criarSuperAdmin($perfil));

        $this->getJson('/api/platform/faqs')->assertForbidden();
        $this->getJson('/api/platform/paginas')->assertForbidden();
        $this->getJson('/api/platform/contatos')->assertForbidden();
    }

    public function test_perfil_com_visualizar_nao_edita_pagina(): void
    {
        $perfil = PlatformPerfil::query()->create([
            'nome' => 'Leitura',
            'permissoes' => ['paginas' => ['visualizar']],
        ]);
        Sanctum::actingAs($this->criarSuperAdmin($perfil));

        $this->getJson('/api/platform/paginas')->assertOk();
        $this->putJson('/api/platform/paginas/termos', ['conteudo' => '<p>x</p>'])->assertForbidden();
    }

    public function test_configuracoes_expoem_e_salvam_email_de_destino_do_contato(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->putJson('/api/platform/configuracoes', ['contato_email_destino' => 'time@compasso.test'])
            ->assertOk()
            ->assertJsonPath('contato_email_destino', 'time@compasso.test');

        $this->putJson('/api/platform/configuracoes', ['contato_email_destino' => 'invalido'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['contato_email_destino']);
    }
}


