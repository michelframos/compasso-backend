<?php

namespace Database\Seeders;

use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use App\Modules\Notificacoes\Catalogo\TipoNotificacao;
use Illuminate\Database\Seeder;

class PlanoAssinaturaSeeder extends Seeder
{
    public function run(): void
    {
        $todos = array_keys(config('platform.modulos_app', []));

        $tipos = app(CatalogoTiposNotificacao::class)->todos();
        $todasNotificacoes = array_keys($tipos);
        $nucleo = array_keys(array_filter($tipos, fn (TipoNotificacao $tipo) => $tipo->nucleo()));

        $planos = [
            [
                'slug' => 'basico',
                'nome' => 'Básico',
                'descricao' => 'Ideal para escolas em início de operação.',
                'preco_mensal' => 99.90,
                'preco_anual' => 999.00,
                'limite_alunos' => 80,
                'modulos' => ['leads', 'avaliacoes', 'progressao'],
                'notificacoes' => $nucleo,
                'cota_whatsapp_diaria' => 100,
                'ativo' => true,
            ],
            [
                'slug' => 'profissional',
                'nome' => 'Profissional',
                'descricao' => 'Recursos completos para escolas em crescimento.',
                'preco_mensal' => 199.90,
                'preco_anual' => 1999.00,
                'limite_alunos' => 250,
                'modulos' => ['leads', 'financeiro', 'instrumentos', 'avaliacoes', 'progressao'],
                'notificacoes' => $nucleo,
                'cota_whatsapp_diaria' => 500,
                'ativo' => true,
            ],
            [
                'slug' => 'enterprise',
                'nome' => 'Enterprise',
                'descricao' => 'Sem limite de alunos e suporte prioritário.',
                'preco_mensal' => 399.90,
                'preco_anual' => 3999.00,
                'limite_alunos' => null,
                'modulos' => $todos,
                'notificacoes' => $todasNotificacoes,
                'cota_whatsapp_diaria' => 2000,
                'ativo' => true,
            ],
        ];

        foreach ($planos as $plano) {
            PlanoAssinatura::query()->updateOrCreate(
                ['slug' => $plano['slug']],
                $plano,
            );
        }
    }
}
