<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

/**
 * Não envia mensagem própria: controla se os avisos de turma escritos pelos professores também saem por WhatsApp.
 * Sem nenhuma notificação deste tipo incluída o WhatsApp segue liberado; incluída e inativa, os avisos saem só por e-mail.
 */
class AvisoTurma extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'aviso_turma';
    }

    public function nucleo(): bool
    {
        return true;
    }

    public function nome(): string
    {
        return 'Avisos de turma por WhatsApp';
    }

    public function descricao(): string
    {
        return 'Permite que os avisos escritos pelos professores para a turma também sejam enviados por WhatsApp. Inativa, os avisos saem só por e-mail.';
    }

    public function categoria(): string
    {
        return 'academico';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function variaveis(): array
    {
        return [];
    }

    public function templatePadrao(): string
    {
        return '';
    }

    public function exemplo(): array
    {
        return [];
    }

    public function usaTemplate(): bool
    {
        return false;
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        return [];
    }
}
