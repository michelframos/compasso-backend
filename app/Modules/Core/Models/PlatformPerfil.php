<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformPerfil extends Model
{
    public const PERMISSAO_VISUALIZAR = 'visualizar';

    public const PERMISSAO_CRIAR = 'criar';

    public const PERMISSAO_EDITAR = 'editar';

    public const PERMISSAO_EXCLUIR = 'excluir';

    public const PERMISSOES = [
        self::PERMISSAO_VISUALIZAR,
        self::PERMISSAO_CRIAR,
        self::PERMISSAO_EDITAR,
        self::PERMISSAO_EXCLUIR,
    ];

    /** Telas do painel controláveis por perfil (chave => rótulo). */
    public const TELAS = [
        'instituicoes' => 'Escolas',
        'planos' => 'Planos',
        'cupons' => 'Cupons',
        'depoimentos' => 'Depoimentos',
        'modulos' => 'Módulos',
        'faqs' => 'Perguntas frequentes',
        'paginas' => 'Termos e privacidade',
        'contatos' => 'Contatos do site',
        'solicitacoes' => 'Solicitações',
        'configuracoes' => 'Configurações',
        'usuarios' => 'Usuários',
        'perfis' => 'Perfis',
    ];

    protected $table = 'platform_perfis';

    protected $fillable = [
        'nome',
        'descricao',
        'permissoes',
    ];

    protected function casts(): array
    {
        return [
            'permissoes' => 'array',
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'id_platform_perfil');
    }

    /**
     * Mapa normalizado tela => lista de permissões (somente telas com ao menos uma).
     *
     * @return array<string, list<string>>
     */
    public function permissoesEfetivas(): array
    {
        return self::normalizar($this->permissoes ?? []);
    }

    public function permite(string $tela, string $permissao): bool
    {
        return in_array($permissao, $this->permissoesEfetivas()[$tela] ?? [], true);
    }

    /**
     * @param  array<string, mixed>  $matriz
     * @return array<string, list<string>>
     */
    public static function normalizar(array $matriz): array
    {
        $resultado = [];

        foreach (self::TELAS as $tela => $_) {
            $marcadas = $matriz[$tela] ?? [];
            if (! is_array($marcadas)) {
                continue;
            }

            $validas = array_values(array_filter(
                self::PERMISSOES,
                fn (string $permissao): bool => in_array($permissao, $marcadas, true),
            ));

            if ($validas !== []) {
                $resultado[$tela] = $validas;
            }
        }

        return $resultado;
    }
}
