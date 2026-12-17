<?php

namespace App\Modules\Notificacoes\Catalogo;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * O que um tipo quer enviar sobre um registro: para quem e com quais variáveis.
 * A variável {nome} é preenchida com o nome de cada destinatário quando o tipo não a define.
 */
final readonly class Envio
{
    /**
     * @param  list<Destinatario>  $destinatarios
     * @param  array<string, string>  $variaveis  sem chaves, ex.: ['valor' => 'R$ 10,00']
     * @param  bool  $permiteRepetir  eventos que podem acontecer de novo sobre o mesmo registro (ex.: aula remarcada duas vezes)
     * @param  CarbonInterface|null  $repeteDesde  envios recorrentes (ex.: aniversário a cada ano): só os disparos a partir desta data contam como repetição
     */
    public function __construct(
        public string $referenciaType,
        public int $referenciaId,
        public array $destinatarios,
        public array $variaveis = [],
        public bool $permiteRepetir = false,
        public ?CarbonInterface $repeteDesde = null,
    ) {}

    /**
     * @param  list<Destinatario>  $destinatarios
     * @param  array<string, string>  $variaveis
     */
    public static function sobre(Model $referencia, array $destinatarios, array $variaveis = [], bool $permiteRepetir = false, ?CarbonInterface $repeteDesde = null): self
    {
        return new self($referencia::class, (int) $referencia->getKey(), $destinatarios, $variaveis, $permiteRepetir, $repeteDesde);
    }
}
