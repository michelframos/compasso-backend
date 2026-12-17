<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Instrumentos;

use App\Modules\Instrumentos\Models\Instrumento;
use App\Modules\Notificacoes\Catalogo\TipoAgendado;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Inclui empréstimos já vencidos, que seguem sendo lembrados conforme o intervalo de reenvio. */
class DevolucaoInstrumento extends TipoNotificacaoBase implements TipoAgendado
{
    public function chave(): string
    {
        return 'devolucao_instrumento';
    }

    public function nome(): string
    {
        return 'Devolução de instrumento';
    }

    public function descricao(): string
    {
        return 'Lembra o aluno da data prevista para devolver o instrumento emprestado.';
    }

    public function categoria(): string
    {
        return 'instrumentos';
    }

    public function moduloRequerido(): ?string
    {
        return 'instrumentos';
    }

    public function gatilho(): string
    {
        return self::GATILHO_AGENDADO;
    }

    public function variaveis(): array
    {
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'instrumento' => 'Instrumento',
            'data_devolucao' => 'Data prevista de devolução',
        ];
    }

    public function camposComuns(): array
    {
        return [
            'dias_antecedencia' => 'Avisar com antecedência de (dias)',
            'intervalo_repeticao' => 'Reenviar a cada (dias)',
            'max_repeticoes' => 'Máximo de envios por empréstimo (vazio = ilimitado)',
            'horario_envio' => 'Horário de envio',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Olá {nome}, a devolução do instrumento {instrumento} emprestado a {aluno} está prevista para {data_devolucao}.';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Maria Souza', 'aluno' => 'Pedro Souza', 'instrumento' => 'Violino 4/4', 'data_devolucao' => '30/01/2027'];
    }

    public function coletar(ConfiguracaoNotificacao $config, ?CarbonInterface $alteradosDesde): iterable
    {
        $instrumentos = Instrumento::query()
            ->with(['aluno.usuario', 'aluno.responsaveis.usuario'])
            ->where('status', 'emprestado')
            ->whereNotNull('id_aluno')
            ->whereDate('data_prevista_devolucao', '<=', Carbon::today()->addDays((int) $config->dias_antecedencia))
            ->get();

        foreach ($instrumentos as $instrumento) {
            yield $this->paraAluno($config, $instrumento, $instrumento->aluno, [
                'instrumento' => (string) $instrumento->nome,
                'data_devolucao' => self::data($instrumento->data_prevista_devolucao),
            ], repeteDesde: $instrumento->data_emprestimo ? Carbon::parse($instrumento->data_emprestimo) : null);
        }
    }
}
