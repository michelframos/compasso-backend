<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Comercial;

use App\Modules\Comercial\Models\Lead;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class LeadBoasVindas extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'lead_boas_vindas';
    }

    public function nome(): string
    {
        return 'Resposta ao interessado';
    }

    public function descricao(): string
    {
        return 'Responde na hora quem demonstrou interesse (novo lead), confirmando a aula experimental quando houver.';
    }

    public function categoria(): string
    {
        return 'comercial';
    }

    public function moduloRequerido(): ?string
    {
        return 'leads';
    }

    public function gatilho(): string
    {
        return self::GATILHO_EVENTO;
    }

    public function publicosPermitidos(): array
    {
        return [self::PUBLICO_CONTATO];
    }

    public function publicoPadrao(): array
    {
        return [self::PUBLICO_CONTATO];
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome do interessado',
            'escola' => 'Nome da escola',
            'aula_experimental' => 'Data da aula experimental (vazio se não houver)',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! Obrigado pelo interesse na {escola}. Em breve entraremos em contato para tirar suas dúvidas.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Juliana', 'escola' => 'Escola de Música Compasso', 'aula_experimental' => '18/01/2027'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Lead $referencia */
        return [Envio::sobre($referencia, $this->destinatarios->doContato($referencia->nome, $referencia->telefone), [
            'escola' => (string) Instituicao::find(InstituicaoContext::id())?->nome,
            'aula_experimental' => $referencia->data_aula_experimental ? self::data($referencia->data_aula_experimental) : '',
        ])];
    }
}
