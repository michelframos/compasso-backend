<?php

namespace Tests\Feature;

use App\Modules\Core\Mail\ContatoSiteMail;
use App\Modules\Core\Models\ContatoSite;
use App\Modules\Core\Models\Faq;
use App\Modules\Core\Models\PaginaSite;
use App\Modules\Core\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicConteudoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_apenas_faqs_ativos_em_ordem(): void
    {
        Faq::query()->create(['pergunta' => 'Segunda', 'resposta' => 'B', 'ordem' => 2, 'ativo' => true]);
        Faq::query()->create(['pergunta' => 'Oculta', 'resposta' => 'X', 'ordem' => 0, 'ativo' => false]);
        Faq::query()->create(['pergunta' => 'Primeira', 'resposta' => 'A', 'ordem' => 1, 'ativo' => true]);

        $this->getJson('/api/public/faqs')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.pergunta', 'Primeira')
            ->assertJsonPath('data.1.pergunta', 'Segunda')
            ->assertJsonMissingPath('data.0.ativo');
    }

    public function test_pagina_sem_conteudo_retorna_404(): void
    {
        $this->getJson('/api/public/paginas/termos')->assertNotFound();
    }

    public function test_pagina_publicada_retorna_conteudo(): void
    {
        PaginaSite::query()->updateOrCreate(
            ['slug' => 'privacidade'],
            ['titulo' => 'Política de privacidade', 'conteudo' => '<p>Texto da política.</p>'],
        );

        $this->getJson('/api/public/paginas/privacidade')
            ->assertOk()
            ->assertJsonPath('data.slug', 'privacidade')
            ->assertJsonPath('data.conteudo', '<p>Texto da política.</p>');
    }

    public function test_slug_desconhecido_retorna_404(): void
    {
        $this->getJson('/api/public/paginas/outro')->assertNotFound();
    }

    public function test_contato_valida_campos_obrigatorios(): void
    {
        $this->postJson('/api/public/contato', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nome', 'email', 'mensagem']);
    }

    public function test_contato_e_gravado_e_notifica_destinatario_configurado(): void
    {
        Mail::fake();
        app(PlatformSettings::class)->set(PlatformSettings::CONTATO_EMAIL_DESTINO, 'time@compasso.test');

        $this->postJson('/api/public/contato', [
            'nome' => 'Maria Silva',
            'email' => 'maria@escola.test',
            'telefone' => '(11) 99999-0000',
            'escola' => 'Escola Harmonia',
            'mensagem' => 'Gostaria de conhecer o sistema para minha escola.',
        ])
            ->assertCreated()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('contatos_site', [
            'email' => 'maria@escola.test',
            'status' => ContatoSite::STATUS_NOVO,
        ]);

        Mail::assertSent(ContatoSiteMail::class, fn (ContatoSiteMail $mail) => $mail->hasTo('time@compasso.test')
            && $mail->hasReplyTo('maria@escola.test'));
    }

    public function test_contato_sem_destinatario_configurado_grava_sem_enviar_email(): void
    {
        Mail::fake();

        $this->postJson('/api/public/contato', [
            'nome' => 'João',
            'email' => 'joao@escola.test',
            'mensagem' => 'Preciso de ajuda para começar.',
        ])->assertCreated();

        $this->assertDatabaseCount('contatos_site', 1);
        Mail::assertNothingSent();
    }

    public function test_honeypot_preenchido_responde_sucesso_sem_gravar(): void
    {
        Mail::fake();

        $this->postJson('/api/public/contato', [
            'nome' => 'Bot',
            'email' => 'bot@spam.test',
            'mensagem' => 'Compre agora, oferta imperdível!',
            'website' => 'http://spam.test',
        ])->assertCreated();

        $this->assertDatabaseCount('contatos_site', 0);
        Mail::assertNothingSent();
    }
}
