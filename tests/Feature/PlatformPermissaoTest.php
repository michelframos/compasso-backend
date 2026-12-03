<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformPermissaoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, list<string>>|null  $permissoes  null = sem perfil (acesso total)
     */
    private function logarCom(?array $permissoes): User
    {
        $perfilId = null;
        if ($permissoes !== null) {
            $perfilId = PlatformPerfil::query()->create([
                'nome' => 'Perfil '.uniqid(),
                'permissoes' => $permissoes,
            ])->id;
        }

        $user = User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => true,
            'id_platform_perfil' => $perfilId,
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function planoPayload(): array
    {
        return [
            'nome' => 'Plano Teste',
            'slug' => 'plano-teste',
            'preco_mensal' => 99,
            'ativo' => true,
        ];
    }

    public function test_usuario_sem_perfil_acessa_tudo(): void
    {
        $this->logarCom(null);

        $this->getJson('/api/platform/planos')->assertOk();
        $this->getJson('/api/platform/depoimentos')->assertOk();
        $this->getJson('/api/platform/usuarios')->assertOk();
        $this->getJson('/api/platform/perfis')->assertOk();
    }

    public function test_apenas_visualizar_permite_get_e_bloqueia_escrita(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar']]);

        $this->getJson('/api/platform/depoimentos')->assertOk();

        $this->postJson('/api/platform/depoimentos', [])
            ->assertForbidden()
            ->assertJsonPath('code', 'sem_permissao_platform');
        $this->putJson('/api/platform/depoimentos/1', [])->assertForbidden();
        $this->deleteJson('/api/platform/depoimentos/1')->assertForbidden();
        $this->postJson('/api/platform/depoimentos/1/aprovar')->assertForbidden();
    }

    public function test_criar_libera_somente_o_post_de_criacao(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar', 'criar']]);

        // 422 = passou pelo middleware e caiu na validação.
        $this->postJson('/api/platform/depoimentos', [])->assertUnprocessable();

        $this->putJson('/api/platform/depoimentos/1', [])->assertForbidden();
        $this->deleteJson('/api/platform/depoimentos/1')->assertForbidden();
        $this->postJson('/api/platform/depoimentos/1/aprovar')->assertForbidden();
    }

    public function test_editar_libera_put_e_acoes_mas_nao_criar_nem_excluir(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar', 'editar']]);

        // 404 = passou pelo middleware e não encontrou o registro.
        $this->putJson('/api/platform/depoimentos/999999', [])->assertNotFound();
        $this->postJson('/api/platform/depoimentos/999999/aprovar')->assertNotFound();

        $this->postJson('/api/platform/depoimentos', [])->assertForbidden();
        $this->deleteJson('/api/platform/depoimentos/1')->assertForbidden();
    }

    public function test_excluir_libera_somente_delete(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar', 'excluir']]);

        $this->deleteJson('/api/platform/depoimentos/999999')->assertNotFound();

        $this->postJson('/api/platform/depoimentos', [])->assertForbidden();
        $this->putJson('/api/platform/depoimentos/1', [])->assertForbidden();
        $this->postJson('/api/platform/depoimentos/1/ocultar')->assertForbidden();
    }

    public function test_tela_sem_permissao_retorna_403_em_todas_as_acoes(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar']]);

        $this->getJson('/api/platform/planos')->assertForbidden()->assertJsonPath('code', 'sem_permissao_platform');
        $this->getJson('/api/platform/instituicoes')->assertForbidden();
        $this->getJson('/api/platform/instituicoes/1/usuarios')->assertForbidden();
        $this->postJson('/api/platform/instituicoes/1/impersonate')->assertForbidden();
        $this->getJson('/api/platform/modulos')->assertForbidden();
        $this->getJson('/api/platform/solicitacoes')->assertForbidden();
        $this->getJson('/api/platform/configuracoes')->assertForbidden();
        $this->putJson('/api/platform/configuracoes', [])->assertForbidden();
        $this->postJson('/api/platform/configuracoes/billing/testar')->assertForbidden();
        $this->getJson('/api/platform/usuarios')->assertForbidden();
        $this->getJson('/api/platform/perfis')->assertForbidden();
    }

    public function test_usuarios_e_perfis_respeitam_permissoes_da_propria_tela(): void
    {
        $this->logarCom(['usuarios' => ['visualizar'], 'perfis' => ['visualizar']]);

        $this->getJson('/api/platform/usuarios')->assertOk();
        $this->getJson('/api/platform/perfis')->assertOk();
        $this->getJson('/api/platform/perfis/telas')->assertOk();

        $this->postJson('/api/platform/usuarios', [])->assertForbidden();
        $this->postJson('/api/platform/perfis', [])->assertForbidden();
        $this->postJson('/api/platform/usuarios/1/desativar')->assertForbidden();
    }

    public function test_platform_config_e_login_expoem_permissoes_efetivas(): void
    {
        $this->logarCom(['depoimentos' => ['visualizar', 'editar']]);

        $this->getJson('/api/platform/config')->assertOk();

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.platform_permissoes.depoimentos', ['visualizar', 'editar'])
            ->assertJsonPath('data.is_super_admin', true);
    }

    public function test_sem_perfil_expoe_acesso_total(): void
    {
        $this->logarCom(null);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.platform_permissoes', '*');
    }

    public function test_usuario_comum_de_escola_continua_sem_acesso(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_super_admin' => false]));

        $this->getJson('/api/platform/planos')->assertForbidden()
            ->assertJsonPath('message', 'Acesso restrito à plataforma.');
    }
}
