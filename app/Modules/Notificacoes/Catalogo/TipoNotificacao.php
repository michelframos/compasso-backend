<?php

namespace App\Modules\Notificacoes\Catalogo;

/**
 * Um tipo de notificação que a escola pode incluir (uma ou várias vezes) na Central de Notificações.
 */
interface TipoNotificacao
{
    public const GATILHO_AGENDADO = 'agendado';
    public const GATILHO_EVENTO = 'evento';

    public const META_UTILITY = 'utility';
    public const META_MARKETING = 'marketing';

    public const PUBLICO_ALUNO = 'aluno';
    public const PUBLICO_RESPONSAVEIS = 'responsaveis';
    public const PUBLICO_PROFESSOR = 'professor';
    public const PUBLICO_GESTOR = 'gestor';
    public const PUBLICO_CONTATO = 'contato';

    public function chave(): string;

    public function nome(): string;

    public function descricao(): string;

    /** financeiro, academico, comercial, eventos, instrumentos ou interno. */
    public function categoria(): string;

    /** Módulo do plano exigido para o tipo aparecer no catálogo (null = sempre disponível). */
    public function moduloRequerido(): ?string;

    /** Faz parte do conjunto básico sugerido para qualquer plano (atalho "Marcar núcleo" na Plataforma). */
    public function nucleo(): bool;

    /** @return self::GATILHO_* */
    public function gatilho(): string;

    /** Categoria de template na API oficial da Meta (define custo e regras de envio). */
    public function categoriaMeta(): string;

    /** @return list<string> */
    public function publicosPermitidos(): array;

    /** @return list<string> */
    public function publicoPadrao(): array;

    /**
     * Variáveis do template, na ordem em que viram parâmetros posicionais ({{1}}, {{2}}...) na Meta.
     *
     * @return array<string, string> nome => descrição
     */
    public function variaveis(): array;

    /**
     * Campos comuns (colunas de configuracoes_notificacoes) usados pelo tipo, com o rótulo exibido.
     *
     * @return array<string, string>
     */
    public function camposComuns(): array;

    /**
     * Parâmetros específicos do tipo, guardados em configuracoes_notificacoes.parametros.
     *
     * @return list<array{chave: string, rotulo: string, tipo: string, padrao: mixed, min?: int|float, ajuda?: string}>
     */
    public function parametros(): array;

    public function templatePadrao(): string;

    /** @return array<string, string> valores fictícios para a pré-visualização */
    public function exemplo(): array;

    /** @return array<string, mixed> */
    public function paraArray(): array;
}
