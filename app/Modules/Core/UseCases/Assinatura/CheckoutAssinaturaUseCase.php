<?php

namespace App\Modules\Core\UseCases\Assinatura;

use App\Modules\Core\Models\AssinaturaCobranca;
use App\Modules\Core\Models\CupomAssinatura;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\PlanoAssinatura;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BillingGatewayClient;
use App\Modules\Core\Services\BillingPayloadBuilder;
use App\Modules\Core\Services\CupomAssinaturaService;
use App\Modules\Core\Support\InstituicaoContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutAssinaturaUseCase
{
    public function __construct(
        private readonly BillingGatewayClient $gateway,
        private readonly BillingPayloadBuilder $payloads,
        private readonly CupomAssinaturaService $cupons,
    ) {}

    /**
     * @param  array{id_plano_assinatura: int, method: string, cycle: string, cupom?: ?string}  $data
     */
    public function execute(User $user, array $data): AssinaturaCobranca
    {
        $instituicaoId = InstituicaoContext::id();

        if ($instituicaoId === null) {
            throw ValidationException::withMessages([
                'tenant' => ['Informe a instituição no header X-Tenant-Slug.'],
            ]);
        }

        if (! $this->gateway->isAvailable()) {
            throw ValidationException::withMessages([
                'billing' => ['Assinatura online indisponível. Use a solicitação de plano para ativação manual.'],
            ]);
        }

        $cycle = $data['cycle'] ?? AssinaturaCobranca::CYCLE_MONTHLY;

        if (! in_array($cycle, AssinaturaCobranca::CYCLES, true)) {
            throw ValidationException::withMessages([
                'cycle' => ['Ciclo de cobrança inválido.'],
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

        if (! in_array($data['method'], AssinaturaCobranca::METODOS, true)) {
            throw ValidationException::withMessages([
                'method' => ['Método de pagamento inválido.'],
            ]);
        }

        $existente = AssinaturaCobranca::query()
            ->where('id_instituicao', $instituicaoId)
            ->whereIn('status', [...AssinaturaCobranca::STATUS_ABERTOS, ...AssinaturaCobranca::STATUS_VIGENTES])
            ->latest('id')
            ->first();

        if ($existente !== null) {
            $mensagem = match (true) {
                $existente->cancelamentoAgendado() => 'Sua assinatura foi cancelada e continua ativa até '
                    .$existente->cancela_em->format('d/m/Y').'. Você poderá contratar novamente após essa data.',
                $existente->isAberta() => 'Já existe uma assinatura aguardando pagamento para esta escola.',
                default => 'Esta escola já possui uma assinatura online ativa. Use "Mudar plano" para trocar de plano.',
            };

            throw ValidationException::withMessages(['id_plano_assinatura' => [$mensagem]]);
        }

        $instituicao = Instituicao::query()->findOrFail($instituicaoId);

        if (
            in_array($instituicao->assinatura_status, [Instituicao::ASSINATURA_ACTIVE, Instituicao::ASSINATURA_PAST_DUE], true)
            && $instituicao->id_plano_assinatura !== null
            && (int) $instituicao->id_plano_assinatura === (int) $plano->id
        ) {
            throw ValidationException::withMessages([
                'id_plano_assinatura' => ['Esta escola já está no plano '.$plano->nome.'. Use "Mudar plano" para trocar de plano.'],
            ]);
        }

        $precoBase = $instituicao->precoEfetivo($plano, $cycle);

        if ($precoBase === null) {
            throw ValidationException::withMessages([
                'cycle' => ['Este plano não possui preço anual. Escolha o ciclo mensal ou outro plano.'],
            ]);
        }

        $customer = $this->payloads->customer($instituicao, $user);

        $faltantes = array_diff_key(
            ['name' => 1, 'email' => 1, 'cpf_cnpj' => 1],
            $customer,
        );

        if ($faltantes !== []) {
            throw ValidationException::withMessages([
                'billing' => ['Complete o cadastro da escola (CNPJ, razão social/nome fantasia e e-mail) antes de assinar.'],
            ]);
        }

        $codigoCupom = trim((string) ($data['cupom'] ?? ''));

        if ($codigoCupom === '') {
            return $this->criarAssinatura($instituicao, $plano, $customer, $data['method'], $cycle, null);
        }

        // A validação trava o cupom até o fim da transação para respeitar max_usos em checkouts simultâneos.
        return DB::transaction(function () use ($codigoCupom, $plano, $instituicao, $customer, $data, $cycle): AssinaturaCobranca {
            $cupom = $this->cupons->validar($codigoCupom, $plano, $instituicao->id, bloquear: true, cycle: $cycle);

            return $this->criarAssinatura($instituicao, $plano, $customer, $data['method'], $cycle, $cupom);
        });
    }

    /**
     * @param  array<string, mixed>  $customer
     * @param  array{cupom: CupomAssinatura, preco_original: float, desconto: float, preco_final: float, duracao_meses: int|null}|null  $cupom
     */
    private function criarAssinatura(
        Instituicao $instituicao,
        PlanoAssinatura $plano,
        array $customer,
        string $method,
        string $cycle,
        ?array $cupom,
    ): AssinaturaCobranca {
        $subscriberId = BillingPayloadBuilder::subscriberId($instituicao);
        $amount = $cupom !== null
            ? $cupom['preco_final']
            : ($instituicao->precoEfetivo($plano, $cycle) ?? (float) $plano->preco_mensal);

        $descricao = 'Assinatura Compasso - plano '.$plano->nome;

        if ($cycle === AssinaturaCobranca::CYCLE_YEARLY) {
            $descricao .= ' (anual)';
        }

        if ($cupom !== null) {
            $descricao .= ' (cupom '.$cupom['cupom']->codigo.')';
        }

        $remota = $this->gateway->createSubscription([
            'subscriber_id' => $subscriberId,
            'customer_id' => $subscriberId,
            'amount' => $amount,
            'method' => $method,
            'cycle' => $cycle,
            'next_due_date' => now()->toDateString(),
            'description' => $descricao,
            'retain_on_platform' => true,
            'customer' => $customer,
        ]);

        $primeiraCobranca = $remota['next_due_date'] ?? now()->toDateString();

        $assinatura = AssinaturaCobranca::query()->create([
            'id_instituicao' => $instituicao->id,
            'id_plano_assinatura' => $plano->id,
            'id_cupom' => $cupom['cupom']->id ?? null,
            'gateway_subscription_uuid' => $remota['id'] ?? $remota['uuid'] ?? null,
            'method' => $method,
            'cycle' => $cycle,
            'amount' => $amount,
            'valor_original' => $cupom['preco_original'] ?? null,
            'valor_desconto' => $cupom['desconto'] ?? null,
            // Com duração definida, o preço cheio volta na cobrança seguinte à última com desconto.
            'desconto_ate' => $cupom !== null && $cupom['duracao_meses'] !== null
                ? Carbon::parse($primeiraCobranca)->addMonthsNoOverflow($cupom['duracao_meses'])->toDateString()
                : null,
            'status' => AssinaturaCobranca::STATUS_PENDING,
            'next_due_date' => $primeiraCobranca,
            'customer_email' => $customer['email'],
        ]);

        if ($cupom !== null) {
            $this->cupons->registrarUso($cupom['cupom'], $instituicao->id, $cupom['desconto'], idAssinaturaCobranca: $assinatura->id);
        }

        return $assinatura->load(['plano', 'cupom']);
    }
}
