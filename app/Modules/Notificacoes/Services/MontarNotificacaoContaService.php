<?php

namespace App\Modules\Notificacoes\Services;

use App\Modules\Core\Domain\Notificacoes\Notificacao;
use App\Modules\Core\Domain\Notificacoes\NotificacaoConta;
use App\Modules\Core\Support\NumeroWhatsapp;
use App\Modules\Financeiro\Models\Conta;
use App\Modules\Notificacoes\Catalogo\Tipos\Financeiro\ContaAtraso;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;

/** Envio avulso de uma conta (botão "notificar" do Financeiro), usando o texto do aviso de atraso da Central. */
class MontarNotificacaoContaService
{
    public const TEMPLATE_PADRAO_ATRASO = 'Olá {nome}. Identificamos um atraso de {dias_atraso} dias na parcela de {valor} com vencimento em {vencimento}.';

    public function montar(Conta $conta, string $canal): NotificacaoConta
    {
        $conta->loadMissing(['aluno.usuario', 'aluno.responsaveis.usuario']);

        $aluno = $conta->aluno;
        $responsavel = $aluno?->responsaveis?->first();
        $usuarioDestino = $responsavel?->usuario ?? $aluno?->usuario;

        $nome = $usuarioDestino?->nome
            ?? $aluno?->usuario?->nome
            ?? 'Cliente';

        $destino = $canal === 'whatsapp'
            ? NumeroWhatsapp::formatar(
                $usuarioDestino?->whatsapp
                    ?? $usuarioDestino?->telefone
                    ?? $aluno?->usuario?->whatsapp
                    ?? $aluno?->usuario?->telefone
            )
            : ($usuarioDestino?->email ?? $aluno?->usuario?->email ?? '');

        return new NotificacaoConta(
            contaId: $conta->id,
            destinatario: $nome,
            destino: $destino ?: null,
            mensagem: $this->renderizarMensagem($conta, $nome),
        );
    }

    /** Os jobs de notificação automática identificam a conta pelo alias legado. */
    public function paraEnvio(NotificacaoConta $notificacao): Notificacao
    {
        return new Notificacao(
            destinatario: $notificacao->destinatario,
            destino: $notificacao->destino,
            mensagem: $notificacao->mensagem,
            referenciaType: \App\Models\Conta::class,
            referenciaId: $notificacao->contaId,
            assunto: 'Aviso sobre sua parcela',
            idConfiguracao: $this->configuracaoAtraso()->id,
        );
    }

    /** Prefere a notificação de atraso ativa; sem nenhuma cadastrada, cria uma inativa para registrar o histórico. */
    private function configuracaoAtraso(): ConfiguracaoNotificacao
    {
        return $this->configuracaoExistente() ?? ConfiguracaoNotificacao::create([
            'chave_tipo' => 'conta_atraso',
            'nome' => 'Aviso de atraso',
            'ativo' => false,
            'dias_antecedencia' => 1,
            'intervalo_repeticao' => 1,
            'max_repeticoes' => null,
            'publico' => [ContaAtraso::PUBLICO_RESPONSAVEIS],
            'template_mensagem' => self::TEMPLATE_PADRAO_ATRASO,
            'horario_envio' => '08:00',
        ]);
    }

    private function configuracaoExistente(): ?ConfiguracaoNotificacao
    {
        return ConfiguracaoNotificacao::query()
            ->where('chave_tipo', 'conta_atraso')
            ->orderByDesc('ativo')
            ->orderBy('id')
            ->first();
    }

    private function renderizarMensagem(Conta $conta, string $nome): string
    {
        $template = trim((string) ($this->configuracaoExistente()?->template_mensagem ?: '')) ?: self::TEMPLATE_PADRAO_ATRASO;
        $vencimento = Carbon::parse($conta->data_vencimento);
        $conta->loadMissing('pagamentos');

        return TemplateNotificacao::renderizar($template, [
            'nome' => $nome,
            'aluno' => (string) ($conta->aluno?->usuario?->nome ?? ''),
            'valor' => 'R$ '.number_format((float) $conta->saldoDevedor(), 2, ',', '.'),
            'vencimento' => $vencimento->format('d/m/Y'),
            'dias_atraso' => (string) max(0, (int) $vencimento->diffInDays(Carbon::today())),
            'descricao' => (string) $conta->descricao,
        ]);
    }
}
