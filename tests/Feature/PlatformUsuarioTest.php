<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformUsuarioTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'super-usuarios@test.com',
            'senha' => Hash::make('password'),
            'role' => 'admin',
            'is_super_admin' => true,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nome' => 'Maria Suporte',
            'email' => 'maria@compasso.local',
            'senha' => 'senha-forte-1',
        ], $overrides);
    }

    public function test_usuario_comum_nao_acessa_usuarios_do_painel(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_super_admin' => false]));

        $this->getJson('/api/platform/usuarios')->assertForbidden();
    }

    public function test_super_admin_cria_usuario_com_troca_de_senha_obrigatoria(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $perfil = PlatformPerfil::query()->create([
            'nome' => 'Suporte',
            'permissoes' => ['instituicoes' => ['visualizar']],
        ]);

        $this->postJson('/api/platform/usuarios', $this->payload(['id_platform_perfil' => $perfil->id]))
            ->assertCreated()
            ->assertJsonPath('data.email', 'maria@compasso.local')
            ->assertJsonPath('data.perfil.nome', 'Suporte')
            ->assertJsonPath('data.deve_trocar_senha', true)
            ->assertJsonPath('data.platform_ativo', true)
            ->assertJsonMissingPath('data.senha');

        $this->assertDatabaseHas('usuarios', [
            'email' => 'maria@compasso.local',
            'is_super_admin' => true,
            'deve_trocar_senha' => true,
            'id_platform_perfil' => $perfil->id,
        ]);
    }

    public function test_senha_e_obrigatoria_na_criacao_e_email_nao_duplica_entre_usuarios_do_painel(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());

        $this->postJson('/api/platform/usuarios', $this->payload(['senha' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('senha');

        $this->postJson('/api/platform/usuarios', $this->payload())->assertCreated();

        $this->postJson('/api/platform/usuarios', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_email_de_usuario_de_escola_nao_bloqueia_usuario_do_painel(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        User::factory()->create(['email' => 'maria@compasso.local', 'role' => 'admin', 'is_super_admin' => false]);

        $this->postJson('/api/platform/usuarios', $this->payload())->assertCreated();
    }

    public function test_lista_apenas_usuarios_do_painel_com_busca(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $this->criarSuperAdmin(['email' => 'ana@painel.com', 'nome' => 'Ana Painel']);
        User::factory()->create(['nome' => 'Ana Escola', 'role' => 'admin', 'is_super_admin' => false]);

        $this->getJson('/api/platform/usuarios?search=Ana')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'ana@painel.com');
    }

    public function test_atualiza_usuario_e_nova_senha_exige_troca(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $alvo = $this->criarSuperAdmin(['email' => 'alvo@painel.com', 'nome' => 'Alvo']);

        $this->putJson("/api/platform/usuarios/{$alvo->id}", [
            'nome' => 'Alvo Editado',
            'email' => 'alvo@painel.com',
            'senha' => 'nova-senha-123',
        ])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Alvo Editado');

        $alvo->refresh();
        $this->assertTrue($alvo->deve_trocar_senha);
        $this->assertTrue(Hash::check('nova-senha-123', $alvo->senha));
    }

    public function test_usuario_do_painel_criado_faz_login_e_precisa_trocar_senha(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $this->postJson('/api/platform/usuarios', $this->payload())->assertCreated();

        $login = $this->postJson('/api/platform/login', [
            'email' => 'maria@compasso.local',
            'password' => 'senha-forte-1',
        ])->assertOk()->assertJsonPath('data.deve_trocar_senha', true);

        $this->app['auth']->forgetGuards();

        $this->withToken($login->json('token'))
            ->getJson('/api/platform/planos')
            ->assertForbidden()
            ->assertJsonPath('code', 'troca_senha_obrigatoria');
    }

    public function test_usuario_desativado_nao_faz_login_e_perde_tokens(): void
    {
        $ator = $this->criarSuperAdmin();
        $alvo = $this->criarSuperAdmin(['email' => 'alvo@painel.com']);
        $alvo->createToken('auth_token');

        Sanctum::actingAs($ator);

        $this->postJson("/api/platform/usuarios/{$alvo->id}/desativar")
            ->assertOk()
            ->assertJsonPath('data.platform_ativo', false);

        $this->assertSame(0, $alvo->tokens()->count());

        $this->postJson('/api/platform/login', ['email' => 'alvo@painel.com', 'password' => 'password'])
            ->assertUnauthorized();

        $this->postJson("/api/platform/usuarios/{$alvo->id}/ativar")
            ->assertOk()
            ->assertJsonPath('data.platform_ativo', true);

        $this->postJson('/api/platform/login', ['email' => 'alvo@painel.com', 'password' => 'password'])
            ->assertOk();
    }

    public function test_nao_exclui_nem_desativa_a_si_mesmo(): void
    {
        $ator = $this->criarSuperAdmin();
        $this->criarSuperAdmin(['email' => 'outro@painel.com']);
        Sanctum::actingAs($ator);

        $this->deleteJson("/api/platform/usuarios/{$ator->id}")->assertUnprocessable();
        $this->postJson("/api/platform/usuarios/{$ator->id}/desativar")->assertUnprocessable();

        $this->assertDatabaseHas('usuarios', ['id' => $ator->id, 'deleted_at' => null]);
    }

    public function test_nao_rebaixa_o_ultimo_usuario_com_acesso_total(): void
    {
        $perfil = PlatformPerfil::query()->create([
            'nome' => 'Suporte',
            'permissoes' => ['usuarios' => ['visualizar', 'editar']],
        ]);
        $unicoTotal = $this->criarSuperAdmin(['email' => 'total@painel.com']);
        Sanctum::actingAs($unicoTotal);

        $this->putJson("/api/platform/usuarios/{$unicoTotal->id}", [
            'nome' => $unicoTotal->nome,
            'email' => $unicoTotal->email,
            'id_platform_perfil' => $perfil->id,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('usuarios', ['id' => $unicoTotal->id, 'deleted_at' => null, 'id_platform_perfil' => null]);
    }

    public function test_usuario_sem_acesso_total_nao_escala_privilegios(): void
    {
        $perfilGestor = PlatformPerfil::query()->create([
            'nome' => 'Gestor',
            'permissoes' => [
                'usuarios' => ['visualizar', 'criar', 'editar', 'excluir'],
                'planos' => ['visualizar'],
            ],
        ]);
        $perfilMaior = PlatformPerfil::query()->create([
            'nome' => 'Maior',
            'permissoes' => ['planos' => ['visualizar', 'editar']],
        ]);
        $perfilMenor = PlatformPerfil::query()->create([
            'nome' => 'Menor',
            'permissoes' => ['planos' => ['visualizar']],
        ]);
        $gestor = $this->criarSuperAdmin(['email' => 'gestor@painel.com', 'id_platform_perfil' => $perfilGestor->id]);
        $total = $this->criarSuperAdmin(['email' => 'total@painel.com']);
        $this->criarSuperAdmin(['email' => 'total2@painel.com']);
        Sanctum::actingAs($gestor);

        // Não concede acesso total nem perfil com permissões que não possui.
        $this->postJson('/api/platform/usuarios', $this->payload())->assertForbidden();
        $this->postJson('/api/platform/usuarios', $this->payload(['id_platform_perfil' => $perfilMaior->id]))
            ->assertForbidden();

        // Perfil contido nas próprias permissões é permitido.
        $this->postJson('/api/platform/usuarios', $this->payload(['id_platform_perfil' => $perfilMenor->id]))
            ->assertCreated();

        // Não gerencia usuário com acesso total.
        $this->deleteJson("/api/platform/usuarios/{$total->id}")->assertForbidden();
        $this->postJson("/api/platform/usuarios/{$total->id}/desativar")->assertForbidden();
        $this->putJson("/api/platform/usuarios/{$total->id}", [
            'nome' => 'X',
            'email' => $total->email,
            'id_platform_perfil' => $perfilMenor->id,
        ])->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $total->id, 'deleted_at' => null, 'id_platform_perfil' => null]);
    }

    public function test_exclui_usuario_do_painel(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $alvo = $this->criarSuperAdmin(['email' => 'alvo@painel.com']);

        $this->deleteJson("/api/platform/usuarios/{$alvo->id}")->assertNoContent();

        $this->assertSoftDeleted('usuarios', ['id' => $alvo->id]);
    }

    public function test_usuario_de_escola_nao_e_gerenciado_por_este_endpoint(): void
    {
        Sanctum::actingAs($this->criarSuperAdmin());
        $escola = User::factory()->create(['role' => 'admin', 'is_super_admin' => false]);

        $this->getJson("/api/platform/usuarios/{$escola->id}")->assertNotFound();
    }
}
