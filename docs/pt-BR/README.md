<div align="center">

# OpenContext

**Memória compartilhada e base de conhecimento RAG open source para agentes de IA, com servidor MCP embutido.**

Dê ao Claude, ChatGPT, Cursor, Codex e a qualquer cliente MCP um só lugar para ler e escrever seus documentos, notas e arquivos, com busca semântica híbrida.

[![Licença: MIT](https://img.shields.io/badge/licen%C3%A7a-MIT-green.svg)](../../LICENSE)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20.svg)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-42b883.svg)](https://vuejs.org)
[![MCP](https://img.shields.io/badge/MCP-OAuth%202.1%20%2B%20PKCE-7c3aed.svg)](#conecte-seu-agente-de-ia-mcp)

[English](../../README.md) | **Português**

[App no ar](https://context.zacapp.cloud) · [Docs da API REST](../RAG-API.md) · [Contribuir](../../CONTRIBUTING.pt-BR.md) · [Vídeo](https://youtube.com/shorts/T3TzaVuFkhw) · [Site](https://context-site.zacapp.cloud)

<a href="https://youtube.com/shorts/T3TzaVuFkhw"><img src="../assets/video-cover.png" alt="Assista ao vídeo de apresentação do OpenContext" width="720"></a>

<sub>▶ Assistir à apresentação (YouTube)</sub>

</div>

## Documentação

Documentação completa: **[https://context.zacapp.cloud/docs](https://context.zacapp.cloud/docs)**

| Tópico | Link |
| --- | --- |
| Visão geral | [https://context.zacapp.cloud/docs#overview](https://context.zacapp.cloud/docs#overview) |
| Início rápido | [https://context.zacapp.cloud/docs#quickstart](https://context.zacapp.cloud/docs#quickstart) |
| Conectar pelo MCP | [https://context.zacapp.cloud/docs#mcp](https://context.zacapp.cloud/docs#mcp) |
| Ferramentas MCP | [https://context.zacapp.cloud/docs#tools](https://context.zacapp.cloud/docs#tools) |
| OAuth 2.1 | [https://context.zacapp.cloud/docs#oauth](https://context.zacapp.cloud/docs#oauth) |
| API REST | [https://context.zacapp.cloud/docs#api](https://context.zacapp.cloud/docs#api) |
| Busca e RAG | [https://context.zacapp.cloud/docs#search](https://context.zacapp.cloud/docs#search) |
| Times | [https://context.zacapp.cloud/docs#teams](https://context.zacapp.cloud/docs#teams) |
| Limites | [https://context.zacapp.cloud/docs#limits](https://context.zacapp.cloud/docs#limits) |
| Auto-hospedagem | [https://context.zacapp.cloud/docs#self-hosting](https://context.zacapp.cloud/docs#self-hosting) |
| Guia: dois agentes compartilhando memória | [guides/shared-memory.md](guides/shared-memory.md) |
| Guia: registro de decisões do agente | [guides/decision-log.md](guides/decision-log.md) |
| Benchmark de recuperação | [BENCHMARK.md](BENCHMARK.md) |

## O que é o OpenContext?

O OpenContext é uma **camada de contexto para agentes de IA** que você hospeda onde quiser. Você reúne documentos, notas de código, tickets, PDFs e conversas em *bases de contexto*, e toda ferramenta de IA que você usa pode buscar e editar esse conteúdo pelo **Model Context Protocol (MCP)** ou por uma **API REST**. Em vez de colar o mesmo contexto em cada chat, seus agentes compartilham uma memória única, persistente e pesquisável.

É uma alternativa gratuita e open source aos serviços hospedados de "memória para agentes" e bases de conhecimento: sem planos, sem limite de bases, e os dados ficam no seu servidor.

## Recursos

- **Servidor MCP** em `/api/mcp` (Streamable HTTP) com **OAuth 2.1 + PKCE**, registro dinâmico de clientes e 29 ferramentas: buscar, ler, criar, editar, mover e apagar conteúdo, além da gestão completa de times.
- **Busca RAG:** páginas e arquivos são divididos em trechos e indexados automaticamente. Busca por palavras-chave e semântica (embeddings com **pgvector** no PostgreSQL, via OpenRouter), combinadas em busca híbrida com limite mínimo de semelhança.
- **Páginas estilo Notion** com blocos, comando `/`, atalhos de markdown, arrastar e soltar e salvamento automático. Pastas, subpastas, renomear, mover e baixar.
- **Upload de arquivos** (PDF, TXT, MD, CSV, JSON, Word, Excel, PowerPoint e imagens até 20 MB) com **OCR** (Tesseract: português, inglês e espanhol) para PDFs escaneados e imagens.
- **Times:** espaços compartilhados com papéis de dono, admin e membro, convites e seletor de time na navbar. Tudo também disponível para os agentes via MCP.
- **Dashboard** com dados reais de uso: consultas por canal (web, API, MCP), agentes mais ativos, fontes conectadas e atividade recente.
- **Interface multilíngue:** inglês, espanhol e português do Brasil.
- **Auto-hospedado e licença MIT.** Laravel 13, PHP 8.5, Vue 3, Inertia, Tailwind CSS.

## Conecte seu agente de IA (MCP)

O endpoint MCP é `https://SEU_DOMINIO/api/mcp`. Clientes com suporte a OAuth entram pelo navegador. Os demais podem enviar um token pessoal (`oc_...`, criado em **Configurações → Tokens de API**) como `Authorization: Bearer`.

```bash
# Claude Code
claude mcp add --transport http opencontext https://SEU_DOMINIO/api/mcp

# Codex CLI: adicione a URL em [mcp_servers.opencontext] no ~/.codex/config.toml
```

No Cursor, Windsurf e VS Code, adicione um servidor HTTP com a mesma URL. A página **Integrações** do app mostra comandos prontos para cada cliente.

### Ferramentas MCP

| Área | Ferramentas |
| --- | --- |
| Busca e leitura | `search_context`, `list_bases`, `list_documents`, `list_tree`, `read_document` |
| Bases | `create_base`, `update_base`, `delete_base` |
| Páginas e pastas | `create_folder`, `create_page`, `update_page`, `append_to_page`, `rename_node`, `move_node`, `delete_node` |
| Arquivos e índice | `upload_file`, `reindex` |
| Times | `list_teams`, `get_team`, `create_team`, `update_team`, `delete_team`, `switch_team`, `invite_team_member`, `cancel_team_invitation`, `update_team_member_role`, `remove_team_member`, `list_my_team_invitations`, `accept_team_invitation` |

As ferramentas destrutivas levam `destructiveHint`. Cada token age só como o dono dele e apenas nas bases e times desse usuário.

## API REST

```bash
curl -X POST https://SEU_DOMINIO/api/v1/search \
  -H "Authorization: Bearer oc_..." -H "Content-Type: application/json" \
  -d '{"query": "política de reembolso", "limit": 8}'
```

Endpoints: `GET /api/v1/bases`, `GET /api/v1/bases/{id}/documents` e `POST /api/v1/search`. Veja as [docs da API REST](../RAG-API.md).

## Início rápido (local)

Requisitos: PHP 8.5, Composer, Node.js, PostgreSQL com a extensão `pgvector`.

```bash
git clone https://github.com/eidiogolima/opencontext.git
cd opencontext
composer setup
composer dev
```

O `composer setup` instala as dependências, cria o `.env`, gera a chave, roda as migrations e compila o frontend. Defina `OPENROUTER_API_KEY` para ativar a busca semântica; sem ela, a busca por palavras-chave continua funcionando.

**Docker Compose (mais rápido):**

```bash
git clone https://github.com/eidiogolima/opencontext.git && cd opencontext
echo "APP_KEY=base64:$(openssl rand -base64 32)" > .env
docker compose up -d --build
```

Abra <http://localhost:8080> e crie sua conta. O compose sobe o app (servidor web e worker da fila) e o PostgreSQL com pgvector. As migrations rodam na inicialização. Os dados ficam nos volumes `pgdata` e `storage`.

Variáveis opcionais no `.env`: `APP_PORT`, `APP_URL`, `DB_PASSWORD` e `RAG_EMBEDDINGS_API_KEY`, `RAG_EMBEDDINGS_URL`, `RAG_EMBEDDINGS_MODEL` para a busca semântica. Sem embeddings, a busca usa só palavras-chave.

**Embeddings locais (sem chave de API, nada sai da sua máquina).** Acrescente ao `.env` e rode `docker compose up -d`. Isso sobe o Ollama e baixa o modelo uma vez:

```env
COMPOSE_PROFILES=local-embeddings
RAG_EMBEDDINGS_URL=http://ollama:11434/v1
RAG_EMBEDDINGS_MODEL=nomic-embed-text
```

Qualquer endpoint compatível com a API da OpenAI funciona, com ou sem chave (OpenAI, OpenRouter, um servidor na sua máquina). Documentos indexados antes de ligar os embeddings precisam de "Reindexar" na base. Trocar o modelo também exige reindexar, porque vetores de modelos diferentes não são comparados. Ao publicar, defina `APP_URL` com o endereço público (com `https://`).

Há também um `Dockerfile` de produção em `docker/prod`. Publique em qualquer host Docker (Easypanel, Coolify, Fly, uma VPS) com o seu próprio PostgreSQL (pgvector).

## Casos de uso

- Memória persistente para Claude Code, Cursor e Codex entre projetos e sessões.
- Base de conhecimento privada da empresa que os agentes podem consultar e atualizar.
- Backend de RAG para seus próprios agentes, sem operar um banco vetorial além do PostgreSQL.
- Contexto compartilhado entre pessoas e IA no mesmo projeto.

## Stack

Laravel 13, PHP 8.5, PostgreSQL + pgvector, Vue 3, Inertia v3, TypeScript, Tailwind CSS v4, shadcn-vue, Fortify (2FA e passkeys), Pest, PHPStan (nível 7) e Pint.

## Desenvolvimento

| Comando | Descrição |
| --- | --- |
| `composer dev` | Inicia o ambiente de desenvolvimento |
| `composer test` | Roda Pint, PHPStan e a suíte de testes |
| `composer ci:check` | Roda todas as verificações da pipeline de CI |
| `npm run check:fix` | Formata e valida o código do frontend |

As convenções (Actions com uma única responsabilidade, tipagem estrita, testes obrigatórios) estão no [Guia de Contribuição](../../CONTRIBUTING.pt-BR.md) e no `CLAUDE.md`.

## Contribuindo

Contribuições são bem-vindas. Leia o [Guia de Contribuição](../../CONTRIBUTING.pt-BR.md) e o [Código de Conduta](../../CODE_OF_CONDUCT.md) antes. Para reportar uma vulnerabilidade, siga a [Política de Segurança](../../SECURITY.md).

## Licença

[MIT](../../LICENSE) © 2026 Diogo Lima. Criado e mantido por [Diogo Lima](https://github.com/eidiogolima).

<!-- Palavras-chave: servidor MCP, Model Context Protocol, RAG, base de conhecimento, memória compartilhada para agentes de IA, contexto para agentes LLM, pgvector, busca semântica, Claude Code, Cursor, Codex, Laravel, Vue, auto-hospedado, open source -->
