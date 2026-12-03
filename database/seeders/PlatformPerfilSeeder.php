<?php

namespace Database\Seeders;

use App\Modules\Core\Models\PlatformPerfil;
use Illuminate\Database\Seeder;

class PlatformPerfilSeeder extends Seeder
{
    public function run(): void
    {
        PlatformPerfil::query()->updateOrCreate(
            ['nome' => 'Suporte'],
            [
                'descricao' => 'Consulta escolas e atende solicitações de assinatura.',
                'permissoes' => [
                    'instituicoes' => ['visualizar'],
                    'solicitacoes' => ['visualizar', 'editar'],
                ],
            ],
        );
    }
}
