<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paginas_site', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('titulo');
            $table->longText('conteudo')->nullable();
            $table->timestamps();
        });

        // Páginas legais fixas: sempre existem para o admin editar; o site só
        // as exibe quando o conteúdo estiver preenchido.
        $now = now();
        DB::table('paginas_site')->insert([
            ['slug' => 'termos', 'titulo' => 'Termos de uso', 'conteudo' => null, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'privacidade', 'titulo' => 'Política de privacidade', 'conteudo' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('paginas_site');
    }
};
