<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Período de trial padrão (dias)
    |--------------------------------------------------------------------------
    |
    | Usado ao cadastrar escolas sem trial customizado no painel platform.
    |
    */

    'default_trial_days' => (int) env('PLATFORM_DEFAULT_TRIAL_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Máximo de alunos sem plano pago
    |--------------------------------------------------------------------------
    |
    | Teto de alunos na gratuidade. A assinatura paga só é exigida no acesso
    | quando os dias de trial E este número forem atingidos juntos.
    |
    */

    'max_alunos_sem_plano_pago' => (int) env('PLATFORM_MAX_ALUNOS_SEM_PLANO_PAGO', 30),

    /*
    |--------------------------------------------------------------------------
    | Mensagens de WhatsApp por dia na gratuidade
    |--------------------------------------------------------------------------
    |
    | Nos planos pagos a cota vem de planos_assinatura.cota_whatsapp_diaria
    | (vazio = services.whatsapp.cota_diaria).
    |
    */

    'cota_whatsapp_gratuidade' => (int) env('PLATFORM_COTA_WHATSAPP_GRATUIDADE', 100),

    /*
    |--------------------------------------------------------------------------
    | Módulos do app (entitlements por plano)
    |--------------------------------------------------------------------------
    |
    | Catálogo fixo de features opcionais. Chaves salvas em planos_assinatura.modulos.
    | Recursos core (dashboard, agenda, alunos, acadêmico, config) ficam sempre liberados.
    | `desativavel` => a própria escola pode desligar o módulo (instituicoes.modulos_desativados).
    |
    */

    'modulos_app' => [
        'leads' => [
            'label' => 'Leads',
            'descricao' => 'Captação e acompanhamento comercial',
        ],
        'financeiro' => [
            'label' => 'Financeiro',
            'descricao' => 'Contas, PIX estático, contratos e mensalidades',
        ],
        'espetaculos' => [
            'label' => 'Espetáculos',
            'descricao' => 'Espetáculos e apresentações',
        ],
        'bilheteria' => [
            'label' => 'Bilheteria',
            'descricao' => 'Ingressos, venda, cupons e validação por espetáculo',
        ],
        'instrumentos' => [
            'label' => 'Instrumentos',
            'descricao' => 'Inventário e empréstimos',
        ],
        'relatorios' => [
            'label' => 'Relatórios avançados',
            'descricao' => 'Relatórios financeiros, pedagógicos e comerciais',
        ],
        'avaliacoes' => [
            'label' => 'Avaliações dos alunos',
            'descricao' => 'Notas e conceitos lançados pelos professores',
            'desativavel' => true,
        ],
        'progressao' => [
            'label' => 'Progressão de nível',
            'descricao' => 'Sugestões de mudança de nível pelos professores e aprovação pela secretaria',
            'desativavel' => true,
        ],
    ],

];
