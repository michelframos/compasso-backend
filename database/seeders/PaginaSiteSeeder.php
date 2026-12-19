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
<h2>5. Notificações por WhatsApp</h2>
<p>O Compasso oferece, de forma opcional, o envio automático de mensagens por WhatsApp (Central de Notificações), utilizando o número de WhatsApp da própria Contratante, conectado por ela ao sistema.</p>
<p>A integração atual utiliza um canal de comunicação que <strong>não é a API oficial do WhatsApp (Meta)</strong>. Ao ativar o recurso, a Contratante declara estar ciente de que:</p>
<ul>
<li>o WhatsApp pode, a seu exclusivo critério, restringir, suspender ou banir o número conectado, e o Compasso não tem controle sobre essa decisão;</li>
<li>a entrega das mensagens não é garantida e pode sofrer atrasos ou falhas por indisponibilidade do WhatsApp, da conexão do aparelho ou da integração;</li>
<li>recomenda-se utilizar um número dedicado às notificações, e não o número principal de atendimento da escola;</li>
<li>o Compasso não se responsabiliza por perdas decorrentes do bloqueio do número ou da não entrega de mensagens.</li>
</ul>
<p>O Compasso poderá migrar o recurso para a API oficial do WhatsApp, o que pode exigir a aprovação prévia de modelos de mensagem pela Meta e eventuais custos por mensagem, comunicados com antecedência.</p>
<h2>6. Uso responsável das mensagens</h2>
<p>A Contratante é a responsável pelo conteúdo, pelos destinatários e pela frequência das mensagens configuradas, e se compromete a:</p>
<ul>
<li>enviar mensagens apenas a alunos, responsáveis, professores, interessados e compradores com quem mantenha relação e que tenham fornecido seu número;</li>
<li>obter consentimento antes de enviar mensagens de caráter promocional (como aniversário, retorno de interessados e divulgação);</li>
<li>atender prontamente pedidos de quem não deseja mais receber mensagens;</li>
<li>não utilizar o recurso para spam, envio em massa a listas compradas ou conteúdo ilícito.</li>
</ul>
<p>O Compasso pode limitar o volume diário de envios e suspender o recurso em caso de uso abusivo.</p>
<h2>7. Cancelamento</h2>
<p>O Contratante pode cancelar a assinatura a qualquer momento, nos termos do plano contratado.</p>
<h2>8. Alterações</h2>
<p>Estes termos podem ser atualizados periodicamente. A versão vigente estará sempre disponível nesta página.</p>
HTML,
            PaginaSite::SLUG_PRIVACIDADE => <<<'HTML'
<h2>1. Quais dados coletamos</h2>
<p>Coletamos os dados informados no cadastro da escola e dos usuários (nome, e-mail, CNPJ, telefone) e os dados inseridos no sistema pela própria escola, como alunos, responsáveis e informações financeiras.</p>
<h2>2. Como usamos os dados</h2>
<ul>
<li>Prestar e manter o serviço contratado;</li>
<li>Enviar comunicações sobre a conta, cobrança e suporte;</li>
<li>Enviar, em nome da escola e conforme configurado por ela, notificações por WhatsApp e e-mail a alunos, responsáveis, professores e demais contatos (por exemplo: lembretes de aula, vencimentos, confirmações de pagamento e avisos da turma);</li>
<li>Cumprir obrigações legais e regulatórias.</li>
</ul>
<h2>3. Compartilhamento</h2>
<p>Não vendemos dados pessoais. O compartilhamento ocorre apenas com prestadores necessários à operação (por exemplo, meios de pagamento, envio de e-mails e a plataforma WhatsApp, para entrega das notificações) ou quando exigido por lei.</p>
<h2>4. Mensagens por WhatsApp</h2>
<p>Quando a escola ativa as notificações por WhatsApp, o Compasso trata, como <strong>operador</strong> e por instrução da escola (<strong>controladora</strong>), os dados necessários ao envio: nome, número de WhatsApp e informações da mensagem (como datas de aula, valores e vencimentos).</p>
<ul>
<li><strong>Base legal:</strong> mensagens ligadas ao serviço contratado com a escola (aulas, mensalidades, pagamentos, avisos) se apoiam na execução do contrato e no legítimo interesse; mensagens promocionais dependem de consentimento, obtido pela escola.</li>
<li><strong>Infraestrutura:</strong> as mensagens são transmitidas pela rede do WhatsApp (Meta), sujeitas também às políticas de privacidade do WhatsApp. A conexão com o número da escola é mantida em servidores sob responsabilidade do Compasso.</li>
<li><strong>Registro:</strong> guardamos um histórico dos envios (destinatário, data, situação) para a escola acompanhar as entregas, mantido enquanto durar o contrato ou conforme exigido por lei.</li>
<li><strong>Menores de idade:</strong> mensagens sobre alunos menores são direcionadas preferencialmente aos responsáveis cadastrados.</li>
<li><strong>Como deixar de receber:</strong> o titular pode pedir à escola, a qualquer momento, que pare de enviar mensagens. O pedido também pode ser feito pelo formulário de contato do site, e o repassaremos à escola.</li>
</ul>
<h2>5. Isolamento entre escolas</h2>
<p>Os dados de cada escola são isolados. Cada instituição acessa somente as próprias informações.</p>
<h2>6. Direitos do titular</h2>
<p>Nos termos da LGPD, o titular pode solicitar acesso, correção e exclusão de seus dados pelo formulário de contato do site.</p>
<h2>7. Contato</h2>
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
