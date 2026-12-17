<?php

namespace App\Modules\Core\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Porta para os módulos avisarem a Central de Notificações de que algo aconteceu.
 * O disparo roda depois do commit e nunca interrompe a ação de origem.
 */
interface DispararNotificacaoEventoPort
{
    public const PAGAMENTO_CONFIRMADO = 'pagamento_confirmado';
    public const BOAS_VINDAS_MATRICULA = 'boas_vindas_matricula';
    public const AULA_ALTERADA = 'aula_alterada';
    public const REPOSICAO_DECIDIDA = 'reposicao_decidida';
    public const JUSTIFICATIVA_DECIDIDA = 'justificativa_decidida';
    public const SOLICITACAO_AULA_DECIDIDA = 'solicitacao_aula_decidida';
    public const SOLICITACAO_PENDENTE_GESTOR = 'solicitacao_pendente_gestor';
    public const MATERIAL_PUBLICADO = 'material_publicado';
    public const AVALIACAO_REGISTRADA = 'avaliacao_registrada';
    public const CERTIFICADO_EMITIDO = 'certificado_emitido';
    public const PROGRESSAO_DECIDIDA = 'progressao_decidida';
    public const ENSAIO_AGENDADO = 'ensaio_agendado';
    public const INGRESSO_COMPRADO = 'ingresso_comprado';
    public const NOVO_LEAD_GESTOR = 'novo_lead_gestor';
    public const LEAD_BOAS_VINDAS = 'lead_boas_vindas';
    public const FECHAMENTO_PROFESSOR = 'fechamento_professor';

    /** Valores de contexto['acao'] para AULA_ALTERADA. */
    public const AULA_CANCELADA = 'cancelada';
    public const AULA_REMARCADA = 'remarcada';
    public const AULA_EXCLUIDA = 'excluida';
    public const AULA_TROCA_PROFESSOR = 'professor';

    /** @param  array<string, mixed>  $contexto */
    public function disparar(string $chaveTipo, Model $referencia, array $contexto = []): void;

    /** Se a escola tem ao menos uma notificação ativa deste tipo. */
    public function possuiAtiva(string $chaveTipo): bool;
}
