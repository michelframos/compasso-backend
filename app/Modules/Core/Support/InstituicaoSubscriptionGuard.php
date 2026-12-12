<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\Instituicao;
use App\Modules\Pessoas\Models\Aluno;

class InstituicaoSubscriptionGuard
{
    public function __construct(
        private readonly PlatformSettings $settings,
    ) {}

    public function isBlocked(Instituicao $instituicao): bool
    {
        return $this->check($instituicao) !== null;
    }

    /**
     * @return array{message: string, code: string, trial_ends_at: ?string}|null
     */
    public function check(Instituicao $instituicao): ?array
    {
        if ($instituicao->status === Instituicao::STATUS_SUSPENSO) {
            return $this->blockedResponse(
                'Esta instituição está suspensa. Entre em contato com o suporte.',
                'institution_suspended',
                $instituicao,
            );
        }

        if ($instituicao->assinatura_status === Instituicao::ASSINATURA_CANCELED) {
            return $this->blockedResponse(
                'A assinatura desta instituição foi cancelada.',
                'subscription_canceled',
                $instituicao,
            );
        }

        if ($this->gratuidadeEsgotadaSemPlanoAtivo($instituicao)) {
            return $this->blockedResponse(
                'A gratuidade esgotou (prazo e limite de alunos). Regularize a assinatura para continuar.',
                'subscription_inactive',
                $instituicao,
            );
        }

        return null;
    }

    /**
     * Assinatura paga só é exigida quando o trial por dias E o teto de alunos
     * gratuitos foram atingidos juntos (sem plano active/past_due).
     */
    private function gratuidadeEsgotadaSemPlanoAtivo(Instituicao $instituicao): bool
    {
        if ($this->temPlanoPago($instituicao)) {
            return false;
        }

        if (! $this->trialExpirado($instituicao)) {
            return false;
        }

        return $this->contarAlunos($instituicao) >= $this->settings->maxAlunosSemPlanoPago();
    }

    public function temPlanoPago(Instituicao $instituicao): bool
    {
        return in_array($instituicao->assinatura_status, [
            Instituicao::ASSINATURA_ACTIVE,
            Instituicao::ASSINATURA_PAST_DUE,
        ], true);
    }

    /**
     * Ainda na gratuidade: sem plano pago e ainda não atingiu (dias expirados E alunos >= N).
     */
    public function emGratuidade(Instituicao $instituicao): bool
    {
        if ($this->temPlanoPago($instituicao)) {
            return false;
        }

        if ($instituicao->assinatura_status === Instituicao::ASSINATURA_CANCELED) {
            return false;
        }

        if ($instituicao->status === Instituicao::STATUS_SUSPENSO) {
            return false;
        }

        return ! $this->gratuidadeEsgotadaSemPlanoAtivo($instituicao);
    }

    public function emTrial(Instituicao $instituicao): bool
    {
        return $instituicao->assinatura_status === Instituicao::ASSINATURA_TRIALING
            && $instituicao->trial_ends_at !== null
            && $instituicao->trial_ends_at->isFuture();
    }

    public function trialExpirado(Instituicao $instituicao): bool
    {
        return $instituicao->trial_ends_at !== null
            && $instituicao->trial_ends_at->isPast();
    }

    public function contarAlunos(Instituicao $instituicao): int
    {
        return (int) Aluno::query()
            ->withoutGlobalScopes()
            ->where('id_instituicao', $instituicao->id)
            ->count();
    }

    /**
     * @return array{message: string, code: string, trial_ends_at: ?string}
     */
    private function blockedResponse(string $message, string $code, Instituicao $instituicao): array
    {
        return [
            'message' => $message,
            'code' => $code,
            'trial_ends_at' => $instituicao->trial_ends_at?->toIso8601String(),
        ];
    }
}
