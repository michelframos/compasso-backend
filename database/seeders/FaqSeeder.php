<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'pergunta' => 'Preciso de cartão de crédito para testar?',
                'resposta' => 'Não. O período de teste gratuito não exige cartão. Você cria a conta da escola e usa o sistema com acesso completo até o fim da gratuidade.',
            ],
            [
                'pergunta' => 'O Compasso serve para escolas de dança e de música?',
                'resposta' => 'Sim. O sistema foi pensado para escolas de dança e música: cursos, níveis, turmas, matrículas, frequência, financeiro, contratos e eventos.',
            ],
            [
                'pergunta' => 'Os alunos e responsáveis têm acesso ao sistema?',
                'resposta' => 'Sim. Cada aluno ou responsável acessa o portal próprio, com agenda, materiais, frequência, financeiro e certificados, inclusive pelo celular.',
            ],
            [
                'pergunta' => 'Posso mudar de plano depois?',
                'resposta' => 'Pode. Você pode fazer upgrade ou mudar de plano quando a escola crescer, direto pelo painel da assinatura.',
            ],
            [
                'pergunta' => 'Meus dados ficam separados dos de outras escolas?',
                'resposta' => 'Sim. O Compasso é multi-escola e os dados de cada instituição são isolados. Cada escola enxerga apenas as próprias informações.',
            ],
            [
                'pergunta' => 'Como funciona o suporte?',
                'resposta' => 'Você conta com a central de ajuda, com passo a passo de cada recurso, e com o formulário de contato para falar com o time.',
            ],
            [
                'pergunta' => 'A cobrança online já está disponível?',
                'resposta' => 'Ainda não. No lançamento, o financeiro trabalha com PIX estático (chave da escola) e baixa manual de pagamentos. A cobrança online — emissão de cobrança, PIX e cartão, baixa automática e lembretes automáticos — chega logo após o lançamento. Quem assinar no começo garante acesso assim que o recurso for liberado.',
            ],
        ];

        foreach ($items as $index => $item) {
            Faq::query()->updateOrCreate(
                ['pergunta' => $item['pergunta']],
                [...$item, 'ordem' => $index + 1, 'ativo' => true],
            );
        }
    }
}
