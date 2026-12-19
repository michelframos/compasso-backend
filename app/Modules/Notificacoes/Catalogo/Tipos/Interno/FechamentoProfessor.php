<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Interno;

use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use App\Modules\Relatorios\Models\FechamentoProfessor as Fechamento;
use Illuminate\Database\Eloquent\Model;

class FechamentoProfessor extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'fechamento_professor';
    }

    public function nome(): string
    {
        return 'Extrato do mês fechado (professor)';
    }

    public function descricao(): string
    {
        return 'Avisa o professor quando o extrato do mês dele é fechado, com o valor a receber.';
    }

    public function categoria(): string
    {
        return 'interno';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_PROFESSOR];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_PROFESSOR];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome do professor',
            'competencia' => 'Mês/ano do extrato',
            'valor' => 'Valor total',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, seu extrato de {competencia} foi fechado. Valor total: {valor}. Confira os detalhes no Compasso.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Carlos', 'competencia' => '12/2026', 'valor' => 'R$ 3.250,00'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Fechamento $referencia */
        $referencia->loadMissing('professor.usuario');

        return [Envio::sobre($referencia, $this->destinatarios->doProfessor($referencia->professor), [
            'competencia' => sprintf('%02d/%04d', $referencia->mes, $referencia->ano),
            'valor' => self::moeda($referencia->valor_total),
        ])];
    }
}
