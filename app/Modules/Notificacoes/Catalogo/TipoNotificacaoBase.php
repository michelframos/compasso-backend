<?php

namespace App\Modules\Notificacoes\Catalogo;

use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Notificacoes\Services\DestinatariosNotificacaoService;
use App\Modules\Pessoas\Models\Aluno;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

abstract class TipoNotificacaoBase implements TipoNotificacao
{
    public function __construct(
        protected readonly DestinatariosNotificacaoService $destinatarios,
    ) {}

    public function moduloRequerido(): ?string
    {
        return null;
    }

    public function nucleo(): bool
    {
        return false;
    }

    public function categoriaMeta(): string
    {
        return self::META_UTILITY;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_ALUNO, self::PUBLICO_RESPONSAVEIS];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_ALUNO];
    }

    public function camposComuns(): array
    {
        return $this->gatilho() === self::GATILHO_AGENDADO
            ? ['horario_envio' => 'Horário de envio']
            : [];
    }

    public function parametros(): array
    {
        return [];
    }

    public function suportaIncremental(): bool
    {
        return false;
    }

    public function paraArray(): array
    {
        return [
            'chave' => $this->chave(),
            'nome' => $this->nome(),
            'descricao' => $this->descricao(),
            'categoria' => $this->categoria(),
            'modulo_requerido' => $this->moduloRequerido(),
            'nucleo' => $this->nucleo(),
            'gatilho' => $this->gatilho(),
            'categoria_meta' => $this->categoriaMeta(),
            'publicos_permitidos' => $this->publicosPermitidos(),
            'publico_padrao' => $this->publicoPadrao(),
            'variaveis' => collect($this->variaveis())
                ->map(fn (string $descricao, string $nome) => ['nome' => $nome, 'descricao' => $descricao])
                ->values()
                ->all(),
            'campos_comuns' => collect($this->camposComuns())
                ->map(fn (string $rotulo, string $campo) => ['campo' => $campo, 'rotulo' => $rotulo])
                ->values()
                ->all(),
            'parametros' => $this->parametros(),
            'template_padrao' => $this->templatePadrao(),
            'usa_template' => $this->usaTemplate(),
        ];
    }

    /** Tipos que só controlam um comportamento (sem mensagem própria) não exibem o editor de texto. */
    public function usaTemplate(): bool
    {
        return true;
    }

    protected function parametro(ConfiguracaoNotificacao $config, string $chave): mixed
    {
        $padrao = collect($this->parametros())->firstWhere('chave', $chave)['padrao'] ?? null;

        return ($config->parametros ?? [])[$chave] ?? $padrao;
    }

    /** @return list<string> */
    protected function publico(ConfiguracaoNotificacao $config): array
    {
        $publico = array_values(array_intersect($config->publico ?: $this->publicoPadrao(), $this->publicosPermitidos()));

        return $publico ?: $this->publicoPadrao();
    }

    /** @param  array<string, string>  $variaveis */
    protected function paraAluno(ConfiguracaoNotificacao $config, Model $referencia, ?Aluno $aluno, array $variaveis = [], bool $permiteRepetir = false, ?CarbonInterface $repeteDesde = null): Envio
    {
        return Envio::sobre(
            $referencia,
            $this->destinatarios->doAluno($aluno, $this->publico($config)),
            ['aluno' => (string) ($aluno?->usuario?->nome ?? ''), ...$variaveis],
            $permiteRepetir,
            $repeteDesde,
        );
    }

    protected static function moeda(float|string|null $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }

    protected static function data(mixed $data): string
    {
        return $data ? \Carbon\Carbon::parse($data)->format('d/m/Y') : '-';
    }

    protected static function hora(mixed $hora): string
    {
        return $hora ? \Carbon\Carbon::parse($hora)->format('H:i') : '-';
    }
}
