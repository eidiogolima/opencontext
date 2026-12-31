<div align="center">

# OpenContext

**Open-source shared memory and RAG knowledge base for AI agents, with a built-in MCP server.**

Give Claude, ChatGPT, Cursor, Codex and any MCP client one place to read and write your docs, notes and files, with hybrid semantic search.

[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20.svg)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-42b883.svg)](https://vuejs.org)
[![MCP](https://img.shields.io/badge/MCP-OAuth%202.1%20%2B%20PKCE-7c3aed.svg)](#connect-your-ai-agent-mcp)

**English** | [Português](docs/pt-BR/README.md)

[Live app](https://context.zacapp.cloud) · [Docs](https://context.zacapp.cloud/docs) · [REST API docs](docs/RAG-API.md) · [Contributing](CONTRIBUTING.md) · [Video](https://youtube.com/shorts/T3TzaVuFkhw) · [Site](https://context-site.zacapp.cloud)

<a href="https://youtube.com/shorts/T3TzaVuFkhw"><img src="docs/assets/video-cover.png" alt="Watch the OpenContext presentation video" width="720"></a>

<sub>▶ Watch the presentation (YouTube)</sub>

</div>

## Documentation

Full documentation: **[https://context.zacapp.cloud/docs](https://context.zacapp.cloud/docs)**

| Topic | Link |
| --- | --- |
| Overview | [https://context.zacapp.cloud/docs#overview](https://context.zacapp.cloud/docs#overview) |
| Quick start | [https://context.zacapp.cloud/docs#quickstart](https://context.zacapp.cloud/docs#quickstart) |
| Connect through MCP | [https://context.zacapp.cloud/docs#mcp](https://context.zacapp.cloud/docs#mcp) |
| MCP tools | [https://context.zacapp.cloud/docs#tools](https://context.zacapp.cloud/docs#tools) |
| OAuth 2.1 | [https://context.zacapp.cloud/docs#oauth](https://context.zacapp.cloud/docs#oauth) |
| REST API | [https://context.zacapp.cloud/docs#api](https://context.zacapp.cloud/docs#api) |
| Search and RAG | [https://context.zacapp.cloud/docs#search](https://context.zacapp.cloud/docs#search) |
| Teams | [https://context.zacapp.cloud/docs#teams](https://context.zacapp.cloud/docs#teams) |
| Limits | [https://context.zacapp.cloud/docs#limits](https://context.zacapp.cloud/docs#limits) |
| Self-hosting | [https://context.zacapp.cloud/docs#self-hosting](https://context.zacapp.cloud/docs#self-hosting) |
| Guide: two agents sharing memory | [docs/guides/shared-memory.md](docs/guides/shared-memory.md) |
| Guide: agent decision log | [docs/guides/decision-log.md](docs/guides/decision-log.md) |
| Retrieval benchmark | [docs/BENCHMARK.md](docs/BENCHMARK.md) |

## What is OpenContext?

OpenContext is a self-hostable **context layer for AI agents**. You collect docs, code notes, tickets, PDFs and conversations in *context bases*, and every AI tool you use can search and edit them through the **Model Context Protocol (MCP)** or a **REST API**. Instead of pasting the same background into each chat, your agents share one persistent, searchable memory.

It is a free, open-source alternative to hosted "memory for agents" and knowledge-base services: no plans, no limits on bases, and your data stays on your own server.

## Features

- **MCP server** at `/api/mcp` (Streamable HTTP) with **OAuth 2.1 + PKCE**, dynamic client registration and 29 tools: search, read, create, edit, move and delete content, plus full team management.
- **RAG search:** pages and files are chunked and indexed automatically. Keyword search plus semantic search (PostgreSQL **pgvector** embeddings through OpenRouter), combined as hybrid search with a similarity threshold.
- **Notion-style pages** with blocks, the `/` command, markdown shortcuts, drag and drop and autosave. Folders, subfolders, rename, move and download.
- **File uploads** (PDF, TXT, MD, CSV, JSON, Word, Excel, PowerPoint, images up to 20 MB) with **OCR** (Tesseract: Portuguese, English, Spanish) for scanned PDFs and images.
- **Teams:** shared workspaces with owner, admin and member roles, invitations and a team switcher in the navbar. All of it is also available to agents through MCP.
- **Dashboard** with real usage data: queries by channel (web, API, MCP), most active agents, connected sources and recent activity.
- **Multilingual UI:** English, Spanish and Brazilian Portuguese.
- **Self-hosted and MIT licensed.** Laravel 13, PHP 8.5, Vue 3, Inertia, Tailwind CSS.

## Connect your AI agent (MCP)

The MCP endpoint is `https://YOUR_DOMAIN/api/mcp`. Clients that support OAuth sign in through the browser. Others can send a personal token (`oc_...`, created in **Settings → API tokens**) as `Authorization: Bearer`.

```bash
# Claude Code
claude mcp add --transport http opencontext https://YOUR_DOMAIN/api/mcp

# Codex CLI: add the URL under [mcp_servers.opencontext] in ~/.codex/config.toml
```

For Cursor, Windsurf and VS Code, add an HTTP server with the same URL. The **Integrations** page of the app shows ready-to-copy commands for each client.

### MCP tools

| Area | Tools |
| --- | --- |
| Search and read | `search_context`, `list_bases`, `list_documents`, `list_tree`, `read_document` |
| Bases | `create_base`, `update_base`, `delete_base` |
| Pages and folders | `create_folder`, `create_page`, `update_page`, `append_to_page`, `rename_node`, `move_node`, `delete_node` |
| Files and index | `upload_file`, `reindex` |
| Teams | `list_teams`, `get_team`, `create_team`, `update_team`, `delete_team`, `switch_team`, `invite_team_member`, `cancel_team_invitation`, `update_team_member_role`, `remove_team_member`, `list_my_team_invitations`, `accept_team_invitation` |

Destructive tools are flagged with `destructiveHint`. Tokens act only as their owner and only on that user's bases and teams.

## REST API

```bash
curl -X POST https://YOUR_DOMAIN/api/v1/search \
  -H "Authorization: Bearer oc_..." -H "Content-Type: application/json" \
  -d '{"query": "refund policy", "limit": 8}'
```

Endpoints: `GET /api/v1/bases`, `GET /api/v1/bases/{id}/documents` and `POST /api/v1/search`. See the [REST API docs](docs/RAG-API.md) (Portuguese).

## Quick start (local)

Requirements: PHP 8.5, Composer, Node.js, PostgreSQL with the `pgvector` extension.

```bash
git clone https://github.com/eidiogolima/opencontext.git
cd opencontext
composer setup
composer dev
```

`composer setup` installs dependencies, creates `.env`, generates the app key, runs migrations and builds the frontend. Set `OPENROUTER_API_KEY` to enable semantic search; without it, keyword search still works.

**Docker Compose (fastest):**

```bash
git clone https://github.com/eidiogolima/opencontext.git && cd opencontext
echo "APP_KEY=base64:$(openssl rand -base64 32)" > .env
docker compose up -d --build
```

Open <http://localhost:8080> and create your account. The compose file starts the app (web server and queue worker) and PostgreSQL with pgvector. Migrations run on boot. Data lives in the `pgdata` and `storage` volumes.

Optional `.env` variables: `APP_PORT`, `APP_URL`, `DB_PASSWORD`, and `RAG_EMBEDDINGS_API_KEY`, `RAG_EMBEDDINGS_URL`, `RAG_EMBEDDINGS_MODEL` for semantic search. Without embeddings, search uses keywords only.

**Local embeddings (no API key, nothing leaves your machine).** Add this to `.env` and run `docker compose up -d`. It starts Ollama and downloads the model once:

```env
COMPOSE_PROFILES=local-embeddings
RAG_EMBEDDINGS_URL=http://ollama:11434/v1
RAG_EMBEDDINGS_MODEL=nomic-embed-text
```

Any OpenAI-compatible endpoint works, with or without a key (OpenAI, OpenRouter, a server on your host). Documents indexed before you turned embeddings on need "Reindex" on the base. Changing the model also needs a reindex, because vectors from different models are not compared. Set `APP_URL` to your public address (with `https://`) when you publish it.

A production `Dockerfile` is in `docker/prod`. You can also deploy it to any Docker host (Easypanel, Coolify, Fly, a plain VPS) with your own PostgreSQL (pgvector).

## Use cases

- Persistent memory for Claude Code, Cursor and Codex across projects and sessions.
- A private company knowledge base that agents can search and update.
- RAG backend for your own agents, with no vector database to operate beyond PostgreSQL.
- Shared team context for people and AI working on the same project.

## Tech stack

Laravel 13, PHP 8.5, PostgreSQL + pgvector, Vue 3, Inertia v3, TypeScript, Tailwind CSS v4, shadcn-vue, Fortify (2FA and passkeys), Pest, PHPStan (level 7) and Pint.

## Development

| Command | Description |
| --- | --- |
| `composer dev` | Start the development environment |
| `composer test` | Run Pint, PHPStan and the test suite |
| `composer ci:check` | Run every check the CI pipeline runs |
| `npm run check:fix` | Format and lint frontend code |

Conventions (single-purpose Actions, strict types, mandatory tests) are in the [Contributing Guide](CONTRIBUTING.md#conventions) and `CLAUDE.md`.

## Contributing

Contributions are welcome. Read the [Contributing Guide](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md) first. To report a vulnerability, follow the [Security Policy](SECURITY.md).

## License

[MIT](LICENSE) © 2026 Diogo Lima. Created and maintained by [Diogo Lima](https://github.com/eidiogolima).

<!-- Keywords: MCP server, Model Context Protocol, RAG, knowledge base, shared memory for AI agents, context for LLM agents, pgvector, semantic search, Claude Code, Cursor, Codex, Laravel, Vue, self-hosted, open source -->
