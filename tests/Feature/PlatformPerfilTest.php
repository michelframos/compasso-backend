<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformPerfilTest extends TestCase
{
    use RefreshDatabase;

    private function logarSuperAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'is_super_admin' => true]);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nome' => 'Suporte',
            'descricao' => 'Atendimento',
            'permissoes' => [
                'instituicoes' => ['visualizar'],
                'solicitacoes' => ['visualizar', 'editar'],
            ],
        ], $overrides);
    }

    public function test_usuario_comum_nao_acessa_perfis(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_super_admin' => false]));

        $this->getJson('/api/platform/perfis')->assertForbidden();
    }

    public function test_catalogo_de_telas_e_permissoes(): void
    {
        $this->logarSuperAdmin();

        $this->getJson('/api/platform/perfis/telas')
            ->assertOk()
            ->assertJsonPath('permissoes', ['visualizar', 'criar', 'editar', 'excluir'])
            ->assertJsonCount(12, 'telas')
            ->assertJsonPath('telas.0.chave', 'instituicoes');
    }

    public function test_cria_lista_atualiza_e_exclui_perfil(): void
    {
        $this->logarSuperAdmin();

        $id = $this->postJson('/api/platform/perfis', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Suporte')
            ->assertJsonPath('data.permissoes.solicitacoes', ['visualizar', 'editar'])
            ->assertJsonPath('data.usuarios_count', 0)
            ->json('data.id');

        $this->getJson('/api/platform/perfis')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->putJson("/api/platform/perfis/{$id}", $this->payload([
            'nome' => 'Financeiro',
            'permissoes' => ['planos' => ['visualizar', 'criar', 'editar', 'excluir']],
        ]))
            ->assertOk()
            ->assertJsonPath('data.nome', 'Financeiro')
            ->assertJsonPath('data.permissoes.planos', ['visualizar', 'criar', 'editar', 'excluir']);

        $this->getJson("/api/platform/perfis/{$id}")->assertOk()->assertJsonPath('data.nome', 'Financeiro');

        $this->deleteJson("/api/platform/perfis/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('platform_perfis', ['id' => $id]);
    }

    public function test_nome_do_perfil_e_unico(): void
    {
        $this->logarSuperAdmin();
        $this->postJson('/api/platform/perfis', $this->payload())->assertCreated();

        $this->postJson('/api/platform/perfis', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nome');
    }

    public function test_perfil_em_uso_nao_pode_ser_excluido(): void
    {
        $this->logarSuperAdmin();
        $perfil = PlatformPerfil::query()->create($this->payload());
        User::factory()->create(['role' => 'admin', 'is_super_admin' => true, 'id_platform_perfil' => $perfil->id]);

        $this->deleteJson("/api/platform/perfis/{$perfil->id}")->assertStatus(409);

        $this->assertDatabaseHas('platform_perfis', ['id' => $perfil->id]);
    }

    public function test_matriz_invalida_retorna_422(): void
    {
        $this->logarSuperAdmin();

        $this->postJson('/api/platform/perfis', $this->payload(['permissoes' => ['telaInexistente' => ['visualizar']]]))
            ->assertUnprocessable();

        $this->postJson('/api/platform/perfis', $this->payload(['permissoes' => ['planos' => ['voar']]]))
            ->assertUnprocessable();

        $this->postJson('/api/platform/perfis', $this->payload(['permissoes' => ['planos' => 'visualizar']]))
            ->assertUnprocessable();
    }

    public function test_perfil_sem_acesso_total_nao_concede_permissoes_que_nao_possui(): void
    {
        $perfilGestor = PlatformPerfil::query()->create([
            'nome' => 'Gestor',
            'permissoes' => [
                'perfis' => ['visualizar', 'criar', 'editar'],
                'planos' => ['visualizar'],
            ],
        ]);
        $gestor = User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $perfilGestor->id,
        ]);
        $perfilMaior = PlatformPerfil::query()->create([
            'nome' => 'Maior',
            'permissoes' => ['planos' => ['visualizar', 'editar']],
        ]);
        Sanctum::actingAs($gestor);

        $this->postJson('/api/platform/perfis', $this->payload([
            'permissoes' => ['planos' => ['visualizar', 'editar']],
        ]))->assertForbidden();

        $this->putJson("/api/platform/perfis/{$perfilGestor->id}", $this->payload([
            'nome' => 'Gestor',
            'permissoes' => ['perfis' => ['visualizar'], 'planos' => ['visualizar', 'excluir']],
        ]))->assertForbidden();

        $this->putJson("/api/platform/perfis/{$perfilMaior->id}", $this->payload([
            'nome' => 'Maior',
            'permissoes' => ['planos' => ['visualizar']],
        ]))->assertForbidden();

        $this->postJson('/api/platform/perfis', $this->payload([
            'permissoes' => ['planos' => ['visualizar']],
        ]))->assertCreated();
    }

    public function test_criar_editar_ou_excluir_exigem_visualizar(): void
    {
        $this->logarSuperAdmin();

        foreach (['criar', 'editar', 'excluir'] as $permissao) {
            $this->postJson('/api/platform/perfis', $this->payload([
                'nome' => "Perfil {$permissao}",
                'permissoes' => ['planos' => [$permissao]],
            ]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('permissoes.planos');
        }
    }
}
