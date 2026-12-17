<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Models\Instituicao;

/**
 * Direitos efetivos (módulos liberados, limite de alunos e trial) de uma instituição.
 *
 * Módulo ativo = contratado no plano (ou liberado pelo trial) e não desligado pela escola.
 */
interface PlanoEntitlementResolverInterface
{
    /**
     * @return list<string>
     */
    public function catalogKeys(): array;

    /**
     * @return array<string, array{label: string, descricao: string, desativavel?: bool}>
     */
    public function catalog(): array;

    public function labelFor(string $key): ?string;

    /**
     * Módulos que a própria escola pode ligar ou desligar.
     *
     * @return list<string>
     */
    public function modulosDesativaveis(): array;

    /**
     * @return array{modulos: list<string>, modulos_contratados: list<string>, limite_alunos: int|null, em_trial: bool, notificacoes: list<string>|null, cota_whatsapp_diaria: int}
     */
    public function resolve(Instituicao $instituicao): array;

    /**
     * Chaves dos tipos de notificação incluídos no plano (null = todos, durante a gratuidade).
     *
     * @return list<string>|null
     */
    public function notificacoesPermitidas(Instituicao $instituicao): ?array;

    /** Máximo de mensagens de WhatsApp por dia (0 = nenhuma). */
    public function cotaWhatsappDiaria(Instituicao $instituicao): int;

    /**
     * Módulos ativos (contratados e não desligados pela escola).
     *
     * @return list<string>
     */
    public function modulos(Instituicao $instituicao): array;

    /**
     * @return list<string>
     */
    public function modulosContratados(Instituicao $instituicao): array;

    public function limiteAlunos(Instituicao $instituicao): ?int;

    public function permiteModulo(Instituicao $instituicao, string $modulo): bool;

    public function moduloContratado(Instituicao $instituicao, string $modulo): bool;

    /**
     * @return list<string>
     */
    public function normalizeModulos(mixed $modulos): array;
}
