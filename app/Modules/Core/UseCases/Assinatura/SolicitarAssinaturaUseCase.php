<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Models\SolicitacaoAssinatura;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\CupomAssinaturaService;
use App\Modules\Core\Support\InstituicaoContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SolicitarAssinaturaUseCase
{
    public function __construct(
        private readonly CupomAssinaturaService $cupons,
    ) {}

    /**
     * @param  array{id_plano_assinatura: int, observacao?: ?string, cupom?: ?string}  $data
     */
    public function execute(User $user, array $data): SolicitacaoAssinatura
    {
        $instituicaoId = InstituicaoContext::id();

        if ($instituicaoId === null) {
            throw ValidationException::withMessages([
                'tenant' => ['Informe a instituição no header X-Tenant-Slug.'],
            ]);
        }

        $plano = PlanoAssinatura::query()
            ->whereKey($data['id_plano_assinatura'])
            ->where('ativo', true)
            ->first();

        if ($plano === null) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Plano inválido ou indisponível.'],
            ]);
        }

        $pendente = SolicitacaoAssinatura::query()
            ->where('id_instituicao', $instituicaoId)
            ->where('status', SolicitacaoAssinatura::STATUS_PENDENTE)
            ->exists();

        if ($pendente) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Já existe uma solicitação pendente para esta escola.'],
            ]);
        }

        $instituicao = Instituicao::query()->find($instituicaoId);

        if (
            $instituicao !== null
            && in_array($instituicao->assinatura_status, [Instituicao::ASSINATURA_ACTIVE, Instituicao::ASSINATURA_PAST_DUE], true)
            && $instituicao->id_plano_assinatura !== null
            && (int) $instituicao->id_plano_assinatura === (int) $plano->id
        ) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Esta escola já está no plano '.$plano->nome.'. Escolha um plano diferente para solicitar uma alteração.'],
            ]);
        }

        $codigoCupom = trim((string) ($data['cupom'] ?? ''));

        $criar = function (?array $cupom) use ($instituicaoId, $plano, $user, $data): SolicitacaoAssinatura {
            $solicitacao = SolicitacaoAssinatura::query()->create([
                'id_instituicao' => $instituicaoId,
                'id_plano_assinatura' => $plano->id,
                'id_cupom' => $cupom['cupom']->id ?? null,
                'id_usuario' => $user->id,
                'status' => SolicitacaoAssinatura::STATUS_PENDENTE,
                'observacao' => $data['observacao'] ?? null,
            ]);

            if ($cupom !== null) {
                $this->cupons->registrarUso($cupom['cupom'], $instituicaoId, $cupom['desconto'], idSolicitacao: $solicitacao->id);
            }

            return $solicitacao->load(['plano', 'cupom', 'uso']);
        };

        if ($codigoCupom === '') {
            return $criar(null);
        }

        return DB::transaction(fn () => $criar(
            $this->cupons->validar($codigoCupom, $plano, $instituicaoId, bloquear: true)
        ));
    }
}
