<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\CupomAssinatura;
use App\Modules\Core\Models\CupomAssinaturaUso;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Models\SolicitacaoAssinatura;
use Illuminate\Validation\ValidationException;

/**
 * Validação, cálculo de desconto e controle de uso dos cupons de assinatura.
 */
class CupomAssinaturaService
{
    /** Menor valor de cobrança aceito pelo gateway. */
    public const VALOR_MINIMO = 5.0;

    /**
     * Valida o cupom para a escola/plano e calcula o desconto.
     *
     * Use $bloquear = true dentro de uma transação para serializar a contagem de usos
     * (evita ultrapassar max_usos em checkouts simultâneos).
     *
     * @return array{
     *     cupom: CupomAssinatura,
     *     preco_original: float,
     *     desconto: float,
     *     preco_final: float,
     *     duracao_meses: int|null
     * }
     *
     * @throws ValidationException
     */
    public function validar(
        string $codigo,
        PlanoAssinatura $plano,
        int $idInstituicao,
        bool $bloquear = false,
        string $cycle = AssinaturaCobranca::CYCLE_MONTHLY,
    ): array {
        if ($this->jaPossuiAssinatura($idInstituicao)) {
            throw $this->erro('Cupons só podem ser usados na primeira assinatura da escola.');
        }

        $query = CupomAssinatura::query()->porCodigo($codigo);

        if ($bloquear) {
            $query->lockForUpdate();
        }

        $cupom = $query->first();

        if ($cupom === null) {
            throw $this->erro('Cupom inválido.');
        }

        $usos = $cupom->usos()->count();

        $mensagem = match ($cupom->situacao(usos: $usos)) {
            CupomAssinatura::SITUACAO_INATIVO => 'Este cupom não está ativo.',
            CupomAssinatura::SITUACAO_AGENDADO => 'Este cupom ainda não está em vigor (início em '.$cupom->inicia_em->format('d/m/Y').').',
            CupomAssinatura::SITUACAO_EXPIRADO => 'Este cupom expirou em '.$cupom->expira_em->format('d/m/Y').'.',
            CupomAssinatura::SITUACAO_ESGOTADO => 'Este cupom atingiu o limite de utilizações.',
            default => null,
        };

        if ($mensagem !== null) {
            throw $this->erro($mensagem);
        }

        if ($cupom->usos()->where('id_instituicao', $idInstituicao)->exists()) {
            throw $this->erro('Sua escola já utilizou este cupom.');
        }

        $instituicao = Instituicao::query()->find($idInstituicao);
        $precoOriginal = $instituicao?->precoEfetivo($plano, $cycle);

        if ($precoOriginal === null) {
            throw $this->erro(
                $cycle === AssinaturaCobranca::CYCLE_YEARLY
                    ? 'Este plano não possui preço anual para aplicar o cupom.'
                    : 'Este cupom não se aplica ao plano selecionado.'
            );
        }

        if ($precoOriginal < self::VALOR_MINIMO) {
            throw $this->erro('Este cupom não se aplica ao plano selecionado.');
        }

        $desconto = $cupom->calcularDesconto($precoOriginal);
        $precoFinal = round($precoOriginal - $desconto, 2);

        if ($precoFinal < self::VALOR_MINIMO) {
            throw $this->erro(
                'Este cupom deixaria a assinatura abaixo do valor mínimo de R$ '
                .number_format(self::VALOR_MINIMO, 2, ',', '.').'. Escolha outro plano ou cupom.'
            );
        }

        return [
            'cupom' => $cupom,
            'preco_original' => $precoOriginal,
            'desconto' => $desconto,
            'preco_final' => $precoFinal,
            'duracao_meses' => $cupom->duracao_meses,
        ];
    }

    /**
     * A escola já teve plano pago (online ou ativado manualmente), vigente ou cancelado?
     * Em trial ou com assinatura que nunca foi paga ela ainda está na primeira assinatura.
     */
    public function jaPossuiAssinatura(int $idInstituicao): bool
    {
        $instituicao = Instituicao::query()->find($idInstituicao);

        if (
            $instituicao !== null
            && (
                $instituicao->assinatura_inicia_em !== null
                || in_array($instituicao->assinatura_status, [
                    Instituicao::ASSINATURA_ACTIVE,
                    Instituicao::ASSINATURA_PAST_DUE,
                    Instituicao::ASSINATURA_CANCELED,
                ], true)
            )
        ) {
            return true;
        }

        return AssinaturaCobranca::query()
            ->where('id_instituicao', $idInstituicao)
            ->whereIn('status', AssinaturaCobranca::STATUS_VIGENTES)
            ->exists()
            || SolicitacaoAssinatura::query()
                ->where('id_instituicao', $idInstituicao)
                ->where('status', SolicitacaoAssinatura::STATUS_APROVADA)
                ->exists();
    }

    public function registrarUso(
        CupomAssinatura $cupom,
        int $idInstituicao,
        float $desconto,
        ?int $idAssinaturaCobranca = null,
        ?int $idSolicitacao = null,
    ): CupomAssinaturaUso {
        return CupomAssinaturaUso::query()->create([
            'id_cupom' => $cupom->id,
            'id_instituicao' => $idInstituicao,
            'id_assinatura_cobranca' => $idAssinaturaCobranca,
            'id_solicitacao' => $idSolicitacao,
            'valor_desconto' => $desconto,
        ]);
    }

    /** Libera o uso (assinatura que falhou ou solicitação rejeitada) para a escola poder tentar de novo. */
    public function liberarUsoDaAssinatura(int $idAssinaturaCobranca): void
    {
        CupomAssinaturaUso::query()->where('id_assinatura_cobranca', $idAssinaturaCobranca)->delete();
    }

    public function liberarUsoDaSolicitacao(int $idSolicitacao): void
    {
        CupomAssinaturaUso::query()->where('id_solicitacao', $idSolicitacao)->delete();
    }

    private function erro(string $mensagem): ValidationException
    {
        return ValidationException::withMessages(['cupom' => [$mensagem]]);
    }
}
