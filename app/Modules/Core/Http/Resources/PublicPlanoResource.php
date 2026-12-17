<?php

namespace App\Modules\Core\Http\Resources;

use App\Modules\Core\Contracts\PlanoEntitlementResolverInterface;
use App\Modules\Notificacoes\Catalogo\CatalogoTiposNotificacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPlanoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'preco' => (float) $this->preco_mensal,
            'preco_anual' => $this->preco_anual !== null ? (float) $this->preco_anual : null,
            'limite_alunos' => $this->limite_alunos,
            'modulos' => array_values($this->modulos ?? []),
            'notificacoes' => $this->notificacoesIncluidas(),
            'cota_whatsapp_diaria' => $this->cotaWhatsappDiaria(),
            'features' => $this->featuresFromCadastro(),
            'destaque' => (bool) $this->destaque,
        ];
    }

    /**
     * @return list<string>
     */
    private function featuresFromCadastro(): array
    {
        $limite = $this->limite_alunos;
        $features = [
            $limite === null
                ? 'Alunos ilimitados'
                : "Até {$limite} alunos",
        ];

        $resolver = app(PlanoEntitlementResolverInterface::class);
        foreach ($resolver->normalizeModulos($this->modulos) as $key) {
            $label = $resolver->labelFor($key);
            if ($label !== null && ! in_array($label, $features, true)) {
                $features[] = $label;
            }
        }

        $totalNotificacoes = count($this->notificacoesIncluidas());
        if ($totalNotificacoes > 0) {
            $features[] = $totalNotificacoes === 1
                ? '1 notificação automática por WhatsApp'
                : "{$totalNotificacoes} notificações automáticas por WhatsApp";
            $features[] = 'Até '.number_format($this->cotaWhatsappDiaria(), 0, ',', '.').' mensagens de WhatsApp por dia';
        }

        $descricao = trim((string) $this->descricao);
        if ($descricao === '') {
            return $features;
        }

        $parts = preg_split('/\r\n|\n|\r|•|;/', $descricao) ?: [];
        foreach ($parts as $part) {
            $part = trim($part, " \t-");
            if ($part !== '' && ! in_array($part, $features, true)) {
                $features[] = $part;
            }
        }

        return $features;
    }

    /** @return list<array{chave: string, nome: string, categoria: string, categoria_rotulo: string}> */
    private function notificacoesIncluidas(): array
    {
        return app(CatalogoTiposNotificacao::class)->resumoDe(
            array_map('strval', $this->notificacoes ?? []),
            array_map('strval', $this->modulos ?? []),
        );
    }

    private function cotaWhatsappDiaria(): int
    {
        return $this->cota_whatsapp_diaria ?? (int) config('services.whatsapp.cota_diaria', 1000);
    }
}
