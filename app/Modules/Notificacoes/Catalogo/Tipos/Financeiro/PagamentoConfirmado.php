<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Financeiro;

use App\Modules\Financeiro\Models\ContaPagamento;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class PagamentoConfirmado extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'pagamento_confirmado';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Confirmação de pagamento';
    }

    public function descricao(): string
    {
        return 'Confirma ao cliente que o pagamento foi registrado, inclusive pagamentos online e em lote.';
    }

    public function categoria(): string
    {
        return 'financeiro';
    }

    public function moduloRequerido(): ?string
    {
        return 'financeiro';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_RESPONSAVEIS];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'valor_pago' => 'Valor pago',
            'data_pagamento' => 'Data do pagamento',
            'descricao' => 'Descrição da conta',
            'saldo' => 'Saldo que ainda falta pagar',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Recebemos o pagamento de {valor_pago} referente a {descricao}. Obrigado!';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'valor_pago' => 'R$ 250,00', 'data_pagamento' => '05/01/2027', 'descricao' => 'Mensalidade Janeiro', 'saldo' => 'R$ 0,00'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var ContaPagamento $referencia */
        $conta = $referencia->conta()->with(['aluno.usuario', 'aluno.responsaveis.usuario', 'matricula.aluno.usuario', 'matricula.aluno.responsaveis.usuario'])->first();
        if (! $conta || ! in_array($conta->tipo, ['receita', 'receber'], true)) {
            return [];
        }

        $aluno = $conta->aluno ?? $conta->matricula?->aluno;

        return [Envio::sobre($referencia, $this->destinatarios->doAluno($aluno, $this->publico($config)), [
            'aluno' => (string) ($aluno?->usuario?->nome ?? ''),
            'valor_pago' => self::moeda($referencia->valor_pago),
            'data_pagamento' => self::data($referencia->data_pagamento),
            'descricao' => (string) $conta->descricao,
            'saldo' => self::moeda(max(0, $conta->saldoDevedor())),
        ])];
    }
}
