<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ContextBases\CreateContextBaseAction;
use App\Actions\ContextNodes\CreateContextNodeAction;
use App\Enums\ContextNodeType;
use App\Jobs\IndexContextNodeJob;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('context:seed-sample {email : E-mail of the account that receives the sample data}')]
#[Description('Create sample context bases, folders and pages for a user (skips bases that already exist)')]
class SeedSampleContextCommand extends Command
{
    public function handle(CreateContextBaseAction $createBase, CreateContextNodeAction $createNode): int
    {
        $user = User::query()->where('email', (string) $this->argument('email'))->first();

        if ($user === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $created = 0;

        foreach ($this->samples() as $sample) {
            if (ContextBase::query()->where('user_id', $user->id)->where('name', $sample['name'])->exists()) {
                $this->line("Skipped (already exists): {$sample['name']}");

                continue;
            }

            $base = $createBase->handle($user, [
                'name' => $sample['name'],
                'description' => $sample['description'],
                'color' => $sample['color'],
            ]);

            foreach ($sample['items'] as $item) {
                $parentId = null;

                if (isset($item['folder'])) {
                    $folder = $base->contextNodes()->where('type', ContextNodeType::Folder->value)->where('name', $item['folder'])->first()
                        ?? $createNode->handle($base, ContextNodeType::Folder, $item['folder'], null);
                    $parentId = $folder->id;
                }

                $page = $createNode->handle($base, ContextNodeType::Page, $item['title'], $parentId);
                $page->update(['content' => $this->blocks($item['blocks'])]);

                IndexContextNodeJob::enqueue($page);
            }

            $created++;
            $this->info("Created: {$sample['name']}");
        }

        $this->line("Done. {$created} sample base(s) created.");

        return self::SUCCESS;
    }

    /**
     * @param  list<array{0: string, 1: string}|array{0: string, 1: string, 2: bool}>  $blocks
     * @return list<array{id: string, type: string, text: string, checked: bool}>
     */
    private function blocks(array $blocks): array
    {
        return array_map(fn (array $block): array => [
            'id' => bin2hex(random_bytes(6)),
            'type' => $block[0],
            'text' => $block[1],
            'checked' => $block[2] ?? false,
        ], $blocks);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function samples(): array
    {
        return [
            [
                'name' => 'Exemplo: Handbook da empresa',
                'description' => 'Políticas, processos e padrões de engenharia de uma empresa fictícia.',
                'color' => 'lilac',
                'items' => [
                    ['title' => 'Bem-vindo', 'blocks' => [
                        ['h1', 'Bem-vindo à Acme'],
                        ['paragraph', 'Este handbook reúne tudo o que você precisa para trabalhar aqui: políticas, processos e padrões técnicos. Os dados são fictícios e servem para você testar a busca e o MCP.'],
                        ['callout', 'Dica: pergunte ao seu agente "como funciona o reembolso?" e veja a resposta vir das páginas desta base.'],
                        ['h2', 'Primeira semana'],
                        ['todo', 'Configurar e-mail e acessos', true],
                        ['todo', 'Ler a política de reembolso'],
                        ['todo', 'Fazer o primeiro deploy em homologação'],
                    ]],
                    ['folder' => 'Políticas', 'title' => 'Política de reembolso', 'blocks' => [
                        ['h1', 'Política de reembolso'],
                        ['paragraph', 'Clientes podem pedir reembolso integral em até 7 dias corridos após a compra, sem justificativa.'],
                        ['h2', 'Depois de 7 dias'],
                        ['bullet', 'Entre 8 e 30 dias: reembolso proporcional ao tempo não utilizado.'],
                        ['bullet', 'Após 30 dias: sem reembolso, exceto falha comprovada do serviço.'],
                        ['h2', 'Como solicitar'],
                        ['number', 'O cliente envia o pedido para financeiro@acme.example.'],
                        ['number', 'O financeiro responde em até 2 dias úteis.'],
                        ['number', 'O valor volta pelo mesmo meio de pagamento em até 10 dias.'],
                        ['quote', 'Reembolso rápido é a melhor propaganda que temos.'],
                    ]],
                    ['folder' => 'Políticas', 'title' => 'Férias e feriados', 'blocks' => [
                        ['h1', 'Férias e feriados'],
                        ['paragraph', 'Todo colaborador tem 30 dias de férias por ano, que podem ser divididos em até 3 períodos, um deles com no mínimo 14 dias.'],
                        ['bullet', 'Peça as férias com 30 dias de antecedência ao seu gestor.'],
                        ['bullet', 'O recesso de fim de ano vai de 24 de dezembro a 2 de janeiro.'],
                        ['bullet', 'Feriados nacionais não descontam das férias.'],
                    ]],
                    ['folder' => 'Engenharia', 'title' => 'Como fazer deploy', 'blocks' => [
                        ['h1', 'Como fazer deploy'],
                        ['paragraph', 'Todo deploy sai da branch <code>main</code> depois que os testes passam.'],
                        ['number', 'Abra um pull request e aguarde a revisão.'],
                        ['number', 'Faça o merge na <code>main</code>.'],
                        ['number', 'O pipeline publica em homologação automaticamente.'],
                        ['number', 'Promova para produção pelo botão de aprovação.'],
                        ['code', "git checkout main\ngit pull\ngit tag v1.4.0\ngit push --tags"],
                        ['callout', 'Nunca faça deploy às sextas depois das 16h.'],
                    ]],
                    ['folder' => 'Engenharia', 'title' => 'Padrões de código', 'blocks' => [
                        ['h1', 'Padrões de código'],
                        ['bullet', 'Todo código novo precisa de teste automatizado.'],
                        ['bullet', 'Funções com mais de 40 linhas devem ser divididas.'],
                        ['bullet', 'Nomes de variáveis em inglês, comentários em português.'],
                        ['divider', ''],
                        ['paragraph', 'Pull requests pequenos (até 400 linhas) são revisados em até um dia útil.'],
                    ]],
                    ['folder' => 'Engenharia', 'title' => 'Resposta a incidentes', 'blocks' => [
                        ['h1', 'Resposta a incidentes'],
                        ['paragraph', 'Quando algo quebra em produção, siga esta ordem:'],
                        ['number', 'Avise no canal #incidentes com o impacto e o horário.'],
                        ['number', 'Designe uma pessoa para coordenar e outra para investigar.'],
                        ['number', 'Reverta a última mudança antes de procurar a causa.'],
                        ['number', 'Escreva o post-mortem em até 3 dias úteis, sem culpar ninguém.'],
                        ['quote', 'Incidente bem tratado vira aprendizado, não bronca.'],
                    ]],
                ],
            ],
            [
                'name' => 'Exemplo: Base de produto',
                'description' => 'FAQ, roadmap e guia de integração de um produto fictício.',
                'color' => 'green',
                'items' => [
                    ['title' => 'FAQ do produto', 'blocks' => [
                        ['h1', 'Perguntas frequentes'],
                        ['h3', 'Quais planos existem?'],
                        ['paragraph', 'Gratuito (1 usuário), Pro (R$ 49 por usuário ao mês) e Empresas (sob consulta).'],
                        ['h3', 'Posso cancelar quando quiser?'],
                        ['paragraph', 'Sim. O cancelamento vale ao fim do ciclo de cobrança já pago.'],
                        ['h3', 'Onde ficam armazenados os dados?'],
                        ['paragraph', 'Em servidores no Brasil, com backup diário e criptografia em repouso.'],
                    ]],
                    ['title' => 'Roadmap do trimestre', 'blocks' => [
                        ['h1', 'Roadmap do trimestre'],
                        ['todo', 'Exportação de relatórios em PDF', true],
                        ['todo', 'Aplicativo móvel (beta)'],
                        ['todo', 'Integração com calendário'],
                        ['todo', 'Modo escuro em todas as telas'],
                        ['callout', 'As datas podem mudar conforme o feedback dos clientes.'],
                    ]],
                    ['title' => 'Guia de integração com MCP', 'blocks' => [
                        ['h1', 'Guia de integração com MCP'],
                        ['paragraph', 'O Model Context Protocol deixa agentes de IA consultarem e editarem esta base.'],
                        ['h2', 'Conectar o Claude'],
                        ['code', 'claude mcp add --transport http opencontext https://seu-dominio/api/mcp'],
                        ['paragraph', 'O cliente abre a tela de consentimento (OAuth) e, depois de autorizado, já pode buscar e escrever no contexto.'],
                        ['callout', 'Você pode ver e revogar os apps conectados na aba Integrações.'],
                    ]],
                ],
            ],
        ];
    }
}
