<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('configuracoes_whatsapp')
            ->orderBy('id')
            ->each(function (object $config): void {
                $nome = 'escola-'.$config->id_instituicao;

                if ($config->instance_name === $nome) {
                    return;
                }

                DB::table('configuracoes_whatsapp')
                    ->where('id', $config->id)
                    ->update(['instance_name' => $nome, 'status' => 'disconnected']);
            });
    }

    public function down(): void
    {
        //
    }
};
