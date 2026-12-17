<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Comercial;

use App\Modules\Comercial\Models\Lead;
use App\Modules\Core\Models\Instituicao;
use App\Modules\Core\Support\InstituicaoContext;
use App\Modules\Notificacoes\Catalogo\Envio;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class LeadRetorno extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'lead_retorno';
    }

    public function nome(): string
    {
        return 'Retorno após aula experimental';
    }

    public function descricao(): string
    {
        return 'Procura o interessado alguns dias depois da aula experimental, enquanto ele ainda não se matriculou.';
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
        return self::GATILHO_AGENDADO;
    }

    public function categoriaMeta(): string
    {
        return self::META_MARKETING;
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
            'aula_experimental' => 'Data da aula experimental',
        ];
    }

    public function parametros(): array
    {
        return [
            ['chave' => 'dias_apos', 'rotulo' => 'Enviar quantos dias após a aula experimental', 'tipo' => 'inteiro', 'padrao' => 1, 'min' => 0],
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}! O que achou da aula experimental na {escola}? Podemos reservar sua vaga? Responda esta mensagem.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Juliana', 'escola' => 'Escola de Música Compasso', 'aula_experimental' => '18/01/2027'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $escola = (string) Instituicao::find(InstituicaoContext::id())?->nome;

        $leads = Lead::query()
            ->whereNotIn('status', ['matriculado', 'perdido'])
            ->whereDate('data_aula_experimental', Carbon::today()->subDays((int) $this->parametro($config, 'dias_apos')))
            ->get();

        foreach ($leads as $lead) {
            yield Envio::sobre($lead, $this->destinatarios->doContato($lead->nome, $lead->telefone), [
                'escola' => $escola,
                'aula_experimental' => self::data($lead->data_aula_experimental),
            ]);
        }
    }
}
