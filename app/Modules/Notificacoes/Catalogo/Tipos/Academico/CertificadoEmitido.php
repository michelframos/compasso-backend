<?php

namespace App\Modules\Notificacoes\Catalogo\Tipos\Academico;

use App\Modules\Academico\Models\Certificado;
use App\Modules\Notificacoes\Catalogo\TipoEvento;
use App\Modules\Notificacoes\Catalogo\TipoNotificacaoBase;
use App\Modules\Notificacoes\Models\ConfiguracaoNotificacao;
use Illuminate\Database\Eloquent\Model;

class CertificadoEmitido extends TipoNotificacaoBase implements TipoEvento
{
    public function chave(): string
    {
        return 'certificado_emitido';
    }

    public function nome(): string
    {
        return 'Certificado disponível';
    }

    public function descricao(): string
    {
        return 'Parabeniza o aluno quando o certificado é emitido. Bom momento para pedir um depoimento.';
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
        return [
            'nome' => 'Nome de quem recebe',
            'aluno' => 'Nome do aluno',
            'curso' => 'Curso',
            'codigo' => 'Código de verificação',
        ];
    }

    public function templatePadrao(): string
    {
        return 'Parabéns, {aluno}! Seu certificado de {curso} está disponível no Compasso (código {codigo}).';
    }

    public function exemplo(): array
    {
        return ['nome' => 'Pedro Souza', 'aluno' => 'Pedro Souza', 'curso' => 'Piano · Iniciante', 'codigo' => 'AB12CD34'];
    }

    public function montar(ConfiguracaoNotificacao $config, Model $referencia, array $contexto): iterable
    {
        /** @var Certificado $referencia */
        $referencia->loadMissing(['matricula.aluno.usuario', 'matricula.aluno.responsaveis.usuario', 'matricula.turma.curso', 'matricula.turma.nivel', 'matricula.curso']);
        $matricula = $referencia->matricula;

        return [$this->paraAluno($config, $referencia, $matricula?->aluno, [
            'curso' => $matricula?->turma ? $matricula->turma->apelido() : (string) ($matricula?->curso?->nome ?? ''),
            'codigo' => (string) $referencia->codigo_verificacao,
        ])];
    }
}
