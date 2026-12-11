<?php

namespace Database\Seeders;

use App\Modules\Core\Models\PaginaSite;
use Illuminate\Database\Seeder;

/**
 * Rascunhos iniciais das páginas legais. Só preenche páginas ainda vazias,
 * nunca sobrescreve conteúdo editado no painel.
 *
 * IMPORTANTE: são textos-base genéricos e devem ser revisados por um
 * profissional jurídico antes de uso em produção.
 */
class PaginaSiteSeeder extends Seeder
{
    public function run(): void
    {
        $rascunhos = [
            PaginaSite::SLUG_TERMOS => <<<'HTML'
<h2>1. Aceitação dos termos</h2>
<p>Ao criar uma conta e utilizar o Compasso, a escola (&quot;Contratante&quot;) declara que leu e concorda com estes Termos de Uso.</p>
<h2>2. O serviço</h2>
<p>O Compasso é um sistema de gestão para escolas de dança e música, disponibilizado como serviço (SaaS), que inclui cadastro de alunos e professores, agenda, financeiro, contratos e portal do aluno.</p>
<h2>3. Período de teste e assinatura</h2>
<p>Novas contas têm um período de teste gratuito, sem necessidade de cartão de crédito. Após o período, a continuidade do uso depende da contratação de um plano de assinatura.</p>
<h2>4. Responsabilidades do Contratante</h2>
<ul>
<li>Manter a confidencialidade das credenciais de acesso;</li>
<li>Responsabilizar-se pelas informações cadastradas, inclusive dados de alunos e responsáveis;</li>
<li>Utilizar o sistema em conformidade com a legislação vigente.</li>
</ul>
<h2>5. Cancelamento</h2>
<p>O Contratante pode cancelar a assinatura a qualquer momento, nos termos do plano contratado.</p>
<h2>6. Alterações</h2>
<p>Estes termos podem ser atualizados periodicamente. A versão vigente estará sempre disponível nesta página.</p>
HTML,
            PaginaSite::SLUG_PRIVACIDADE => <<<'HTML'
<h2>1. Quais dados coletamos</h2>
<p>Coletamos os dados informados no cadastro da escola e dos usuários (nome, e-mail, CNPJ, telefone) e os dados inseridos no sistema pela própria escola, como alunos, responsáveis e informações financeiras.</p>
<h2>2. Como usamos os dados</h2>
<ul>
<li>Prestar e manter o serviço contratado;</li>
<li>Enviar comunicações sobre a conta, cobrança e suporte;</li>
<li>Cumprir obrigações legais e regulatórias.</li>
</ul>
<h2>3. Compartilhamento</h2>
<p>Não vendemos dados pessoais. O compartilhamento ocorre apenas com prestadores necessários à operação (por exemplo, meios de pagamento e envio de e-mails) ou quando exigido por lei.</p>
<h2>4. Isolamento entre escolas</h2>
<p>Os dados de cada escola são isolados. Cada instituição acessa somente as próprias informações.</p>
<h2>5. Direitos do titular</h2>
<p>Nos termos da LGPD, o titular pode solicitar acesso, correção e exclusão de seus dados pelo formulário de contato do site.</p>
<h2>6. Contato</h2>
<p>Dúvidas sobre esta política podem ser enviadas pelo formulário de contato.</p>
HTML,
        ];

        foreach ($rascunhos as $slug => $conteudo) {
            $pagina = PaginaSite::query()->firstOrCreate(
                ['slug' => $slug],
                ['titulo' => PaginaSite::PAGINAS[$slug]],
            );

            if (! $pagina->estaPublicada()) {
                $pagina->update(['conteudo' => $conteudo]);
            }
        }
    }
}
