<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assinaturas_cobranca', function (Blueprint $table): void {
            $table->date('cancela_em')->nullable()->after('next_due_date');
            $table->decimal('ajuste_valor', 10, 2)->nullable()->after('cancela_em');
            $table->unsignedInteger('ajuste_dias_credito')->nullable()->after('ajuste_valor');
            $table->string('gateway_ajuste_payment_uuid', 64)->nullable()->after('ajuste_dias_credito');
            $table->string('ajuste_status', 20)->nullable()->after('gateway_ajuste_payment_uuid');

            $table->index('cancela_em');
        });
    }

    public function down(): void
    {
        Schema::table('assinaturas_cobranca', function (Blueprint $table): void {
            $table->dropIndex(['cancela_em']);
            $table->dropColumn([
                'cancela_em',
                'ajuste_valor',
                'ajuste_dias_credito',
                'gateway_ajuste_payment_uuid',
                'ajuste_status',
            ]);
        });
    }
};
