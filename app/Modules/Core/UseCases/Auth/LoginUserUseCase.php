<?php

namespace App\Modules\Core\UseCases\Auth;

use App\Modules\Core\Domain\ValueObjects\Cnpj;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Models\InstituicaoUsuario;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\InstituicaoActivationService;
use App\Modules\Core\Support\InstituicaoSubscriptionGuard;
use App\Modules\Core\Support\InstituicaoTokenService;
use App\Modules\Core\UseCases\Instituicao\ListUserInstituicoesUseCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class LoginUserUseCase
{
    public function __construct(
        private readonly InstituicaoTokenService $tokenService,
        private readonly ListUserInstituicoesUseCase $listInstituicoes,
        private readonly InstituicaoSubscriptionGuard $subscriptionGuard,
        private readonly InstituicaoActivationService $activation,
    ) {}

    /**
     * A instituição é identificada pelo CNPJ ou, alternativamente, pelo slug.
     *
     * @return array<string, mixed>|null
     */
    public function execute(
        string $email,
        string $password,
        ?string $tenantCnpj = null,
        ?string $tenantSlug = null,
        ?string $activationCode = null,
        bool $regularizacao = false,
    ): ?array {
        $authenticatedUsers = $this->findAuthenticatedUsers($email, $password);

        if ($authenticatedUsers->isEmpty()) {
            return null;
        }

        $instituicao = $this->findInstituicao($tenantCnpj, $tenantSlug);

        if ($instituicao === null) {
            return ['not_found' => true];
        }

        $user = $this->resolveUserLinkedToInstituicao($authenticatedUsers, $instituicao->id);

        if ($user === null) {
            return ['forbidden' => true];
        }

        if ($instituicao->aguardandoAtivacao()) {
            if (! filled($activationCode)) {
                return ['activation_required' => true];
            }

            if (! $this->activation->codigoValido($instituicao, $activationCode)) {
                return ['activation_invalid' => true];
            }

            $this->activation->ativar($instituicao);
        }

        $blocked = $this->subscriptionGuard->check($instituicao);
        if ($blocked !== null) {
            if (
                $regularizacao
                && $blocked['code'] !== 'institution_suspended'
                && $this->ehAdminDaInstituicao($user, $instituicao->id)
            ) {
                // Sessão restrita: só permite regularizar a assinatura (ver RestringirTokenRegularizacao).
                $token = $this->tokenService->create(
                    $user,
                    $instituicao,
                    'assinatura_regularizacao',
                    ['assinatura:regularizar'],
                    now()->addHours(24),
                )->plainTextToken;

                Log::info('Token de regularização de assinatura emitido.', [
                    'id_instituicao' => $instituicao->id,
                    'id_usuario' => $user->id,
                    'codigo' => $blocked['code'],
                ]);

                return [
                    'regularizacao' => true,
                    'user' => $user,
                    'token' => $token,
                    'tenant' => $instituicao,
                    'tenants' => collect([$instituicao]),
                ];
            }

            return ['subscription_blocked' => true, 'details' => $blocked];
        }

        return [
            'user' => $user,
            'token' => $this->tokenService->create($user, $instituicao)->plainTextToken,
            'tenant' => $instituicao,
            'tenants' => $this->listInstituicoes->execute($user),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function findAuthenticatedUsers(string $email, string $password): Collection
    {
        return User::query()
            ->where('email', $email)
            ->get()
            ->filter(fn (User $user): bool => Hash::check($password, $user->senha))
            ->values();
    }

    private function findInstituicao(?string $tenantCnpj, ?string $tenantSlug): ?Instituicao
    {
        $cnpj = Cnpj::normalize($tenantCnpj);

        if ($cnpj !== null) {
            return Instituicao::query()->where('cnpj', $cnpj)->first();
        }

        if (filled($tenantSlug)) {
            return Instituicao::query()->where('slug', $tenantSlug)->first();
        }

        return null;
    }

    private function ehAdminDaInstituicao(User $user, int $instituicaoId): bool
    {
        return InstituicaoUsuario::query()
            ->where('id_instituicao', $instituicaoId)
            ->where('id_usuario', $user->id)
            ->where('role', 'admin')
            ->where('status', InstituicaoUsuario::STATUS_ATIVO)
            ->exists();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function resolveUserLinkedToInstituicao(Collection $users, int $instituicaoId): ?User
    {
        foreach ($users as $user) {
            $pertence = InstituicaoUsuario::query()
                ->where('id_instituicao', $instituicaoId)
                ->where('id_usuario', $user->id)
                ->where('status', InstituicaoUsuario::STATUS_ATIVO)
                ->exists();

            if ($pertence) {
                return $user;
            }
        }

        return null;
    }
}
