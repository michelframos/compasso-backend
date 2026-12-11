<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformFaqTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(): User
    {
        return User::factory()->create([
            'email' => 'super-faq@test.com',
            'senha' => Hash::make('password'),
            'role' => 'admin',
            'is_super_admin' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'pergunta' => 'Como funciona o teste grátis?',
            'resposta' => 'Você usa o sistema completo sem cartão durante o período de gratuidade.',
            'ordem' => 1,
        ], $overrides);
    }

    public function test_usuario_comum_nao_acessa_platform_faqs(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'email' => 'comum-faq@test.com',
            'senha' => Hash::make('password'),
            'role' => 'admin',
            'is_super_admin' => false,
        ]));

        $this->getJson('/api/platform/faqs')->assertForbidden();
    }

    public function test_super_admin_cria_faq_ativo_por_padrao(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->postJson('/api/platform/faqs', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.pergunta', 'Como funciona o teste grátis?')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('faqs', ['ordem' => 1, 'ativo' => true]);
    }

    public function test_validacao_exige_pergunta_e_resposta(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->postJson('/api/platform/faqs', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pergunta', 'resposta']);
    }

    public function test_super_admin_lista_filtra_atualiza_e_exclui(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $ativa = Faq::query()->create($this->payload(['pergunta' => 'Ativa', 'ativo' => true]));
        Faq::query()->create($this->payload(['pergunta' => 'Inativa', 'ativo' => false]));

        $nomes = collect($this->getJson('/api/platform/faqs?ativo=1')->json('data'))->pluck('pergunta');
        $this->assertTrue($nomes->contains('Ativa'));
        $this->assertFalse($nomes->contains('Inativa'));

        $this->putJson("/api/platform/faqs/{$ativa->id}", ['ativo' => false, 'resposta' => 'Nova resposta.'])
            ->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.resposta', 'Nova resposta.');

        $this->deleteJson("/api/platform/faqs/{$ativa->id}")->assertStatus(204);
        $this->assertSoftDeleted('faqs', ['id' => $ativa->id]);
    }
}
