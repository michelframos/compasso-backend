<?php

namespace App\Modules\Espetaculos\UseCases\Ensaio;

use App\Modules\Core\Contracts\DispararNotificacaoEventoPort;
use App\Modules\Core\Models\User;
use App\Modules\Espetaculos\Models\Ensaio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AtualizarEnsaioUseCase
{
    public function __construct(private readonly DispararNotificacaoEventoPort $notificacoes) {}

    /**
     * Os participantes só são avisados de novo quando muda a data, o horário ou o local.
     *
     * @param  array{id_professor?: ?int, data: string, hora_inicio: string, hora_termino: string, local?: ?string, observacoes?: ?string}  $dados
     */
    public function execute(Ensaio $ensaio, array $dados, User $autor): Ensaio
    {
        if ($dados['data'] !== $ensaio->data->format('Y-m-d') && $dados['data'] < now()->toDateString()) {
            throw ValidationException::withMessages(['data' => 'O ensaio não pode ser remarcado para o passado.']);
        }

        RegrasDoEnsaio::validarData($ensaio->apresentacao, $dados['data']);

        if ($autor->role === 'professor') {
            unset($dados['id_professor']);
        }

        $antes = [$ensaio->data->format('Y-m-d'), substr((string) $ensaio->hora_inicio, 0, 5), (string) $ensaio->local];

        return DB::transaction(function () use ($ensaio, $dados, $antes): Ensaio {
            $ensaio->update($dados);
            $depois = [$ensaio->data->format('Y-m-d'), substr((string) $ensaio->hora_inicio, 0, 5), (string) $ensaio->local];

            if ($antes !== $depois && ! $ensaio->data->lt(today())) {
                $this->notificacoes->disparar(DispararNotificacaoEventoPort::ENSAIO_AGENDADO, $ensaio, ['alterado' => true]);
            }

            return $ensaio;
        });
    }
}
